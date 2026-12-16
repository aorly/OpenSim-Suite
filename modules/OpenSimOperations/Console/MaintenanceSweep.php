<?php
namespace Modules\OpenSimOperations\Console;

use Illuminate\Console\Command;
use Modules\OpenSimOperations\Services\MaintenanceAutomation;

class MaintenanceSweep extends Command
{
    protected $signature = 'opensim:maintenance-sweep';
    protected $description = 'Release elapsed maintenance every run; check usage and retry required services once per UTC hour.';

    public function handle(MaintenanceAutomation $automation): int
    {
        if (!$automation->hourly()) { $this->error('Maintenance sweep failed. Check the application log.'); return 1; }
        $this->info('Automatic releases processed; hourly maintenance check is current.');
        return 0;
    }
}
