<?php
namespace Modules\OpenSimCore\Services;

use App\Models\{Aircraft,Airline,Airport,Bid,Flight,User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrivateFlight
{
    /** Call after locking aircraft and pilot inside the booking transaction. */
    public function reserve(User $user, Aircraft $aircraft, Airport $from, Airport $to, float $distance,
                            array $data, array $policy, string $code, ?array $remaining=null): array
    {
        if (!DB::transactionLevel()) throw new \LogicException('A booking transaction is required.');
        app(FlightAvailability::class)->assert($user,$aircraft,$from->id);
        if (!setting('bids.allow_multiple_bids',false) && Bid::where('user_id',$user->id)->lockForUpdate()->first()) {
            $this->fail('You already have a reservation. Check My bookings before reserving another flight.');
        }
        $airline=Airline::where('id',$aircraft->subfleet->airline_id)->lockForUpdate()->firstOrFail();
        $number=$this->number((int)$airline->id,$policy);$callsign=$this->callsign((int)$airline->id,$number);
        $fares=$aircraft->subfleet->fares->where('active',true);
        if($data['flight_type']==='C'&&$fares->where('type',0)->sum(fn($f)=>(int)($f->pivot->capacity??$f->capacity))<1)$this->fail('This subfleet has no configured passenger fare capacity. Ask the airline team to configure it or select a suitable operation.');
        $departure=now('UTC')->addMinutes(30);$flight=new Flight();$flight->id=bin2hex(random_bytes(8));$flight->airline_id=$airline->id;$flight->flight_number=$number;$flight->callsign=$callsign;$flight->route_code=$code;$flight->route_leg=1;
        $flight->dpt_airport_id=$from->id;$flight->arr_airport_id=$to->id;$flight->alt_airport_id=$data['alt_airport_id'];$flight->dpt_time=$departure->format('H:i');$flight->arr_time=$data['planning_minutes']?$departure->copy()->addMinutes($data['planning_minutes'])->format('H:i'):null;
        $flight->distance=new \App\Support\Units\Distance($distance,'nmi');$flight->flight_time=$data['planning_minutes']??0;$flight->flight_type=$data['flight_type'];$flight->route=$data['route'];$flight->notes=$data['notes'];$flight->level=0;$flight->active=true;$flight->visible=false;$flight->user_id=$user->id;$flight->days=0;$flight->has_bid=true;$flight->save();
        $flight->subfleets()->sync([$aircraft->subfleet_id]);
        // Charter seats and freight are distributed once across active fare classes.
        foreach ($fares as $fare) {
            $type = (int)$fare->type;
            $capacity = $fare->pivot->capacity ?? $fare->capacity;
            if ($remaining !== null) {
                $capacity = min(max(0,(int)$capacity),$remaining[$type] ?? 0);
                if (isset($remaining[$type])) $remaining[$type] -= $capacity;
            } elseif ($data['flight_type'] !== 'C' && !($data['flight_type']==='H' && $type===1)) {
                $capacity = 0;
            }
            $flight->fares()->attach($fare->id,[
                'price'=>$fare->pivot->price ?? $fare->price,'cost'=>$fare->pivot->cost ?? $fare->cost,
                'capacity'=>$capacity,
            ]);
        }
        if ($remaining && array_sum($remaining)>0) $this->fail('The aircraft needs active fares covering the requested manifest.');
        $bid=Bid::create(['user_id'=>$user->id,'flight_id'=>$flight->id,'aircraft_id'=>$aircraft->id]);
        return compact('flight','bid','aircraft');
    }
    private function number(int $airline,array $policy):int
    {
        $used=Flight::withTrashed()->where('airline_id',$airline)->whereBetween('flight_number',[$policy['min_number'],$policy['max_number']])->lockForUpdate()->pluck('flight_number')->all();
        for($n=(int)$policy['min_number'];$n<=(int)$policy['max_number'];$n++)if(!in_array($n,$used))return $n;
        $this->fail('The private flight number range is full. Ask an administrator to extend it.');
    }
    private function callsign(int $airline,int $number):string
    {
        $used=Flight::withTrashed()->where('airline_id',$airline)->whereNotNull('callsign')->lockForUpdate()->pluck('callsign')->all();
        for($i=0;$i<676;$i++){$suffix=(string)(10+($number%90)).chr(65+intdiv($i,26)).chr(65+$i%26);if(!in_array($suffix,$used,true))return $suffix;}
        $this->fail('No unused ATC suffix is available. Ask the airline team to review the callsign range.');
    }
    private function fail(string $message):never{throw ValidationException::withMessages(['aircraft_id'=>$message]);}
}
