<?php
namespace Modules\OpenSimStandplan\Services;

use App\Models\Airport;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimCore\Services\PilotBookings;
use Modules\OpenSimStandplan\Models\{AirportGate, FlightGateAssignment as Assignment};

final class GateService
{
    private function category(string $type): string
    {
        return match (strtoupper(trim($type))) {
            'DH8D','AT76','AT72','AT45','Q400','B350','C208' => 'turboprop',
            'A330','A332','A333','A339','A340','A350','A359','A35K','A388','B777','B77W',
            'B772','B773','B787','B788','B789','B78X','B747','B744','B748','B767','B763' => 'widebody',
            'A318','A319','A320','A321','A20N','A21N','A19N','BCS1','BCS3','B737','B738',
            'B739','B736','B38M','B39M','E190','E195' => 'narrowbody',
            default => 'all',
        };
    }

    private function current()
    {
        return Assignment::whereIn('status',['assigned','boarding','departed'])
            ->where(fn($q) => $q->whereNull('opensim_bid_id')->orWhereExists(function ($query) {
                $query->selectRaw('1')->from('bids')
                    ->whereColumn('bids.id','flight_gate_assignments.opensim_bid_id')
                    ->whereColumn('bids.user_id','flight_gate_assignments.user_id')
                    ->whereColumn('bids.flight_id','flight_gate_assignments.flight_id');
            }))
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at','>',now()));
    }

    public function forPilot(int $pilot)
    {
        return $this->current()->where('user_id',$pilot)->get()->keyBy('flight_id');
    }

    public function assign(int $pilot, int $id, bool $release = false): ?Assignment
    {
        return DB::transaction(function () use ($pilot,$id,$release) {
            $bid = app(PilotBookings::class)->lock($pilot,$id);
            $flight = $bid->flight;
            $ends = ['dpt'=>$flight->dpt_airport_id, 'arr'=>$flight->arr_airport_id];
            // Serialize assignments across both airports in the same order, including reverse routes.
            Airport::whereIn('id',$ends)->orderBy('id')->lockForUpdate()->get();
            $existing = $this->current()->where('flight_id',$flight->id)->where('user_id',$pilot)->lockForUpdate()->first();
            if ($release) {
                if ($existing?->status === 'assigned') $existing->update(['status'=>'released']);
                return null;
            }
            if ($existing) return $existing;
            $type = $bid->aircraft?->icao;
            $category = $this->category($type ?? '');
            $gates = AirportGate::whereIn('airport_id',$ends)->where('is_active',true)
                ->orderBy('id')->lockForUpdate()->get();
            $busy = $this->current()->where(fn($q) => $q->whereIn('dpt_gate_id',$gates->modelKeys())
                ->orWhereIn('arr_gate_id',$gates->modelKeys()))->lockForUpdate()->get();
            $used = array_merge($busy->pluck('dpt_gate_id')->all(),$busy->pluck('arr_gate_id')->all());
            $data = [];
            foreach ($ends as $side=>$airport) {
                $gate = $gates->first(function ($g) use ($airport,$used,$category) {
                    $sizes = array_map('trim',explode(',',strtolower($g->allowed_sizes)));
                    return $g->airport_id === $airport && !in_array($g->id,$used)
                        && array_intersect(['all',$category],$sizes);
                });
                if (!$gate) {
                    throw ValidationException::withMessages(['gate'=>"No free compatible gate at $airport. Ask operations to configure stands."]);
                }
                $data[$side.'_airport_id'] = $airport;
                $data[$side.'_gate_id'] = $gate->id;
                $data[$side.'_gate_text'] = $gate->gate_number;
            }
            return Assignment::create($data + [
                'opensim_bid_id'=>$id, 'user_id'=>$pilot, 'flight_id'=>$flight->id, 'flight_number'=>$flight->flight_number,
                'aircraft_type'=>$type, 'status'=>'assigned', 'assigned_at'=>now(), 'expires_at'=>now()->addDay(),
            ]);
        },3);
    }
}
