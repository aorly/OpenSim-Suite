<?php

namespace Modules\OpenSimAcars\Services;

use App\Models\Aircraft;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimAcars\Models\AcarsRule;

class AcarsRuleService
{
    public function getRuleManifest(): array
    {
        $defaults = config('opensimacars.default_rules', [
            'version' => '2026.12.01-1',
            'base_score' => 0,
            'rules' => [],
        ]);

        if (!Schema::hasTable('jgo_acars_rules')) {
            return $this->withHash($defaults);
        }

        $rows = AcarsRule::query()
            ->where('enabled', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $rules = $rows->map(fn (AcarsRule $rule) => [
            'id' => $rule->rule_key,
            'name' => $rule->name,
            'category' => $rule->category ?: 'General',
            'aircraft_scope' => $rule->aircraft_scope ?? ['types'=>[], 'aircraft_ids'=>[]],
            'enabled' => $rule->enabled,
            'phases' => $rule->phases ?? [],
            'condition' => $rule->condition ?? [],
            'min_duration_sec' => $rule->min_duration_sec,
            'cooldown_sec' => $rule->cooldown_sec,
            'severity' => $rule->severity,
            'points' => $rule->points,
        ])->values()->all();

        return $this->withHash([
            'base_score' => 0,
            'rules' => $rules,
        ]);
    }

    private function withHash(array $manifest): array
    {
        $digest = hash('sha256', json_encode([$manifest['base_score'] ?? 0, $manifest['rules']], JSON_THROW_ON_ERROR));
        $manifest['hash'] = 'sha256:'.$digest;
        $manifest['version'] = 'policy-'.substr($digest, 0, 20);

        return $manifest;
    }

    public function scopeSnapshot(): array
    {
        $snapshot = [];
        foreach ($this->getRuleManifest()['rules'] as $rule) {
            if (empty($rule['enabled'])) continue;
            $snapshot[$rule['id']] = [
                'types'=>$rule['aircraft_scope']['types'] ?? [],
                'aircraft_ids'=>$rule['aircraft_scope']['aircraft_ids'] ?? [],
                'points'=>(int)$rule['points'], 'severity'=>$rule['severity'], 'name'=>$rule['name'],
                'cooldown_sec'=>(int)$rule['cooldown_sec'],
            ];
        }
        return $snapshot;
    }

    /** Clients report observations. Only server policy assigns penalties or rejects a flight. */
    public function scoredEvents(array $events, ?array $snapshot, ?Aircraft $aircraft): array
    {
        if (!$events) return [];
        $current = null;
        $snapshot ??= $current = $this->scopeSnapshot();
        $result = $last = [];
        foreach ($events as $event) {
            if (!is_array($event)) continue;
            $key = $event['rule_id'] ?? null;
            if (!is_string($key) || !isset($snapshot[$key])) continue;
            $rule = $snapshot[$key];
            if (!is_array($rule) || !$this->appliesToAircraft($rule, $aircraft)) continue;
            // Older snapshots stored only scope. Resolve their policy server-side too.
            if (!isset($rule['points'], $rule['severity'], $rule['name'])) {
                $current ??= $this->scopeSnapshot();
                $rule = $current[$key] ?? null;
                if (!$rule || !$this->appliesToAircraft($rule, $aircraft)) continue;
            }
            $raw = $event['triggered_at'] ?? null;
            $time = is_string($raw) && strlen($raw) <= 48 && preg_match('/^\d{4}-\d\d-\d\d[T ]\d\d:\d\d:\d\d/', $raw)
                ? strtotime($raw) : false;
            if (isset($last[$key]) && ($time === false || $last[$key] === false ||
                $time - $last[$key] < max(1, (int)($rule['cooldown_sec'] ?? 30)))) continue;
            $last[$key] = $time;
            $event['triggered_at'] = $time === false ? null : gmdate('c', $time);
            if (!is_string($event['phase'] ?? null) || !preg_match('/^[a-z_]{1,32}$/D', $event['phase'])) unset($event['phase']);
            $event['rule_name'] = $rule['name'];
            $event['severity'] = $rule['severity'];
            $event['points'] = max(-100, min(0, (int)$rule['points']));
            $result[] = $event;
        }
        return $result;
    }

    public function appliesToAircraft(array $scope, ?Aircraft $aircraft): bool
    {
        $types = $scope['types'] ?? [];
        $ids = $scope['aircraft_ids'] ?? [];
        if (!$types && !$ids) return true;
        return $aircraft && (in_array(strtoupper((string)$aircraft->icao), $types, true) || in_array((int)$aircraft->id, $ids, true));
    }

    public function validateCondition(array $condition, bool $enabled): void
    {
        $fail = fn ($message) => throw ValidationException::withMessages(['condition_json' => $message]);
        if (count($condition) !== 1 || !in_array(array_key_first($condition), ['all', 'any'], true)) {
            $fail('Use exactly one all or any group. Nested groups are not supported by the client.');
        }
        $clauses = reset($condition);
        if (!is_array($clauses) || !array_is_list($clauses) || count($clauses) < 1 || count($clauses) > 16) {
            $fail('A condition needs between 1 and 16 clauses.');
        }
        $metrics = (new AcarsRuleCatalog)->metrics();
        foreach ($clauses as $clause) {
            if (!is_array($clause) || count($clause) !== 3 || !isset($clause['metric'], $clause['op']) || !array_key_exists('value', $clause)) {
                $fail('Each clause needs metric, op and value only.');
            }
            $metric = is_string($clause['metric']) ? ($metrics[$clause['metric']] ?? null) : null;
            if (!$metric || !in_array($clause['op'], AcarsRuleCatalog::OPERATORS, true)) $fail('Unknown metric or comparison operator.');
            if ($enabled && !$metric['supported']) $fail('This metric requires a verified client release. Save the rule disabled for now.');
            if ($metric['type'] === 'boolean') {
                if (!is_bool($clause['value']) || !in_array($clause['op'], ['eq', 'neq'], true)) $fail('Boolean signals require true/false and equals/not equals.');
            } elseif ((!is_int($clause['value']) && !is_float($clause['value'])) || !is_finite((float) $clause['value']) || abs($clause['value']) > 1e9) {
                $fail('Numeric signals require a finite number, not quoted text.');
            }
        }
    }

    public function validated(array $input): array
    {
        $data = validator($input, [
            'rule_key' => 'required|string|max:64|regex:/^[a-z0-9_]+$/',
            'name' => 'required|string|max:120',
            'category' => 'required|string|max:60',
            'aircraft_scope_json' => 'required|string|max:8000',
            'scope_mode' => 'nullable|in:all,selected',
            'phases' => 'required|array|min:1|max:12',
            'phases.*' => 'required|string|distinct|in:'.implode(',', AcarsRuleCatalog::PHASES),
            'condition_json' => 'required|string|max:12000',
            'enabled' => 'required|boolean',
            'severity' => 'required|in:info,warning,penalty,reject',
            'points' => 'required|integer|min:-100|max:0',
            'min_duration_sec' => 'required|integer|min:0|max:3600',
            'cooldown_sec' => 'required|integer|min:30|max:86400',
            'sort_order' => 'required|integer|min:0|max:65535',
        ])->validate();
        try { $condition = json_decode($data['condition_json'], true, 16, JSON_THROW_ON_ERROR); }
        catch (\JsonException $e) { throw ValidationException::withMessages(['condition_json'=>'Condition must be valid JSON.']); }
        if (!is_array($condition)) throw ValidationException::withMessages(['condition_json'=>'Condition must be an object.']);
        try { $scope = json_decode($data['aircraft_scope_json'], true, 8, JSON_THROW_ON_ERROR); }
        catch (\JsonException $e) { throw ValidationException::withMessages(['aircraft_scope_json'=>'Aircraft selection is invalid.']); }
        if (!is_array($scope) || count($scope) !== 2 || !is_array($scope['types'] ?? null) || !is_array($scope['aircraft_ids'] ?? null)
            || !array_is_list($scope['types']) || !array_is_list($scope['aircraft_ids']) || count($scope['types']) > 100 || count($scope['aircraft_ids']) > 100) {
            throw ValidationException::withMessages(['aircraft_scope_json'=>'Choose aircraft types or registrations from the available fleet.']);
        }
        foreach ($scope['types'] as $type) if (!is_string($type)) throw ValidationException::withMessages(['aircraft_scope_json'=>'Aircraft type is invalid.']);
        foreach ($scope['aircraft_ids'] as $id) if (!is_int($id) || $id < 1) throw ValidationException::withMessages(['aircraft_scope_json'=>'Aircraft registration is invalid.']);
        $types = array_values(array_unique(array_map('strtoupper', $scope['types'])));
        $ids = array_values(array_unique(array_map('intval', $scope['aircraft_ids'])));
        if (($data['scope_mode'] ?? null) === 'selected' && !$types && !$ids) throw ValidationException::withMessages(['aircraft_scope_json'=>'Select at least one aircraft type or registration.']);
        if (($data['scope_mode'] ?? null) === 'all' && ($types || $ids)) throw ValidationException::withMessages(['aircraft_scope_json'=>'Clear aircraft selections or choose selected aircraft.']);
        foreach ($types as $type) if (!preg_match('/^[A-Z0-9-]{2,12}$/D', $type)) throw ValidationException::withMessages(['aircraft_scope_json'=>'Aircraft type is invalid.']);
        if ($types && Aircraft::whereIn('icao', $types)->distinct()->count('icao') !== count($types)) throw ValidationException::withMessages(['aircraft_scope_json'=>'An aircraft type is no longer in the fleet.']);
        if ($ids && Aircraft::whereIn('id', $ids)->count() !== count($ids)) throw ValidationException::withMessages(['aircraft_scope_json'=>'An aircraft registration is no longer in the fleet.']);
        $this->validateCondition($condition, (bool) $data['enabled']);
        if ($data['severity'] === 'info' && (int) $data['points'] !== 0) throw ValidationException::withMessages(['points'=>'Informational observations must have zero points.']);
        unset($data['condition_json'], $data['aircraft_scope_json'], $data['scope_mode']);
        $data['condition'] = $condition;
        $data['aircraft_scope'] = ['types'=>$types, 'aircraft_ids'=>$ids];
        return $data;
    }

    public function revision(AcarsRule $rule): string
    {
        return hash('sha256', json_encode($rule->attributesToArray(), JSON_THROW_ON_ERROR));
    }

    public function assertRevision(AcarsRule $rule, ?string $revision): void
    {
        if (!$revision || !hash_equals($this->revision($rule), $revision)) {
            throw ValidationException::withMessages(['revision'=>'This rule changed since you opened it. Reload before saving.']);
        }
    }

    public function save(array $input, ?int $id, ?string $revision, $actor): AcarsRule
    {
        $data = $this->validated($input);
        return DB::transaction(function () use ($data, $id, $revision, $actor) {
            $rule = $id ? AcarsRule::query()->lockForUpdate()->findOrFail($id) : new AcarsRule;
            if ($id) {
                $this->assertRevision($rule, $revision);
                if ($rule->rule_key !== $data['rule_key']) throw ValidationException::withMessages(['rule_key'=>'An existing rule key cannot be changed.']);
            } elseif (AcarsRule::where('rule_key', $data['rule_key'])->exists()) {
                throw ValidationException::withMessages(['rule_key'=>'This key already exists. Open that rule to edit it.']);
            }
            $before = $rule->getAttributes();
            $rule->fill($data)->save();
            Log::info('ACARS rule saved', ['actor'=>$actor,'before'=>$before,'after'=>$rule->getAttributes()]);
            return $rule;
        });
    }

    public function seedMissing(): int
    {
        return DB::transaction(function () {
            $count = 0;
            foreach ((new AcarsRuleCatalog)->templates() as $i => $template) {
                $fields = array_intersect_key($template, array_flip(['name','enabled','phases','condition','points','severity','min_duration_sec','cooldown_sec']));
                $fields['category'] = $template['category'] ?? 'General';
                $rule = AcarsRule::firstOrCreate(['rule_key'=>$template['id']], $fields + ['sort_order'=>100]);
                $count += (int) $rule->wasRecentlyCreated;
            }
            return $count;
        });
    }
}
