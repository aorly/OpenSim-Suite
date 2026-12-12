<?php
namespace Modules\OpenSimOperations\Services;

use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Pirep;
use App\Models\Journal;
use App\Models\JournalTransaction;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use App\Models\Enums\PirepState;
use App\Services\FinanceService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimOperations\Models\MaintenanceJob;

class MaintenanceService
{
    public function defaults(): array
    {
        return require __DIR__.'/../Config/maintenance.php';
    }

    private array $programCache = [];
    public function settings($subfleetId = null): array
    {
        $key = $subfleetId ?: 0;
        if (isset($this->programCache[$key])) { return $this->programCache[$key]; }
        $configuration = $this->defaults();
        if (Schema::hasTable('jetsgo_maintenance_programs')) {
            $row = DB::table('jetsgo_maintenance_programs')->where('id', 1)->first();
            if ($row) { $configuration = array_replace_recursive($configuration, json_decode($row->configuration, true) ?: []); }
        }
        if ($subfleetId && Schema::hasTable('jetsgo_maintenance_subfleet_programs')) {
            $row = DB::table('jetsgo_maintenance_subfleet_programs')->where('subfleet_id', $subfleetId)->first();
            if ($row) { $configuration = array_replace_recursive($configuration, json_decode($row->configuration, true) ?: []); }
        }
        return $this->programCache[$key] = $configuration;
    }

