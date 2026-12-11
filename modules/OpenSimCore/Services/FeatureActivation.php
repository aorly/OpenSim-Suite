<?php
namespace Modules\OpenSimCore\Services;

use LogicException;

class FeatureActivation
{
    public function assertNoLegacyModule(string $legacy): void
    {
        if (!app()->bound('modules')) {
            return;
        }
        $module = app('modules')->find($legacy);
        if ($module && $module->isEnabled()) {
            throw new LogicException("Disable {$legacy} before enabling its OpenSim replacement. Existing data is retained.");
        }
    }
}
