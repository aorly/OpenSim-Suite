<?php
namespace Modules\OpenSimDispatch\Services;
use App\Models\{Aircraft,Airline,Bid,Flight,User};
use App\Models\Enums\FlightType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class DispatchService
{
    public function __construct(private readonly DispatchSchema $schema,private readonly DispatchAirports $airports,private readonly DispatchEligibility $eligibility){}
    public function dispatch(User $actor,array $input):array
    {
        $input['dpt_airport_id']=strtoupper(trim((string)($input['dpt_airport_id']??'')));$input['arr_airport_id']=strtoupper(trim((string)($input['arr_airport_id']??'')));
        \Illuminate\Support\Facades\Validator::make($input,['request_key'=>'required|uuid','dpt_airport_id'=>'required|regex:/^[A-Z0-9]{4}$/','arr_airport_id'=>'required|regex:/^[A-Z0-9]{4}$/|different:dpt_airport_id','alt_airport_id'=>'nullable|regex:/^[A-Za-z0-9]{4}$/','aircraft_id'=>'required|integer|min:1','flight_type'=>'required|in:C,H,P,K','planning_minutes'=>'nullable|integer|min:1|max:1440','route'=>'nullable|string|max:1000','notes'=>'nullable|string|max:500'])->validate();
        if(!$this->schema->ready())$this->fail('Free Route Dispatch needs administrator setup.');
        $data=$this->normalize($input);$key=$input['request_key'];$hash=hash('sha256',json_encode($data,JSON_THROW_ON_ERROR));
        return DB::transaction(function()use($actor,$data,$key,$hash){
            DB::table('jetsgo_dispatches')->insertOrIgnore(['id'=>$key,'user_id'=>$actor->id,'payload_hash'=>$hash,'aircraft_id'=>$data['aircraft_id'],'origin'=>$data['dpt_airport_id'],'destination'=>$data['arr_airport_id'],'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
            $record=DB::table('jetsgo_dispatches')->where('id',$key)->where('user_id',$actor->id)->lockForUpdate()->first();abort_unless($record,404);
            if(!hash_equals($record->payload_hash,$hash))$this->fail('This dispatch request was already used with different values. Reopen the dispatcher to start a new request.');
            if($record->flight_id){$flight=Flight::where('id',$record->flight_id)->where('user_id',$actor->id)->firstOrFail();$bid=Bid::where('id',$record->bid_id)->where('user_id',$actor->id)->first();if(!$bid)$this->fail('This flight was already dispatched and its reservation is no longer active. Start a new request if needed.');return ['flight'=>$flight,'bid'=>$bid,'aircraft'=>Aircraft::findOrFail($record->aircraft_id)];}
            $aircraft=Aircraft::where('id',$data['aircraft_id'])->lockForUpdate()->firstOrFail();$user=User::where('id',$actor->id)->lockForUpdate()->firstOrFail();
            $policy=$this->schema->policy();if(!$policy['enabled'])$this->fail('Dispatch is currently disabled by the airline.');
            $aircraft->load('subfleet.fares','subfleet.airline');
            $this->eligibility->assert($user,$aircraft,$data['dpt_airport_id']);
            if(!setting('bids.allow_multiple_bids',false)&&Bid::where('user_id',$user->id)->lockForUpdate()->first())$this->fail('You already have a reservation. Keep or cancel it from My bookings before dispatching another flight.');
            if($data['dpt_airport_id']===$data['arr_airport_id'])$this->fail('Departure and destination must be different airports.');
            $from=$this->airports->persist($data['dpt_airport_id']);$to=$this->airports->persist($data['arr_airport_id']);if($data['alt_airport_id'])$this->airports->persist($data['alt_airport_id']);
            $distance=$this->airports->distance($from,$to);
            $airline=Airline::where('id',$aircraft->subfleet->airline_id)->lockForUpdate()->firstOrFail();
            $number=$this->number((int)$airline->id,$policy);$callsign=$this->callsign((int)$airline->id,$number);
            $fares=$aircraft->subfleet->fares->where('active',true);
            if($data['flight_type']==='C'&&$fares->where('type',0)->sum(fn($f)=>(int)($f->pivot->capacity??$f->capacity))<1)$this->fail('This subfleet has no configured passenger fare capacity. Ask the airline team to configure it or select a suitable operation.');
            $departure=now('UTC')->addMinutes(30);$flight=new Flight();$flight->id=bin2hex(random_bytes(8));$flight->airline_id=$airline->id;$flight->flight_number=$number;$flight->callsign=$callsign;$flight->route_code='FREE';$flight->route_leg=1;
            $flight->dpt_airport_id=$from->id;$flight->arr_airport_id=$to->id;$flight->alt_airport_id=$data['alt_airport_id'];$flight->dpt_time=$departure->format('H:i');$flight->arr_time=$data['planning_minutes']?$departure->copy()->addMinutes($data['planning_minutes'])->format('H:i'):null;
            $flight->distance=new \App\Support\Units\Distance($distance,'nmi');$flight->flight_time=$data['planning_minutes']??0;$flight->flight_type=$data['flight_type'];$flight->route=$data['route'];$flight->notes=$data['notes'];$flight->level=0;$flight->active=true;$flight->visible=false;$flight->user_id=$user->id;$flight->days=0;$flight->has_bid=true;$flight->save();
            $flight->subfleets()->sync([$aircraft->subfleet_id]);
            foreach($fares as $fare)$flight->fares()->attach($fare->id,['price'=>$fare->pivot->price??$fare->price,'cost'=>$fare->pivot->cost??$fare->cost,'capacity'=>($data['flight_type']==='C'||($data['flight_type']==='H'&&(int)$fare->type===1))?($fare->pivot->capacity??$fare->capacity):0]);
            $bid=Bid::create(['user_id'=>$user->id,'flight_id'=>$flight->id,'aircraft_id'=>$aircraft->id]);
            DB::table('jetsgo_dispatches')->where('id',$key)->update(['flight_id'=>$flight->id,'bid_id'=>$bid->id,'distance_nm'=>$distance,'planning_minutes'=>$data['planning_minutes'],'status'=>'dispatched','updated_at'=>now('UTC')]);
            return compact('flight','bid','aircraft');
        },3);
    }
    public function normalize(array $input):array
    {
        return ['dpt_airport_id'=>strtoupper(trim($input['dpt_airport_id'])),'arr_airport_id'=>strtoupper(trim($input['arr_airport_id'])),'alt_airport_id'=>!empty($input['alt_airport_id'])?strtoupper(trim($input['alt_airport_id'])):null,'aircraft_id'=>(int)$input['aircraft_id'],'flight_type'=>$input['flight_type']??'C','planning_minutes'=>!empty($input['planning_minutes'])?(int)$input['planning_minutes']:null,'route'=>trim((string)($input['route']??''))?:null,'notes'=>trim((string)($input['notes']??''))?:null];
    }
    private function number(int $airline,array $policy):int
    {
        $used=Flight::withTrashed()->where('airline_id',$airline)->whereBetween('flight_number',[$policy['min_number'],$policy['max_number']])->lockForUpdate()->pluck('flight_number')->all();
        for($n=(int)$policy['min_number'];$n<=(int)$policy['max_number'];$n++)if(!in_array($n,$used))return $n;
        $this->fail('The free-route flight number range is full. Ask an administrator to extend it.');
    }
    private function callsign(int $airline,int $number):string
    {
        $used=Flight::withTrashed()->where('airline_id',$airline)->whereNotNull('callsign')->lockForUpdate()->pluck('callsign')->all();
        for($i=0;$i<676;$i++){$suffix=(string)(10+($number%90)).chr(65+intdiv($i,26)).chr(65+$i%26);if(!in_array($suffix,$used,true))return $suffix;}
        $this->fail('No unused ATC suffix is available. Ask the airline team to review the callsign range.');
    }
    private function fail(string $message):never{throw ValidationException::withMessages(['aircraft_id'=>$message]);}
}
