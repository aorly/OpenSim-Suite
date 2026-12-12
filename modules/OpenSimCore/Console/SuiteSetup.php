<?php
namespace Modules\OpenSimCore\Console;

use Illuminate\Console\Command;
use Modules\OpenSimCore\Services\SetupReport;

final class SuiteSetup extends Command
{
    protected $signature='opensim:setup {--apply : Run pending migrations for enabled suite modules only}';
    protected $description='Inspect suite compatibility and report pending installation steps';

    public function handle(SetupReport $report): int
    {
        $state=$report->inspect();
        foreach ($state['checks'] as $label=>$ok) $this->line(($ok?'OK ':'CHECK ').$label);
        foreach ($state['rows'] as $row) {
            if (!$row['enabled']) continue;
            $this->line($row['name'].' · '.$row['package'].' · '.$row['count'].' pending '.implode(', ',$row['issues']));
        }
        if (!$state['ready']) return 1;
        if (!$state['pending']) {
            $this->info('Enabled suite migrations are current.');
            return 0;
        }
        if (!$this->option('apply')) {
            $this->warn('Back up the database, then run php artisan opensim:setup --apply');
            return 2;
        }
        if ($this->call('migrate',['--path'=>array_values($state['paths']),'--realpath'=>true,'--force'=>true])!==0) return 1;
        return $report->inspect()['pending'] ? 1 : 0;
    }
}
