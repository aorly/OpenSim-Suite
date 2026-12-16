<?php

namespace Modules\OpenSimOperations\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class JobHealthService
{
    public const JOBS = [
        'maintenance' => ['label' => 'Maintenance sweep', 'seconds' => 4500, 'cadence' => 'Hourly · 15 min grace'],
        'points' => ['label' => 'Points reconciliation', 'seconds' => 4500, 'cadence' => 'Hourly · 15 min grace'],
    ];

    public function started(string $job): void { $this->record($job, 'started'); }
    public function succeeded(string $job): void { $this->record($job, 'success'); }
    public function failed(string $job, string $message): void { $this->record($job, 'failure', $message); }

    private function record(string $job, string $event, ?string $message = null): void
    {
        if (!isset(self::JOBS[$job])) throw new \InvalidArgumentException('Unknown monitored job');
        app(\Modules\OpenSimCore\Services\CronMonitor::class)->record($job, $event, $message ?? '');
        try {
            if (app()->bound('opensim.operations.health')) {
                app('opensim.operations.health')($job, $event, $message);
            }
            Cache::lock('opensim-job-health-lock-'.$job, 10)->block(3, function () use ($job, $event, $message) {
                $key = 'opensim-job-health-'.$job;
                $state = Cache::get($key, []);
                $state['last_'.$event] = CarbonImmutable::now('UTC')->format('Y-m-d\TH:i:s.uP');
                $state['outcome'] = $event;
                if ($event === 'failure') $state['failure_message'] = mb_substr($message ?? 'Job failed; review application logs.', 0, 240);
                Cache::forever($key, $state);
            });
        } catch (\Throwable $error) {
            Log::error('Could not persist scheduled job health', ['job' => $job, 'exception' => $error]);
        }
    }

    public function statuses(): array
    {
        $rows = [];
        foreach (self::JOBS as $job => $config) {
            try {
                $state = Cache::get('opensim-job-health-'.$job, []);
                $success = $this->date($state['last_success'] ?? null);
                $failure = $this->date($state['last_failure'] ?? null);
                $started = $this->date($state['last_started'] ?? null);
                $now = CarbonImmutable::now('UTC');
                $status = 'Not recorded yet';
                if (($success && $success->greaterThan($now->addMinute())) || ($failure && $failure->greaterThan($now->addMinute())) || ($started && $started->greaterThan($now->addMinute()))) $status = 'Clock error';
                elseif ($failure && (!$success || $failure->greaterThanOrEqualTo($success))) $status = 'Failed';
                elseif ($started && (!$success || $started->greaterThan($success))) $status = $started->diffInSeconds($now) > 1800 ? 'Completion overdue' : 'Running';
                elseif ($success) $status = $success->greaterThan($now->addMinute()) ? 'Clock error' : ($success->diffInSeconds($now) > $config['seconds'] ? 'Overdue' : 'Succeeded');
                $rows[] = $config + ['status' => $status, 'success' => $success?->format('d M H:i').' UTC',
                    'failure' => $failure?->format('d M H:i').' UTC', 'observed_at' => ($failure && (!$success || $failure->greaterThan($success)) ? $failure : $success)?->format('Y-m-d H:i:s \U\T\C'), 'has_success' => (bool) $success, 'has_failure' => (bool) $failure,
                    'message' => $status === 'Failed' ? ($state['failure_message'] ?? 'Review application logs.') : null];
            } catch (\Throwable $error) {
                $rows[] = $config + ['status' => 'Unavailable', 'has_success' => false, 'has_failure' => false, 'message' => 'Job status could not be read.'];
            }
        }
        return $rows;
    }

    private function date($value): ?CarbonImmutable
    {
        return is_string($value) && $value !== '' ? CarbonImmutable::parse($value, 'UTC')->utc() : null;
    }
}
