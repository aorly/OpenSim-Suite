<?php
namespace Modules\OpenSimCore\Services;

use Illuminate\Support\Facades\Log;

final class CronMonitor
{
    // Command name, human label and maximum gap in minutes, including grace.
    public function commands(): array
    {
        $jobs = [
            'schedule:run'=>['Scheduler heartbeat', 3],
            'cron:five'=>['Five-minute tasks', 10],
            'cron:fifteen'=>['Quarter-hour tasks', 25],
            'cron:thirty'=>['Half-hour tasks', 45],
            'cron:hourly'=>['Hourly tasks', 75],
            'cron:nightly'=>['Nightly tasks', 1560],
            'cron:weekly'=>['Weekly tasks', 10320],
            'cron:monthly'=>['Monthly tasks', 46080],
            'cache:prune-stale-tags'=>['Cache cleanup', 75],
            'opensim:updates'=>['Update worker', 75],
        ];
        if (!config('queue.worker', false)) $jobs['cron:queue'] = ['Queue processing', 3];
        if (config('activitylog.enabled', false) === true) $jobs['cron:activitylog-clean'] = ['Activity cleanup', 1560];
        if (config('backup.backup.enabled', false) === true) {
            foreach (['run','clean','monitor'] as $name) $jobs['cron:backup-'.$name] = ['Backup '.$name,1560];
        }
        return $jobs;
    }

    private function path(string $key): string
    {
        return storage_path('app/opensim/health/'.hash('sha256',$key).'.json');
    }

    public function record(string $key, string $event, string $message = ''): void
    {
        try {
            $file = $this->path($key);
            if (!is_dir(dirname($file))) app('files')->ensureDirectoryExists(dirname($file),0700);
            $handle = fopen($file.'.lock','c');
            try {
                if (!$handle || !flock($handle, LOCK_EX)) throw new \RuntimeException('Monitor lock failed');
                $state = is_file($file) ? json_decode(file_get_contents($file),true) : [];
                if (!is_array($state)) $state = [];
                $state[$event] = time();
                $state['outcome'] = $event;
                $state['message'] = $message;
                app('files')->replace($file, json_encode($state,JSON_THROW_ON_ERROR),0600);
            } finally {
                if (is_resource($handle)) fclose($handle);
            }
        } catch (\Throwable $e) {
            Log::warning('OpenSim could not save job status', ['job'=>$key]);
        }
    }

    public function track(string $job, callable $work): void
    {
        $this->record($job,'started');
        try {
            $warning = $work();
            $this->record($job, $warning ? 'failure' : 'success', $warning ?: '');
        } catch (\Throwable $e) {
            $this->record($job,'failure','Review the application log for this run.');
            report($e);
        }
    }

    public static function status(array $state, int $minutes, int $now): string
    {
        $event = $state['outcome'] ?? null;
        if (!$state) return 'Not observed';
        if (!in_array($event,['started','success','failure','skipped'],true)) return 'Unavailable';
        $at = $state[$event] ?? null;
        if (!is_int($at) || $at <= 0 || $at > $now+60) return 'Clock error';
        if ($event === 'failure') return 'Failed';
        if ($now-$at > $minutes*60) return 'Overdue';
        return match($event) {
            'started'=>'Running', 'skipped'=>'Skipped', default=>'Succeeded',
        };
    }

    public function rows(CapabilityRegistry $registry): array
    {
        $rows = [];
        $jobs = $this->commands();
        foreach ([
            'maintenance'=>['pilot.points','Maintenance sweep'],
            'points'=>['pilot.points','Points reconciliation'],
            'charters'=>['charter.missions','Charter replenishment'],
            'roster'=>['pilot.assignments','Roster reconciliation'],
            'jumpseat'=>['travel.pilot','Jumpseat points retries'],
            'transfers'=>['travel.aircraft','Transfer points retries'],
        ] as $key=>[$capability,$label]) {
            if (!$registry->resolve($capability)) continue;
            if (in_array($key,['jumpseat','transfers'],true) && !$registry->resolve('points.travel')) continue;
            $jobs[$key] = [$label,75];
        }
        foreach ($jobs as $key=>[$label,$minutes]) {
            $file = $this->path($key);
            try {
                $state = is_file($file) ? json_decode(file_get_contents($file), true, 16, JSON_THROW_ON_ERROR) : [];
                $status = self::status($state,$minutes,time());
            } catch (\Throwable $e) {
                $state = [];
                $status = 'Unavailable';
            }
            $rows[] = compact('key','label','minutes','status','state');
        }
        return $rows;
    }
}