    private bool $schemaReady = false;
    public function ensure(): void
    {
        if ($this->schemaReady) { return; }
        if (!Schema::hasTable('jetsgo_maintenance_jobs')) {
            try { Schema::create('jetsgo_maintenance_jobs', function (Blueprint $t) {
                $t->bigIncrements('id'); $t->unsignedBigInteger('aircraft_id')->index();
                $t->unsignedBigInteger('user_id'); $t->string('kind', 30); $t->string('title');
                $t->text('components'); $t->decimal('simulated_cost', 12, 2)->default(0);
                $t->timestamp('started_at'); $t->timestamp('ends_at')->index();
                $t->timestamp('cancelled_at')->nullable(); $t->text('notes')->nullable(); $t->timestamps();
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_maintenance_jobs')) { throw $e; } }
        }
        $columns = [
            'base_id' => function ($t) { $t->unsignedBigInteger('base_id')->nullable()->index(); },
            'status' => function ($t) { $t->string('status', 20)->default('legacy'); },
            'airline_id' => function ($t) { $t->unsignedBigInteger('airline_id')->nullable()->index(); },
            'journal_id' => function ($t) { $t->unsignedBigInteger('journal_id')->nullable(); },
            'amount' => function ($t) { $t->decimal('amount', 12, 2)->nullable(); },
            'currency' => function ($t) { $t->string('currency', 3)->nullable(); },
            'debit_id' => function ($t) { $t->string('debit_id', 100)->nullable()->unique(); },
            'refund_id' => function ($t) { $t->string('refund_id', 100)->nullable()->unique(); },
            'completed_at' => function ($t) { $t->timestamp('completed_at')->nullable(); },
            'completed_by' => function ($t) { $t->unsignedBigInteger('completed_by')->nullable(); },
            'previous_status' => function ($t) { $t->string('previous_status', 5)->nullable(); },
            'completion_notes' => function ($t) { $t->text('completion_notes')->nullable(); },
            'program_snapshot' => function ($t) { $t->text('program_snapshot')->nullable(); },
        ];
        foreach ($columns as $name => $callback) {
            if (!Schema::hasColumn('jetsgo_maintenance_jobs', $name)) {
                try { Schema::table('jetsgo_maintenance_jobs', $callback); }
                catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasColumn('jetsgo_maintenance_jobs', $name)) { throw $e; } }
            }
        }
        if (!Schema::hasTable('jetsgo_maintenance_programs')) {
            try { Schema::create('jetsgo_maintenance_programs', function ($t) {
                $t->unsignedInteger('id')->primary(); $t->text('configuration'); $t->unsignedBigInteger('updated_by'); $t->timestamps();
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_maintenance_programs')) { throw $e; } }
        }
        if (!Schema::hasTable('jetsgo_maintenance_subfleet_programs')) {
            try { Schema::create('jetsgo_maintenance_subfleet_programs', function ($t) {
                $t->unsignedBigInteger('subfleet_id')->primary(); $t->text('configuration');
                $t->unsignedBigInteger('updated_by'); $t->timestamps();
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_maintenance_subfleet_programs')) { throw $e; } }
        }
        if (!Schema::hasTable('jetsgo_maintenance_automation')) {
            try { Schema::create('jetsgo_maintenance_automation', function ($t) {
                $t->unsignedInteger('id')->primary(); $t->boolean('auto_start')->default(false);
                $t->unsignedBigInteger('authorized_by')->nullable(); $t->timestamp('last_sweep_at')->nullable(); $t->timestamps();
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_maintenance_automation')) { throw $e; } }
        }
        DB::table('jetsgo_maintenance_automation')->insertOrIgnore(['id'=>1,'auto_start'=>false,'created_at'=>now(),'updated_at'=>now()]);
        if (!Schema::hasTable('jetsgo_maintenance_checks')) {
            try { Schema::create('jetsgo_maintenance_checks', function ($t) {
                $t->unsignedBigInteger('aircraft_id')->primary(); $t->string('source',30);
                $t->string('result',30); $t->text('message'); $t->timestamp('checked_at');
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_maintenance_checks')) { throw $e; } }
        }
        foreach (['last_tick_at'=>function ($t) { $t->timestamp('last_tick_at')->nullable(); },'last_error'=>function ($t) { $t->string('last_error',500)->nullable(); }] as $name=>$callback) {
            if (!Schema::hasColumn('jetsgo_maintenance_automation',$name)) {
                try { Schema::table('jetsgo_maintenance_automation',$callback); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasColumn('jetsgo_maintenance_automation',$name)) { throw $e; } }
            }
        }
        $checkColumns = [
            'next_retry_at'=>function ($t) { $t->timestamp('next_retry_at')->nullable()->index(); },
            'attempts'=>function ($t) { $t->unsignedInteger('attempts')->default(0); },
            'required_kind'=>function ($t) { $t->string('required_kind',30)->nullable(); },
            'changed_at'=>function ($t) { $t->timestamp('changed_at')->nullable(); },
        ];
        foreach ($checkColumns as $name=>$callback) {
            if (!Schema::hasColumn('jetsgo_maintenance_checks',$name)) {
                try { Schema::table('jetsgo_maintenance_checks',$callback); }
                catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasColumn('jetsgo_maintenance_checks',$name)) { throw $e; } }
            }
        }
        DB::table('jetsgo_maintenance_programs')->insertOrIgnore(['id'=>1,'configuration'=>json_encode($this->defaults()),'updated_by'=>0,'created_at'=>now(),'updated_at'=>now()]);
        if (!Schema::hasTable('jetsgo_maintenance_aircraft')) {
            try { Schema::create('jetsgo_maintenance_aircraft', function ($t) {
                $t->unsignedBigInteger('aircraft_id')->primary(); $t->text('snapshot'); $t->timestamp('calculated_at');
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_maintenance_aircraft')) { throw $e; } }
        }
        app(MaintenanceBaseService::class)->ensure();
        $this->schemaReady = true;
    }

    private function fail(string $message): void
    {
        throw ValidationException::withMessages(['maintenance' => $message]);
    }

    public function requiredService(array $profile, $approvedRepair = null): ?array
    {
        if ($approvedRepair) {
            return ['kind' => $approvedRepair->repair_kind, 'label' => 'Approved '.ucfirst($approvedRepair->repair_kind).' repair'];
        }
        $components = $profile['components'] ?? [];
        if (!empty($profile['inspection_required'])) {
            return !empty($components['gear']['due'])
                ? ['kind' => 'gear', 'label' => 'Landing gear & brakes service']
                : ['kind' => 'inspection', 'label' => 'Landing-rate inspection'];
        }
        $required = null; $highest = 0;
        foreach ($components as $kind => $component) {
            if (empty($component['due'])) { continue; }
            $interval = $component['interval'] ?? [];
            $usage = max(
                ($component['hours'] ?? 0) / max(1, $interval['hours'] ?? 1),
                ($component['cycles'] ?? 0) / max(1, $interval['cycles'] ?? 1),
                ($component['days'] ?? 0) / max(1, $interval['days'] ?? 1)
            );
            if ($usage > $highest) {
                $highest = $usage;
                $required = ['kind' => $kind, 'label' => ($component['label'] ?? ucfirst($kind)).' service'];
            }
        }
        return $required;
    }

    public function profile($aircraft): array
    {
        $jobs = DB::table('jetsgo_maintenance_jobs')->where('aircraft_id', $aircraft->id)->orderByDesc('started_at')->get();
        $active = $jobs->first(function ($j) { return !$j->cancelled_at && ($j->status === 'in_progress' || ($j->status === 'legacy' && Carbon::parse($j->ends_at)->isFuture())); });
        $components = []; $settings = $this->settings($aircraft->subfleet_id);
        $reports = Pirep::where('aircraft_id', $aircraft->id)->where('state', PirepState::ACCEPTED);
        $timeExpression = 'COALESCE(block_on_time, submitted_at, created_at)';
        $firstDate = (clone $reports)->min(DB::raw($timeExpression));
        foreach (['airframe' => 'Airframe', 'engines' => 'Engines', 'gear' => 'Landing gear & brakes'] as $key => $label) {
            $last = $jobs->first(function ($j) use ($key) {
                return !$j->cancelled_at && ($j->status === 'completed' || ($j->status === 'legacy' && Carbon::parse($j->ends_at)->isPast())) && in_array($key, json_decode($j->components, true) ?: []);
            });
            $baseline = $last ? ($last->completed_at ?: $last->ends_at) : $firstDate;
            $query = clone $reports;
            if ($last) { $query->whereRaw($timeExpression.' > ?', [$baseline]); }
            $stats = $query->selectRaw('COUNT(*) as cycles, COALESCE(SUM(flight_time), 0) as maintenance_minutes, COUNT(landing_rate) as landings, SUM(CASE WHEN flight_time > 0 THEN 1 ELSE 0 END) as timed')->first();
            $cycles = (int)$stats->cycles; $hours = max(0, (float)$stats->getAttribute('maintenance_minutes') / 60);
            $missingHours = max(0, $cycles - (int)$stats->timed);
            $days = $baseline ? max(0, Carbon::parse($baseline)->diffInDays(now())) : 0;
            $interval = $settings['intervals'][$key];
            $usage = max($hours / $interval['hours'], $cycles / $interval['cycles'], $days / $interval['days']);
            $score = ($cycles || $last) ? max(0, round(100 - $usage * 100)) : null;
            $components[$key] = compact('label', 'score', 'cycles', 'hours', 'days', 'last', 'interval') + ['missing_hour_reports'=>$missingHours,'remaining_hours'=>$missingHours ? null : max(0,$interval['hours']-$hours),'remaining_cycles'=>max(0,$interval['cycles']-$cycles),'remaining_days'=>$baseline ? max(0,$interval['days']-$days) : null] + ['landing_samples' => (int)$stats->landings, 'due' => $usage >= 1];
        }
        $inspection = $jobs->first(function ($j) { return !$j->cancelled_at && $j->status === 'completed' && in_array($j->kind, ['inspection', 'gear']); });
        $firmQuery = clone $reports;
        if ($inspection) { $firmQuery->whereRaw($timeExpression.' > ?', [$inspection->completed_at]); }
        $firm = $firmQuery->whereNotNull('landing_rate')->whereRaw('ABS(landing_rate) > ?', [$settings['wear']['firm_landing_rate']])->count();
        $components['gear']['firm'] = $firm;
        $scores = array_filter(array_column($components, 'score'), function ($s) { return $s !== null; });
        $score = $scores ? min($scores) : null;
        DB::table('jetsgo_maintenance_aircraft')->updateOrInsert(['aircraft_id' => $aircraft->id], ['snapshot' => json_encode(['components' => $components, 'score' => $score, 'inspection_required' => $firm > 0]), 'calculated_at' => now()]);
        return compact('components', 'active', 'jobs', 'score') + ['inspection_required' => $firm > 0];
    }

    public function availableFunds(Journal $journal): Money
    {
        $balance = JournalTransaction::where('journal_id',$journal->id)->where('post_date','<=',now('UTC'))
            ->selectRaw('COALESCE(SUM(credit),0) - COALESCE(SUM(debit),0) AS funds')->value('funds');
        return new Money($balance ?: 0);
    }

    public function start($aircraftId, $userId, string $kind, ?string $notes, bool $automatic = false): void
    {
        $this->ensure();
        app(MaintenancePolicyService::class)->ensure();
        DB::transaction(function () use ($aircraftId, $userId, $kind, $notes, $automatic) {
            $aircraft = Aircraft::with('subfleet.airline')->where('id', $aircraftId)->lockForUpdate()->firstOrFail();
            if ($aircraft->state != AircraftState::PARKED || $aircraft->status !== AircraftStatus::ACTIVE) { $this->fail('Service requires an active, parked aircraft.'); }
            if (app(\Modules\OpenSimCore\Services\CurrentFlightService::class)->query()->where('aircraft_id',$aircraft->id)->exists()) {
                $this->fail('An active flight still uses this aircraft.');
            }
            if (Bid::where('aircraft_id', $aircraft->id)->exists()) { $this->fail('Remove the aircraft booking before starting maintenance.'); }
            if ($aircraft->simbriefs()->whereNull('pirep_id')->exists()) { $this->fail('An unfiled SimBrief plan still uses this aircraft. Resolve it before maintenance.'); }
            if (MaintenanceJob::where('aircraft_id', $aircraft->id)->whereNull('cancelled_at')->where(function ($q) { $q->where('status', 'in_progress')->orWhere(function ($q) { $q->where('status', 'legacy')->where('ends_at', '>', now()); }); })->exists()) { $this->fail('A maintenance job is already active for this aircraft.'); }
            $airline = optional($aircraft->subfleet)->airline;
            $journal = $airline ? $airline->journal()->lockForUpdate()->first() : null;
            if (!$journal) { $this->fail('The aircraft airline has no finance journal.'); }
            $currency = setting('units.currency', 'USD');
            if ($journal->currency !== $currency) { $this->fail('Airline journal currency must match the configured finance currency.'); }
            $settings = $this->settings($aircraft->subfleet_id);
            $job = $settings['jobs'][$kind];
            $subunit = pow(10, (new Money(0))->getPrecision());
            $amount = new Money((int) round((float)$job['cost'] * $subunit));
            if ($automatic) { app(MaintenancePolicyService::class)->guard($aircraft,$journal,$amount); }
            $balance = $this->availableFunds($journal);
            if ((float)$balance->getAmount() < (float)$amount->getAmount()) { $this->fail('Insufficient airline funds for this service.'); }
            $baseId=app(MaintenanceBaseService::class)->allocate($aircraft,$kind);
            $work = MaintenanceJob::create(['base_id'=>$baseId, 'aircraft_id' => $aircraft->id, 'user_id' => $userId, 'kind' => $kind, 'title' => $job['name'], 'components' => json_encode($job['components']), 'simulated_cost' => 0, 'amount' => $amount->getValue(), 'currency' => $currency, 'airline_id' => $airline->id, 'journal_id' => $journal->id, 'status' => 'in_progress', 'started_at' => now(), 'ends_at' => now()->addMinutes($job['minutes']), 'previous_status' => $aircraft->status, 'program_snapshot'=>json_encode(['subfleet_id'=>$aircraft->subfleet_id,'configuration'=>$settings]), 'notes' => $notes]);
            $transaction = app(FinanceService::class)->debitFromJournal($journal, $amount, $work, 'Maintenance '.$aircraft->registration.' — '.$job['name'], 'maintenance', ['maintenance', 'work-order-'.$work->id]);
            $work->debit_id = $transaction->id; $work->save();
            $journal->resetCurrentBalances();
            $aircraft->status = AircraftStatus::MAINTENANCE; $aircraft->save();
        });
    }

    public function autoRelease(int $jobId): bool
    {
        $this->ensure();
        $reference=MaintenanceJob::find($jobId);
        if (!$reference) { return false; }
        return DB::transaction(function () use ($reference,$jobId) {
            $aircraft=Aircraft::where('id',$reference->aircraft_id)->lockForUpdate()->first();
            $job=MaintenanceJob::where('id',$jobId)->where('aircraft_id',$reference->aircraft_id)->lockForUpdate()->first();
            if (!$aircraft || !$job || $job->status!=='in_progress' || $job->cancelled_at || !$job->debit_id || $job->ends_at->isFuture()) { return false; }
            $this->resolve($aircraft->id,null,false,
                'Automatic simulator sign-off: scheduled service duration elapsed; aircraft verified parked in maintenance. Released by maintenance automation.',
                $job->id);
            $this->profile($aircraft->fresh());
            return true;
        });
    }

    public function resolve($aircraftId, $userId, bool $cancel, string $notes, $expectedJobId = null): void
    {
        DB::transaction(function () use ($aircraftId, $userId, $cancel, $notes, $expectedJobId) {
            $aircraft = Aircraft::where('id', $aircraftId)->lockForUpdate()->firstOrFail();
            $job = MaintenanceJob::where('aircraft_id', $aircraftId)->whereNull('cancelled_at')->where('status', 'in_progress')->lockForUpdate()->first();
            if (!$job || ($expectedJobId && $job->id != $expectedJobId)) { $this->fail('This work order is no longer active.'); }
            if (!$cancel && $job->ends_at->isFuture()) { $this->fail('The scheduled service duration has not elapsed.'); }
            if ($aircraft->state != AircraftState::PARKED || $aircraft->status !== AircraftStatus::MAINTENANCE) { $this->fail('Aircraft state changed outside maintenance. Restore its parked maintenance state before releasing it.'); }
            if ($cancel && $job->debit_id && !$job->refund_id) {
                $journal = Journal::where('id', $job->journal_id)->lockForUpdate()->firstOrFail();
                $debit = JournalTransaction::where('id', $job->debit_id)->where('journal_id', $journal->id)->firstOrFail();
                if ($job->currency !== setting('units.currency', 'USD') || $debit->currency !== $job->currency || $journal->currency !== $job->currency) { $this->fail('Currency changed after payment. Finance staff must reconcile the journal before refunding.'); }
                $refund = app(FinanceService::class)->creditToJournal($journal, new Money($debit->getRawOriginal('debit')), $job, 'Cancelled maintenance refund '.$aircraft->registration, 'maintenance', ['maintenance', 'refund']);
                $job->refund_id = $refund->id; $journal->resetCurrentBalances();
            }
            $job->status = $cancel ? 'cancelled' : 'completed';
            $job->cancelled_at = $cancel ? now() : null; $job->completed_at = $cancel ? null : now();
            $job->completed_by = $userId; $job->completion_notes = $notes; $job->save();
            if (!$cancel) { app(DefectService::class)->completeRepairs($job); }
            $aircraft->status = $job->previous_status ?: AircraftStatus::ACTIVE; $aircraft->save();
        });
    }
}
