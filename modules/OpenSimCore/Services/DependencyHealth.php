<?php
namespace Modules\OpenSimCore\Services;

/** Read-only diagnostics: installed legacy modules are never marked portable. */
class DependencyHealth
{
    public function inspect(array $catalogue, callable $lookup): array
    {
        $rows = [];
        foreach ($catalogue['modules'] as $entry) {
            $module = $lookup($entry['legacy_id']);
            $missing = [];
            foreach ($entry['legacy_dependencies']['required'] ?? [] as $dependency) {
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
