<?php
namespace Modules\OpenSimCore\Console;

use Illuminate\Console\Command;
use Modules\OpenSimCore\Services\SuiteRelease;

final class SuiteUpdates extends Command
{
    protected $signature = 'opensim:updates {--check : Check only, without installing}';
    protected $description = 'Check official OpenSim releases and process approved suite patches';

    public function handle(SuiteRelease $releases): int
    {
        $state = $releases->run($this->option('check') ? 'check' : 'worker');
        $this->line($state['error'] ?? $state['result']);
        return $state['error'] ? 1 : 0;
    }
}
