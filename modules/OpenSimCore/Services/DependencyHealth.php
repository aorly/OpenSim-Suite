<?php
namespace Modules\OpenSimCore\Services;

/** Read-only diagnostics: installed legacy modules are never marked portable. */
class DependencyHealth
{
    public function integrations(CapabilityRegistry $registry): array
    {
        $pairs = [
            ['Loadsheet', 'Hangar', 'fleet.registry', 'Check passenger count against the configured cabin'],
            ['Loadsheet', 'Standplan', 'ground.gates', 'Show assigned gates on each booking'],
            ['Charter', 'Hangar', 'fleet.registry', 'Check seats and use reference weight when aircraft data is missing'],
            ['Deadhead', 'Operations', 'points.travel', 'Record jumpseat points spending'],
            ['Reposition', 'Operations', 'points.travel', 'Record aircraft transfer points spending'],
            ['Roster', 'Operations', 'points.recovery', 'Recalculate points after assignment changes'],
            ['Challenges', 'Operations', 'points.recovery', 'Recalculate points after event progress changes'],
            ['Logbook', 'Operations', 'points.history', 'Show points for each accepted flight'],
        ];
        $providers = $registry->available();
        $rows = [];
        foreach ($pairs as [$feature, $partner, $capability, $description]) {
            $consumer = 'OpenSim'.$feature;
            $provider = 'OpenSim'.$partner;
            $missing = [];
            if (!in_array($consumer, $providers, true)) $missing[] = $consumer;
            if (($providers[$capability] ?? null) !== $provider) $missing[] = $provider;
            $rows[] = compact('feature', 'partner', 'description', 'missing');
        }
        return $rows;
    }

    public function inspect(array $catalogue, callable $lookup): array
    {
        $rows = [];
        foreach ($catalogue['modules'] as $entry) {
            $module = $lookup($entry['module'] ?? $entry['legacy_id']);
            $missing = [];
            $required = isset($entry['module']) ? $entry['target_dependencies'] : ($entry['legacy_dependencies']['required'] ?? []);
            foreach ($required as $dependency) {
                $candidate = $lookup($dependency);
                if (!$candidate || !$candidate->isEnabled()) {
                    $missing[] = $dependency;
                }
            }
            $rows[] = $entry + [
                'installed' => $module !== null,
                'enabled' => $module ? $module->isEnabled() : false,
                'missing_dependencies' => $missing,
            ];
        }
        return $rows;
    }
}
