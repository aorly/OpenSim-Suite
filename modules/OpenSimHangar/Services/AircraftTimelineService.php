<?php
namespace Modules\OpenSimHangar\Services;
use App\Models\Aircraft;
use App\Models\Pirep;
use App\Models\Enums\PirepState;
use Illuminate\Support\Facades\{DB,Schema,Log};
use Carbon\CarbonImmutable;

class AircraftTimelineService
{
    public function build(Aircraft $aircraft, bool $admin, string $filter = 'all'): array
    {
        $items=[]; $unavailable=[];
        $add=function($kind,$title,$detail,$at,$url,$source) use (&$items) {
            $date=$at ? CarbonImmutable::parse($at,'UTC')->utc() : null;
            $items[]=compact('kind','title','detail','url','source')+['at'=>$date?->format('Y-m-d H:i:s \U\T\C') ?? 'Time not recorded','sort'=>$date?->timestamp ?? 0];
        };
        $read=function($label,$table,$callback) use (&$unavailable) {
            try { if (!Schema::hasTable($table)) { $unavailable[]=$label.' not installed'; return; } $callback(); }
            catch (\Throwable $e) { $unavailable[]=$label.' unavailable'; Log::warning('Aircraft timeline source unavailable',['source'=>$label,'exception'=>$e]); }
        };
        $read('Flights','pireps',function() use ($aircraft,$add) {
            foreach(Pirep::where('aircraft_id',$aircraft->id)->where('state',PirepState::ACCEPTED)->orderByDesc('submitted_at')->limit(25)->get() as $p) $add('flight',$p->ident.' · '.$p->dpt_airport_id.' → '.$p->arr_airport_id,'Accepted flight report · '.(int)$p->flight_time.' recorded minutes',$p->getRawOriginal('block_on_time') ?: $p->submitted_at,route('frontend.pireps.show',[$p->id]),'Accepted PIREP');
        });
        $read('Transfers','jetsgo_aircraft_transfers',function() use ($aircraft,$add,$admin) {
            foreach(DB::table('jetsgo_aircraft_transfers')->where('aircraft_id',$aircraft->id)->orderByDesc('completed_at')->limit(25)->get() as $t) $add('transfer',$t->origin.' → '.$t->destination,'Recorded aircraft transfer #'.$t->id.($admin ? ' · '.strip_tags((string)money($t->amount_minor,$t->currency)).' charged' : ''),$t->completed_at,$admin ? url('/admin/opensim-transfers') : route('opensimhangar.index'),'Transfer receipt');
        });
        $read('Maintenance','jetsgo_maintenance_jobs',function() use ($aircraft,$add,$admin) {
            foreach(DB::table('jetsgo_maintenance_jobs')->where('aircraft_id',$aircraft->id)->orderByDesc('updated_at')->limit(25)->get() as $j) {
                foreach(['started_at'=>'Opened','completed_at'=>'Signed off','cancelled_at'=>'Cancelled'] as $field=>$state) if(!empty($j->$field)) $add('maintenance',$state.' · '.$j->title,'Work order #'.$j->id.($admin && $j->amount!==null ? ' · '.number_format((float)$j->amount,2).' '.$j->currency : ''),$j->$field,(\Illuminate\Support\Facades\Route::has('opensimoperations.maintenance.show') ? route('opensimoperations.maintenance.show',[$aircraft->registration]) : route('opensimhangar.index')),'Maintenance work order');
            }
        });
        $read('Defects','jetsgo_defect_reports',function() use ($aircraft,$add) {
            foreach(DB::table('jetsgo_defect_reports')->where('aircraft_id',$aircraft->id)->orderByDesc('updated_at')->limit(25)->get() as $d) $add('defect',$d->title,$d->component.' · '.$d->priority.' · current status '.$d->status,$d->updated_at,(\Illuminate\Support\Facades\Route::has('opensimoperations.maintenance.show') ? route('opensimoperations.maintenance.show',[$aircraft->registration]) : route('opensimhangar.index')),'Defect report · latest recorded update');
        });
        usort($items,fn($a,$b)=>$b['sort']<=>$a['sort']);
        if($filter!=='all')$items=array_values(array_filter($items,fn($i)=>$i['kind']===$filter));
        return ['items'=>array_slice($items,0,60),'unavailable'=>$unavailable];
    }
}
