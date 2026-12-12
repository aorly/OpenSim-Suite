<?php
namespace Modules\OpenSimOperations\Services;
use App\Models\Pirep;
use App\Models\Enums\PirepState;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class DefectService
{
    public const STATUSES = ['reported','reviewing','deferred','resolved','dismissed'];
    private bool $schemaReady=false;
    public function ensure(): void
    {
        if ($this->schemaReady) { return; }
        app(MaintenanceService::class)->ensure();
        if (!Schema::hasTable('jetsgo_defect_reports')) {
            try { Schema::create('jetsgo_defect_reports', function (Blueprint $t) {
                $t->bigIncrements('id'); $t->unsignedBigInteger('user_id')->index();
                $t->unsignedBigInteger('aircraft_id')->index(); $t->string('pirep_id',100)->index();
                $t->string('registration',40); $t->string('flight_ident',120);
                $t->string('component',20); $t->string('phase',20); $t->string('priority',20);
                $t->string('title',160); $t->text('description'); $t->string('status',20)->default('reported')->index();
                $t->unsignedBigInteger('work_order_id')->nullable()->index(); $t->timestamp('deferred_until')->nullable();
                $t->unsignedBigInteger('reviewed_by')->nullable(); $t->text('findings')->nullable();
                $t->unsignedInteger('version')->default(1); $t->string('request_key',40); $t->timestamps();
                $t->unique(['user_id','request_key'],'jetsgo_defect_submission');
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_defect_reports')) { throw $e; } }
        }
        foreach (['repair_kind'=>function ($t) { $t->string('repair_kind',30)->nullable(); },'repair_approved_by'=>function ($t) { $t->unsignedBigInteger('repair_approved_by')->nullable(); },'auto_resolve'=>function ($t) { $t->boolean('auto_resolve')->default(false); }] as $name=>$callback) {
            if (!Schema::hasColumn('jetsgo_defect_reports',$name)) {
                try { Schema::table('jetsgo_defect_reports',$callback); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasColumn('jetsgo_defect_reports',$name)) { throw $e; } }
            }
        }
        if (!Schema::hasTable('jetsgo_defect_history')) {
            try { Schema::create('jetsgo_defect_history', function (Blueprint $t) {
                $t->bigIncrements('id'); $t->unsignedBigInteger('defect_id')->index();
                $t->unsignedBigInteger('user_id'); $t->string('from_status',20)->nullable(); $t->string('to_status',20);
                $t->text('notes'); $t->text('metadata')->nullable(); $t->timestamp('created_at');
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_defect_history')) { throw $e; } }
        }
        $this->schemaReady=true;
    }
    public function pilotFlights($userId)
    {
        return Pirep::with('aircraft')->where('user_id',$userId)->whereIn('state',[PirepState::PENDING,PirepState::ACCEPTED])->whereNotNull('submitted_at')->whereNotNull('aircraft_id')->whereHas('aircraft');
    }
    public function submit($userId, array $values): int
    {
        $this->ensure();
        return DB::transaction(function () use ($userId,$values) {
            $existing = DB::table('jetsgo_defect_reports')->where('user_id',$userId)->where('request_key',$values['request_key'])->first();
            if ($existing) { return $existing->id; }
            $pirep = $this->pilotFlights($userId)->where('id',$values['pirep_id'])->firstOrFail();
            if (!$pirep->aircraft) { throw ValidationException::withMessages(['pirep_id'=>'The aircraft linked to this flight is no longer available.']); }
            $record = ['user_id'=>$userId,'aircraft_id'=>$pirep->aircraft_id,'pirep_id'=>$pirep->id,'registration'=>$pirep->aircraft->registration,'flight_ident'=>$pirep->ident,
                'component'=>$values['component'],'phase'=>$values['phase'],'priority'=>$values['priority'],'title'=>$values['title'],'description'=>$values['description'],
                'status'=>'reported','version'=>1,'request_key'=>$values['request_key'],'created_at'=>now(),'updated_at'=>now()];
            $inserted = DB::table('jetsgo_defect_reports')->insertOrIgnore($record);
            $id = DB::table('jetsgo_defect_reports')->where('user_id',$userId)->where('request_key',$values['request_key'])->value('id');
            if (!$id) { throw new \RuntimeException('Unable to store the defect report.'); }
            if ($inserted) { DB::table('jetsgo_defect_history')->insert(['defect_id'=>$id,'user_id'=>$userId,'from_status'=>null,'to_status'=>'reported','notes'=>'Pilot submitted the simulated issue.','created_at'=>now()]); }
            return (int)$id;
        });
    }
    public function review(int $id, int $userId, array $values): void
    {
        $this->ensure();
        DB::transaction(function () use ($id,$userId,$values) {
            $report = DB::table('jetsgo_defect_reports')->where('id',$id)->lockForUpdate()->first();
            abort_unless($report,404);
            if ($report->version != $values['version']) { throw ValidationException::withMessages(['status'=>'This report changed while you were reviewing it. Reload before saving.']); }
            $status = $values['status'];
            if (in_array($report->status,['resolved','dismissed']) && !in_array($status,[$report->status,'reviewing'])) { throw ValidationException::withMessages(['status'=>'Reopen the report for review before changing its disposition.']); }
            $jobId = !empty($values['work_order_id']) ? (int)$values['work_order_id'] : null;
            if ($jobId) {
                $job = DB::table('jetsgo_maintenance_jobs')->where('id',$jobId)->where('aircraft_id',$report->aircraft_id)->first();
                if (!$job) { throw ValidationException::withMessages(['work_order_id'=>'The work order must belong to the reported aircraft.']); }
                if ($status === 'resolved' && $job->status !== 'completed') { throw ValidationException::withMessages(['status'=>'Complete and sign off the linked work order before resolving the report.']); }
            }
            $deferred = $status === 'deferred' ? Carbon::parse($values['deferred_until'],'UTC')->endOfDay() : null;
            if ($jobId!=$report->work_order_id || $status!=='reviewing' || in_array($report->status,['resolved','dismissed'])) {
                DB::table('jetsgo_defect_reports')->where('id',$id)->update(['repair_approved_by'=>null,'auto_resolve'=>false]);
            }
            DB::table('jetsgo_defect_reports')->where('id',$id)->update(['status'=>$status,'work_order_id'=>$jobId,'deferred_until'=>$deferred,'reviewed_by'=>$userId,'findings'=>$values['findings'],'version'=>$report->version+1,'updated_at'=>now()]);
            DB::table('jetsgo_defect_history')->insert(['defect_id'=>$id,'user_id'=>$userId,'from_status'=>$report->status,'to_status'=>$status,'notes'=>$values['findings'],
                'metadata'=>json_encode(['previous_work_order_id'=>$report->work_order_id,'work_order_id'=>$jobId,'deferred_until'=>$deferred ? $deferred->toIso8601String() : null]),'created_at'=>now()]);
        });
    }
    public function approveRepair(int $id,int $userId,array $values): void
    {
        $this->ensure();
        DB::transaction(function () use ($id,$userId,$values) {
            $report=DB::table('jetsgo_defect_reports')->where('id',$id)->lockForUpdate()->first(); abort_unless($report,404);
            if ($report->version!=$values['version']) { throw ValidationException::withMessages(['repair_kind'=>'This report changed. Reload before approving repair.']); }
            if (in_array($report->status,['resolved','dismissed']) || $report->work_order_id) { throw ValidationException::withMessages(['repair_kind'=>'Only an open, unlinked report can be queued for repair.']); }
            DB::table('jetsgo_defect_reports')->where('id',$id)->update(['repair_kind'=>$values['repair_kind'],'repair_approved_by'=>$userId,'auto_resolve'=>(bool)$values['auto_resolve'],
                'status'=>'reviewing','deferred_until'=>null,'version'=>$report->version+1,'reviewed_by'=>$userId,'findings'=>$values['findings'],'updated_at'=>now()]);
            DB::table('jetsgo_defect_history')->insert(['defect_id'=>$id,'user_id'=>$userId,'from_status'=>$report->status,'to_status'=>'reviewing','notes'=>$values['findings'],
                'metadata'=>json_encode(['repair_kind'=>$values['repair_kind'],'auto_resolve'=>(bool)$values['auto_resolve'],'action'=>'repair-approved']),'created_at'=>now()]);
        });
    }
    public function approvedRepair($aircraftId,bool $lock=false)
    {
        $query=DB::table('jetsgo_defect_reports')->where('aircraft_id',$aircraftId)->where('status','reviewing')->whereNull('work_order_id')->whereNotNull('repair_approved_by')->whereNotNull('repair_kind')
            ->orderByRaw("CASE WHEN priority = 'high' THEN 0 ELSE 1 END")->orderBy('created_at');
        return $lock ? $query->lockForUpdate()->first() : $query->first();
    }
    public function linkApprovedRepair($reportId,$job): void
    {
        $report=DB::table('jetsgo_defect_reports')->where('id',$reportId)->lockForUpdate()->first();
        if (!$report || $report->status!=='reviewing' || $report->work_order_id || $report->aircraft_id!=$job->aircraft_id || $report->repair_kind!==$job->kind) { return; }
        DB::table('jetsgo_defect_reports')->where('id',$reportId)->update(['work_order_id'=>$job->id,'version'=>$report->version+1,'updated_at'=>now()]);
        DB::table('jetsgo_defect_history')->insert(['defect_id'=>$reportId,'user_id'=>$report->repair_approved_by,'from_status'=>$report->status,'to_status'=>$report->status,
            'notes'=>'Approved repair linked automatically to funded work order #'.$job->id.'.','metadata'=>json_encode(['work_order_id'=>$job->id,'action'=>'repair-started']),'created_at'=>now()]);
    }
    public function completeRepairs($job): void
    {
        if (!Schema::hasTable('jetsgo_defect_reports') || !Schema::hasColumn('jetsgo_defect_reports','auto_resolve')) { return; }
        foreach (DB::table('jetsgo_defect_reports')->where('work_order_id',$job->id)->where('aircraft_id',$job->aircraft_id)->where('status','reviewing')->where('auto_resolve',true)->where('repair_kind',$job->kind)->lockForUpdate()->get() as $report) {
            DB::table('jetsgo_defect_reports')->where('id',$report->id)->update(['status'=>'resolved','version'=>$report->version+1,'updated_at'=>now()]);
            DB::table('jetsgo_defect_history')->insert(['defect_id'=>$report->id,'user_id'=>$report->repair_approved_by,'from_status'=>'reviewing','to_status'=>'resolved',
                'notes'=>'Automatic simulator resolution after approved repair work order #'.$job->id.' completed.','metadata'=>json_encode(['action'=>'repair-completed','work_order_id'=>$job->id,'automatic'=>true]),'created_at'=>now()]);
        }
    }
}
