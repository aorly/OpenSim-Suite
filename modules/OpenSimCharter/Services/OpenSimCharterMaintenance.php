<?php
namespace Modules\OpenSimCharter\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OpenSimCharterMaintenance
{
    public function run(int $force = 0): ?array
    {
        $result = Cache::lock('opensimcharter-maintenance', 900)->get(function () use ($force) {
            $target = (int) app(CharterPolicyService::class)->policy()['active_target'];
            if ($target > 0) return CharterGeneratorService::rotateAndRefresh($target, max(0, min(10, $force)));
            return ['cleaned' => CharterGeneratorService::cleanInvalidOrExpired(), 'generated' => 0,
                'total_open' => \Modules\OpenSimCharter\Models\CharterRequest::open()->count()];
        });
        return is_array($result) ? $result : null;
    }

    public function hourly(): void
    {
        app(\Modules\OpenSimCore\Services\CronMonitor::class)->track('charters', function () {
            $result = $this->run();
            if (!$result) return 'Another replenishment holds the lock. Check the next run.';
            if ($result['total_open'] === 0 && (int) app(CharterPolicyService::class)->policy()['active_target'] > 0) {
                Log::warning('Charter board remains empty after replenishment.');
                return 'No open charters. Review fleet eligibility, runway records and generation logs.';
            }
            return null;
        });
    }
}
