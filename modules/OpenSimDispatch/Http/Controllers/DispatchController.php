<?php
namespace Modules\OpenSimDispatch\Http\Controllers;
use App\Contracts\Controller;
use App\Models\{Aircraft,Bid,Flight};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimDispatch\Services\{DispatchSchema,DispatchService,DispatchAirports,DispatchEligibility};
class DispatchController extends Controller
{
    public function __construct(private readonly DispatchSchema $schema,private readonly DispatchAirports $airports,private readonly DispatchEligibility $eligibility){}
    public function index(Request $request)
    {
        $user=$request->user();$ready=$this->schema->ready();$policy=$ready?$this->schema->policy():DispatchSchema::DEFAULTS;
        $origin=strtoupper((string)old('dpt_airport_id',$request->input('dpt_airport_id',$user->curr_airport_id?:$user->home_airport_id)));
        if ($request->boolean('preview_data')) {
            return response()->json([
                'origin' => $origin,
                'user_id' => $user->id,
                'enabled' => $ready && $policy['enabled'],
                'csrf' => csrf_token(),
            ])->header('Cache-Control', 'private, no-store');
        }
        $choices=$ready?$this->eligibility->choices($user,$origin):collect();
        $history=$ready?DB::table('jetsgo_dispatches')->where('user_id',$user->id)->whereNotNull('flight_id')->orderByDesc('created_at')->limit(8)->get():collect();
        $legacy=\Illuminate\Support\Facades\Schema::hasTable('free_route_logs')?DB::table('free_route_logs')->where('user_id',$user->id)->orderByDesc('created_at')->limit(4)->get():collect();
        $booking=Bid::with('flight.airline')->where('user_id',$user->id)->latest()->first();
        return view('opensimdispatch::index',compact('ready','policy','origin','choices','history','legacy','booking'));
    }
    public function store(Request $request,DispatchService $service)
    {
        abort_unless($this->schema->ready(),503,'Free Route Dispatch needs administrator setup.');
        $result=$service->dispatch($request->user(),$request->all());
        $dispatch = !setting('simbrief.api_key') || !\Illuminate\Support\Facades\Route::has('frontend.simbrief.generate') ? route('frontend.flights.bids') : route('frontend.simbrief.generate', ['flight_id' => $result['flight']->id, 'aircraft_id' => $result['aircraft']->id]);
        if ($request->boolean('preview_data')) {
            return response()->json(['dispatch' => $dispatch])->header('Cache-Control', 'private, no-store');
        }
        return redirect()->to($dispatch);
    }
    public function airports(Request $request)
    {
        $v=$request->validate(['q'=>'nullable|string|max:100']);
        return response()->json(['results'=>array_map(fn($a)=>['id'=>$a['icao'],'text'=>$a['icao'].($a['iata']?' / '.$a['iata']:'').' · '.$a['name'].($a['location']?' · '.$a['location']:'')],$this->airports->search($v['q']??''))]);
    }
    public function preview(Request $request)
    {
        $v=$request->validate(['from'=>'required|regex:/^[A-Za-z0-9]{4}$/','to'=>'required|regex:/^[A-Za-z0-9]{4}$/|different:from']);
        $from=$this->airports->lookup($v['from']);$to=$this->airports->lookup($v['to']);
        if(!$from||!$to)return response()->json(['message'=>'Check both ICAO codes against the airport directory.'],422);
        return response()->json(['distance_nm'=>$this->airports->distance($from,$to),'from'=>$from->name,'to'=>$to->name]);
    }
    public function aircraft(Request $request)
    {
        $v=$request->validate(['from'=>'required|regex:/^[A-Za-z0-9]{4}$/','to'=>'nullable|regex:/^[A-Za-z0-9]{4}$/|different:from','flight_type'=>'nullable|in:C,H,P,K','aircraft_id'=>'nullable|integer|min:1']);
        $user=$request->user();$from=strtoupper($v['from']);
        $choices=$this->eligibility->choices($user,$from);
        if(!$request->boolean('preview_data')) return response()->json(['aircraft'=>$choices])->header('Cache-Control','private, no-store');
        $context=$this->eligibility->context($user);
        $positionedPilot=clone $user;$positionedPilot->curr_airport_id=$from;
        $models=Aircraft::with(['subfleet.fares','subfleet.airline'])->whereIn('id',$choices->pluck('id'))->get()->keyBy('id');
        $range=class_exists(\Modules\OpenSimCharter\Services\CharterRangeService::class)?app(\Modules\OpenSimCharter\Services\CharterRangeService::class):null;
        $profiles=[];
        $choices=$choices->map(function($row)use($models,$context,$positionedPilot,$from,$range,&$profiles){
            $a=$models[$row['id']];$positioned=clone $a;$positioned->airport_id=$from;
            // Separate non-location blockers; this does not claim a relocation has occurred.
            $blocker=$this->eligibility->reason($positionedPilot,$positioned,$from,$context);
            $fares=$a->subfleet->fares->where('active',true);
            $profile=$profiles[$a->icao]??= $range?->profile($a);
            $cargo=(float)$a->subfleet->cargo_capacity;
            return $row+['blocker'=>$blocker,'group'=>$blocker?'unavailable':($a->airport_id===$from?'local':'remote'),
                'seats'=>$fares->isEmpty()?null:(int)$fares->where('type',0)->sum(fn($f)=>(int)($f->pivot->capacity??$f->capacity)),
                'cargo_kg'=>$cargo>0?round((new \App\Support\Units\Mass($cargo,config('phpvms.internal_units.mass','lbs')))->toUnit('kg')):null,
                'range_nm'=>$profile['range_nm']??null];
        })->values();
        $bookingBlocked=!setting('bids.allow_multiple_bids',false)&&Bid::where('user_id',$user->id)->exists();
        $checks=[];$to=strtoupper($v['to']??'');$selected=$models->get($v['aircraft_id']??0);
        if($selected && $to){
            $analysis=$range?->analysis($selected,$from,$to);
            $known=$analysis && $analysis['limit_nm']!==null && $analysis['distance_nm']!==null;
            $checks[]=['key'=>'range','label'=>'Planning range','state'=>$known?($analysis['allowed']?'pass':'fail'):'review',
                'message'=>$known?round($analysis['planning_nm']).' nmi estimated routing / '.round($analysis['limit_nm']).' nmi limit after margin.':'A reviewed range profile or route coordinates are missing. Verify in SimBrief.'];
            array_push($checks, ...app(\Modules\OpenSimDispatch\Services\FreeRouteRecommendations::class)->runwayChecks($selected,$from,$to));
            $seats=$choices->firstWhere('id',$selected->id)['seats'];
            if(($v['flight_type']??'C')==='C' && !$seats)$checks[]=['key'=>'capacity','label'=>'Passenger capacity','state'=>'fail','message'=>'No active passenger fare capacity is configured. Choose another aircraft or operation.'];
        }
        $current=app(\Modules\OpenSimCore\Services\CurrentFlightService::class)->query()->where('user_id',$user->id)->orderByDesc('updated_at')->first();
        return response()->json(['aircraft'=>$choices,'preflight'=>[
            'checked_at'=>now('UTC')->toIso8601String(),'account_blocker'=>$this->eligibility->pilotReason($positionedPilot,$from,$context),
            'booking_blocker'=>$bookingBlocked?'You already have a reservation. Keep or cancel it in My bookings before reserving another flight.':null,
            'current_flight'=>$current?['id'=>$current->id]:null,
            'checks'=>$checks,
        ]])->header('Cache-Control','private, no-store');
    }
    public function cancelFlight(Request $request,\App\Services\PirepService $pireps,\App\Services\BidService $bids)
    {
        $input=$request->validate(['pirep_id'=>'required|string|max:64']);
        DB::transaction(function()use($request,$input,$pireps,$bids){
            $user=$request->user()->newQuery()->lockForUpdate()->findOrFail($request->user()->id);
            $report=\App\Models\Pirep::whereKey($input['pirep_id'])->where('user_id',$user->id)->lockForUpdate()->firstOrFail();
            if((int)$report->state===\App\Models\Enums\PirepState::CANCELLED)return;
            abort_unless(app(\Modules\OpenSimCore\Services\CurrentFlightService::class)->query()->whereKey($report->id)->exists(),409,'This report is no longer an unfinished current flight. Recheck availability.');
            $pireps->cancel($report);
            $flight=Flight::whereKey($report->flight_id)->lockForUpdate()->first();
            if($flight&&Bid::where('user_id',$user->id)->where('flight_id',$flight->id)->exists())$bids->removeBid($flight,$user);
        });
        return response()->json(['success'=>true])->header('Cache-Control','private, no-store');
    }
    public function admin()
    {
        $ready=$this->schema->ready();$policy=$ready?$this->schema->policy():DispatchSchema::DEFAULTS;
        $recent=$ready?DB::table('jetsgo_dispatches')->whereNotNull('flight_id')->orderByDesc('created_at')->limit(20)->get():collect();
        return view('opensimdispatch::admin',compact('ready','policy','recent'));
    }
    public function install(){ $this->schema->install();return redirect()->route('opensimdispatch.admin.index')->with('dispatch_status','Dispatch database installed.'); }
    public function settings(Request $request)
    {
        abort_unless($this->schema->ready(),503);
        $v=$request->validate(['enabled'=>'nullable|boolean','min_number'=>'required|integer|min:1|max:9999','max_number'=>'required|integer|gte:min_number|max:9999']);$v['enabled']=$request->boolean('enabled');
        DB::table('jetsgo_dispatch_settings')->where('key','policy')->update(['value'=>json_encode($v),'updated_at'=>now('UTC')]);
        return redirect()->route('opensimdispatch.admin.index')->with('dispatch_status','Dispatch settings saved.');
    }
}
