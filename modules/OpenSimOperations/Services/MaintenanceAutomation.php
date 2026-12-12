<?php
namespace Modules\OpenSimOperations\Services;

use App\Models\Aircraft;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MaintenanceAutomation
{
    private ?MaintenanceService $service = null;
    private ?DefectService $defects = null;
    private array $sweepErrors = [];
    private function defects(): DefectService
    {
        return $this->defects ??= app(DefectService::class);
    }
    public function accepted($event): void
    {
        $id=$event->pirep->aircraft_id;
        if (!$id) { return; }
        try {
            if (DB::transactionLevel() > 0) {
                DB::afterCommit(function () use ($id) { $this->check($id,'accepted-pirep'); });
            } else {
                $this->check($id,'accepted-pirep');
            }
        }
        catch (\Throwable $e) { Log::error('Maintenance acceptance hook failed',['aircraft_id'=>$id,'exception'=>$e]); }
    }

    public function hourly($event=null): bool
    {
        $lock=null;
        try {
            $lock=Cache::lock('jetsgo-maintenance-sweep',3600);
            if (!$lock->get()) { return true; }
            $this->sweepErrors = [];
            app(JobHealthService::class)->started('maintenance');
            ($this->service ??= app(MaintenanceService::class))->ensure();
            DB::table('jetsgo_maintenance_automation')->where('id',1)->update(['last_tick_at'=>now(),'last_error'=>null]);
            $this->defects()->ensure();
            $this->releaseDue();
            $this->syncPilotNotices();
            $last=DB::table('jetsgo_maintenance_automation')->where('id',1)->value('last_sweep_at');
            if ($last && \Carbon\Carbon::parse($last)->greaterThanOrEqualTo(now()->startOfHour())) { return $this->finishHealth(); }
            $rows=Aircraft::with('subfleet.airline')->get(); $priorities=[];
            foreach ($rows as $row) {
                $profile=$this->service->profile($row); $priority=$profile['inspection_required'] ? 1000000 : 0;
                foreach ($profile['components'] as $component) {
                    if ($component['due']) { $priority=max($priority,100000 + max($component['hours']/$component['interval']['hours'],$component['cycles']/$component['interval']['cycles'],$component['days']/$component['interval']['days'])*100); }
                }
                $repair=$this->defects()->approvedRepair($row->id);
                if ($repair) { $priority=max($priority,$repair->priority==='high' ? 3000000 : 2000000); }
                $priorities[$row->id]=$priority;
            }
            foreach ($rows->sortByDesc(function ($row) use ($priorities) { return $priorities[$row->id]; }) as $row) { $this->check($row->id,'hourly'); }
            app(PilotMaintenanceNoticeService::class)->sync();
            DB::table('jetsgo_maintenance_automation')->where('id',1)->update(['last_sweep_at'=>now()]);
            return $this->finishHealth();
        } catch (\Throwable $e) { app(JobHealthService::class)->failed('maintenance', 'Maintenance sweep failed. Review application logs.'); Log::error('Maintenance sweep failed',['exception'=>$e]); try { DB::table('jetsgo_maintenance_automation')->where('id',1)->update(['last_error'=>'Maintenance task failed. Review the application log for details.']); } catch (\Throwable $ignored) {} return false; }
        finally { if ($lock) { $lock->release(); } }
    }

    private function finishHealth(): bool
    {
        $health = app(JobHealthService::class);
        if ($this->sweepErrors || DB::table('jetsgo_maintenance_checks')->where('result', 'error')->exists()) {
            $health->failed('maintenance', 'One or more maintenance checks, releases or notices failed. Review application logs.');
            return false;
        }
        $health->succeeded('maintenance');
        return true;
    }

    private function syncPilotNotices(): void
    {
        try { app(PilotMaintenanceNoticeService::class)->sync(); }
        catch (\Throwable $e) { $this->sweepErrors[] = 'notices'; Log::error('Pilot maintenance notification sync failed',['exception'=>$e]); }
    }

    private function releaseDue(): void
    {
        $service=$this->service ??= app(MaintenanceService::class);
        $jobs=\Modules\OpenSimOperations\Models\MaintenanceJob::where('status','in_progress')->whereNull('cancelled_at')->whereNotNull('debit_id')->where('ends_at','<=',now())->get(['id','aircraft_id']);
        foreach ($jobs as $job) {
            try {
                if ($service->autoRelease($job->id)) {
                    $this->record($job->aircraft_id,'cron-release','released','Work order #'.$job->id.' completed and aircraft released automatically.',null);
                }
            } catch (ValidationException $e) {
                $this->record($job->aircraft_id,'cron-release','blocked',implode(' ',array_merge(...array_values($e->errors()))),null);
            } catch (\Throwable $e) {
                $this->sweepErrors[] = 'release';
                Log::error('Automatic maintenance release failed',['work_order_id'=>$job->id,'exception'=>$e]);
                $this->record($job->aircraft_id,'cron-release','error','Automatic release failed. Review the application log.',null);
            }
        }
    }

    public function check($id,string $source): void
    {
        $kind=null;
        try {
            $service=$this->service ??= app(MaintenanceService::class); $service->ensure(); $this->defects()->ensure();
            // Serialize evaluation with manual starts, releases and other checks.
            DB::transaction(function () use ($id,$source,$service,&$kind) {
                $aircraft=Aircraft::with('subfleet.airline')->where('id',$id)->lockForUpdate()->first();
                if (!$aircraft) { return; }
                $previous=DB::table('jetsgo_maintenance_checks')->where('aircraft_id',$id)->first();
                if ($source==='hourly' && $previous && $previous->next_retry_at && \Carbon\Carbon::parse($previous->next_retry_at)->isFuture()) { return; }
                $profile=$service->profile($aircraft);
                if ($profile['active'] && $profile['active']->status==='in_progress' && \Carbon\Carbon::parse($profile['active']->ends_at)->lessThanOrEqualTo(now())) {
                    $service->autoRelease($profile['active']->id);
                    $aircraft->refresh(); $profile=$service->profile($aircraft);
                }
                $repair=$this->defects()->approvedRepair($id);
                $required=$service->requiredService($profile,$repair);
                $kind=$required['kind'] ?? null;
                $result='current'; $message='Recorded usage is within service intervals.';
                if ($profile['active']) {
                    $result='in_service'; $message='Work order in progress. Automatic sign-off runs after the scheduled finish.';
                } elseif ($kind) {
                    $result='attention'; $message='Service required: '.$service->settings($aircraft->subfleet_id)['jobs'][$kind]['name'].'.';
                    $config=DB::table('jetsgo_maintenance_automation')->where('id',1)->first();
                    $actor=$config->authorized_by ? \App\Models\User::find($config->authorized_by) : null;
                    if ($config->auto_start && $actor && $actor->hasRole('admin')) {
                        $service->start($id,$actor->id,$kind,'Automatic '.$source.' check; authorized by administrator #'.$actor->id.'.',true);
                        if ($repair) {
                            $work=\Modules\OpenSimOperations\Models\MaintenanceJob::where('aircraft_id',$id)->where('status','in_progress')->latest('id')->first();
                            if ($work) { $this->defects()->linkApprovedRepair($repair->id,$work); }
                        }
                        $result='started'; $message='Required service opened automatically and charged to airline funds.';
                    } else { $message.=' Automatic paid orders are disabled or their authorizing administrator is unavailable.'; }
                } elseif ($profile['score']===null) { $result='no_history'; $message='No accepted-flight or completed-service history available.'; }
                $this->record($id,$source,$result,$message,$kind);
            });
        } catch (ValidationException $e) {
            $this->record($id,$source,'blocked',implode(' ',array_merge(...array_values($e->errors()))),$kind);
        } catch (\Throwable $e) {
            if ($source === 'hourly') $this->sweepErrors[] = 'aircraft-check';
            Log::error('Maintenance check failed',['aircraft_id'=>$id,'exception'=>$e]);
            try { $this->record($id,$source,'error','Check failed. Review the application log.',$kind); } catch (\Throwable $ignored) {}
        }
    }

    private function record($id,$source,$result,$message,$kind): void
    {
        DB::transaction(function () use ($id,$source,$result,$message,$kind) {
            $previous=DB::table('jetsgo_maintenance_checks')->where('aircraft_id',$id)->lockForUpdate()->first();
            $changed=!$previous || $previous->result!==$result || $previous->message!==$message || $previous->required_kind!==$kind;
            $queued=in_array($result,['blocked','error','attention'],true);
            DB::table('jetsgo_maintenance_checks')->updateOrInsert(['aircraft_id'=>$id],[
                'source'=>$source,'result'=>$result,'message'=>$message,'checked_at'=>now(),
                'required_kind'=>$kind,'next_retry_at'=>$queued ? now()->startOfHour()->addHour() : null,
                'attempts'=>$queued ? ($previous ? $previous->attempts : 0)+1 : 0,
                'changed_at'=>$changed ? now() : ($previous->changed_at ?: $previous->checked_at),
            ]);
        });
    }
}
