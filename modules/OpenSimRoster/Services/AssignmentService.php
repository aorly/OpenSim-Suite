<?php
namespace Modules\OpenSimRoster\Services;
use App\Models\{Flight,User,Pirep};
use App\Models\Enums\{PirepState,UserState};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB,Schema,Log};
use Illuminate\Validation\ValidationException;
use Modules\OpenSimCore\Services\{OperatingCalendar, PilotFleet, CapabilityRegistry};
class AssignmentService
{
    public function __construct(private AssignmentSchema $schema){}
    public function flights(User $pilot)
    {
        $allowed = app(PilotFleet::class)->allowed($pilot);
        $query = app(OperatingCalendar::class)->apply(Flight::query())
            ->whereNull('owner_type')->whereNull('user_id')
            ->whereHas('airline', fn($q) => $q->where('active',true))
            ->whereHas('subfleets', fn($q) => $q->whereIn('subfleets.id',$allowed));
        if (setting('pilots.restrict_to_company')) $query->where('airline_id',$pilot->airline_id);
        return $query;
    }

    public function generate(User $pilot,?int $actor=null):int
    {
        if(!$this->schema->ready())throw ValidationException::withMessages(['assignment'=>'Install assignment storage first.']);
        $policy=$this->schema->policy();$now=CarbonImmutable::now('UTC');
        if((int)$pilot->state!==UserState::ACTIVE)throw ValidationException::withMessages(['assignment'=>'Only active pilots can receive a monthly roster.']);
        return DB::transaction(function() use($pilot,$actor,$policy,$now){
            $pilot=User::whereKey($pilot->id)->lockForUpdate()->firstOrFail();if((int)$pilot->state!==UserState::ACTIVE)throw ValidationException::withMessages(['assignment'=>'Pilot account is no longer active.']);$period=$now->startOfMonth()->toDateString();
            if(DB::table('jetsgo_assignments')->where('user_id',$pilot->id)->where('period',$period)->exists())return 0;
            $station=$pilot->curr_airport_id ?: $pilot->home_airport_id;
            $count=0;$used=[];
            for($slot=1;$slot<=(int)$policy['count'];$slot++){
                $q=$this->flights($pilot)->where('dpt_airport_id',$station)->where('flight_time','>',0)->where('flight_time','<=',(int)$policy['max_minutes'])->whereNotIn('id',$used);
                $f=$q->inRandomOrder()->first();if(!$f)break;
                $id=DB::table('jetsgo_assignments')->insertGetId(['user_id'=>$pilot->id,'period'=>$period,'slot'=>$slot,'flight_id'=>$f->id,'flight_ident'=>$f->ident,'departure'=>$f->dpt_airport_id,'arrival'=>$f->arr_airport_id,'starts_at'=>$now,'ends_at'=>$now->endOfMonth(),'status'=>'assigned','created_by'=>$actor,'created_at'=>$now,'updated_at'=>$now]);
                $this->schema->audit($id,$actor,'assigned','Monthly sector generated from published flights operating on the issue date.');$used[]=$f->id;$station=$f->arr_airport_id;$count++;
            }
            return $count;
        },3);
    }
    public function reconcile(int $userId):void
    {
        if(!$this->schema->ready())return;
        DB::transaction(function() use($userId){
            User::whereKey($userId)->lockForUpdate()->first();
            $rows=DB::table('jetsgo_assignments')->where('user_id',$userId)->where('status','!=','cancelled')->where(function($q){$q->whereNotNull('pirep_id')->orWhere('ends_at','>=',now('UTC')->subMonths(2));})->lockForUpdate()->get();
            $used=[];$changed=false;
            foreach($rows->sortBy('starts_at') as $row){
                $q=Pirep::where('user_id',$userId)->where('state',PirepState::ACCEPTED)->where('flight_id',$row->flight_id)->whereNotIn('id',$used)
                    ->whereBetween('submitted_at',[$row->starts_at,$row->ends_at]);
                if($row->departure)$q->where('dpt_airport_id',$row->departure);if($row->arrival)$q->where('arr_airport_id',$row->arrival);
                // Native awards cannot be backfilled from a flight submitted before the assignment was issued.
                if(!$row->legacy_id)$q->where('submitted_at','>=',$row->created_at);
                $p=$q->orderBy('submitted_at')->orderBy('id')->first();if($p)$used[]=$p->id;
                $status=$p ? 'completed' : 'assigned';$pid=$p?->id;
                if($row->status!==$status || (string)$row->pirep_id!==(string)$pid){
                    DB::table('jetsgo_assignments')->where('id',$row->id)->update(['status'=>$status,'pirep_id'=>$pid,'completed_at'=>$p?->submitted_at,'updated_at'=>now('UTC')]);
                    $this->schema->audit($row->id,null,$p ? 'completed' : 'completion-reversed',$p ? 'Accepted PIREP '.$p->id.' matched pilot, flight, route and duty window.' : 'The linked accepted PIREP no longer qualifies.');$changed=true;
                }
            }
            if($changed)app(CapabilityRegistry::class)->resolve('points.recovery')?->markDirty($userId);
        },3);
    }
    public function accepted($event):void {$this->event($event);}
    public function rejected($event):void {$this->event($event);}
    private function event($event):void
    {
        try{$this->reconcile((int)$event->pirep->user_id);app(CapabilityRegistry::class)->resolve('points.recovery')?->process((int)$event->pirep->user_id,true);}
        catch(\Throwable $e){Log::error('Assignment reconciliation deferred to hourly recovery',['exception'=>$e,'user_id'=>$event->pirep->user_id]);}
    }
    public function hourly():void
    {
        app(\Modules\OpenSimCore\Services\CronMonitor::class)->track('roster', function () {
            if (!$this->schema->ready()) return 'Run the assignment migrations.';
            $failed = 0;
            DB::table('jetsgo_assignments')->select('user_id')->distinct()->orderBy('user_id')
                ->chunk(100, function ($rows) use (&$failed) {
                    foreach ($rows as $row) {
                        try { $this->reconcile((int)$row->user_id); }
                        catch (\Throwable $e) { ++$failed; report($e); }
                    }
                });
            return $failed ? "$failed pilot records failed reconciliation." : null;
        });
    }
    public function cancel(int $id,int $actor,string $reason):void
    {
        DB::transaction(function() use($id,$actor,$reason){$row=DB::table('jetsgo_assignments')->where('id',$id)->lockForUpdate()->first();abort_unless($row,404);if($row->status==='completed')throw ValidationException::withMessages(['assignment'=>'Completed assignments cannot be cancelled.']);if($row->status==='cancelled')return;DB::table('jetsgo_assignments')->where('id',$id)->update(['status'=>'cancelled','notes'=>$reason,'updated_at'=>now('UTC')]);$this->schema->audit($id,$actor,'cancelled',$reason);});
    }
    public function importLegacy(int $actor):int
    {
        if(!Schema::hasTable('disposable_assignments'))return 0;
        $count=0;
        DB::table('disposable_assignments')->orderBy('id')->chunkById(100,function($rows) use($actor,&$count){foreach($rows as $row){
            if(DB::table('jetsgo_assignments')->where('legacy_id',$row->id)->exists())continue;
            if((int)$row->assignment_month<1 || (int)$row->assignment_month>12 || (int)$row->assignment_year<2000 || (int)$row->assignment_year>2100)continue;
            try{$date=CarbonImmutable::create((int)$row->assignment_year,(int)$row->assignment_month,1,0,0,0,'UTC');}catch(\Throwable $e){continue;}
            $f=Flight::withTrashed()->find($row->flight_id);
            DB::transaction(function() use($row,$date,$f,$actor,&$count){
                User::whereKey($row->user_id)->lockForUpdate()->first();if(DB::table('jetsgo_assignments')->where('legacy_id',$row->id)->exists())return;
                $report=Pirep::where('user_id',$row->user_id)->where('flight_id',$row->flight_id)->where('state',PirepState::ACCEPTED)->whereBetween('submitted_at',[$date,$date->endOfMonth()])->orderBy('submitted_at')->orderBy('id')->first();
                $slot=(int)($row->assignment_order ?? 0);
                if($slot<1 || DB::table('jetsgo_assignments')->where('user_id',$row->user_id)->where('period',$date->toDateString())->where('slot',$slot)->exists())$slot=(int)DB::table('jetsgo_assignments')->where('user_id',$row->user_id)->where('period',$date->toDateString())->max('slot')+1;
                $id=DB::table('jetsgo_assignments')->insertGetId(['user_id'=>$row->user_id,'period'=>$date->toDateString(),'slot'=>$slot,'flight_id'=>$row->flight_id,'flight_ident'=>$f?->ident ?: 'Archived flight '.$row->flight_id,'departure'=>$report?->dpt_airport_id ?: $f?->dpt_airport_id,'arrival'=>$report?->arr_airport_id ?: $f?->arr_airport_id,'starts_at'=>$date,'ends_at'=>$date->endOfMonth(),'status'=>$report ? 'completed':'assigned','pirep_id'=>$report?->id,'completed_at'=>$report?->submitted_at,'legacy_id'=>$row->id,'created_by'=>$actor,'created_at'=>$row->created_at ?? $date,'updated_at'=>now('UTC')]);
                $this->schema->audit($id,$actor,'legacy-import','Copied Disposable assignment #'.$row->id.' without deleting its source.');app(CapabilityRegistry::class)->resolve('points.recovery')?->markDirty((int)$row->user_id);$count++;
            },3);
        }});
        return $count;
    }
}
