<?php
namespace Modules\OpenSimCharter\Services;

use App\Models\{Aircraft,Airport,Bid,Flight,Pirep,User};
use App\Models\Enums\PirepState;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimCore\Services\PrivateFlight;
use Modules\OpenSimCharter\Models\CharterRequest;

class CharterBooking
{
    private function fail(string $reason): never
    {
        throw ValidationException::withMessages(['mission'=>$reason]);
    }

    public function accept(User $actor, int $id): Bid
    {
        return DB::transaction(function () use ($actor,$id) {
            $mission = CharterRequest::lockForUpdate()->findOrFail($id);
            if ($mission->status==='accepted' && (int)$mission->accepted_by_user_id===(int)$actor->id) {
                return Bid::where('user_id',$actor->id)->where('flight_id',$mission->flight_id)->firstOrFail();
            }
            if ($mission->status!=='open' || $mission->expires_at?->isPast()) $this->fail('This charter is no longer open.');
            $aircraft = Aircraft::lockForUpdate()->findOrFail($mission->aircraft_id);
            $pilot = User::lockForUpdate()->findOrFail($actor->id);
            if (Bid::where('aircraft_id',$aircraft->id)->lockForUpdate()->first()) $this->fail('The aircraft has been reserved.');
            $mission->setRelation('aircraft',$aircraft);
            if ($issues=$mission->data_quality_issues) $this->fail(implode(' ',$issues));
            $from = Airport::findOrFail($mission->dpt_airport_id);
            $to = Airport::findOrFail($mission->arr_airport_id);
            $plan = app(CharterRangeService::class)->analysis($aircraft,$from->id,$to->id);
            $cargo = (new \App\Support\Units\Mass($mission->cargo_kg,'kg'))->internal();
            $result = app(PrivateFlight::class)->reserve($pilot,$aircraft,$from,$to,$plan['distance_nm'],[
                'route'=>null,'notes'=>$mission->title,'alt_airport_id'=>null,
                'planning_minutes'=>$plan['minutes'],'flight_type'=>$mission->pax_count ? 'C' : 'H',
            ],[
                'min_number'=>config('opensimcharter.min_flight_number',8000),
                'max_number'=>config('opensimcharter.max_flight_number',8999),
            ],'CHTR',[(int)$mission->pax_count,(int)round($cargo)]);
            if ($mission->expires_at?->isPast()) $this->fail('The charter expired while waiting for availability.');
            $mission->update(['status'=>'accepted','flight_id'=>$result['flight']->id,
                'accepted_by_user_id'=>$pilot->id,'accepted_at'=>now('UTC')]);
            app(CharterPolicyService::class)->audit($pilot->id,'mission.accepted',(string)$id,null,$mission->getAttributes());
            return $result['bid'];
        },3);
    }

    public function cancel(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor,$id) {
            $mission = CharterRequest::where('accepted_by_user_id',$actor->id)->where('status','accepted')
                ->lockForUpdate()->findOrFail($id);
            $flight = Flight::where('user_id',$actor->id)->where('visible',false)->where('route_code','CHTR')
                ->lockForUpdate()->findOrFail($mission->flight_id);
            if (Pirep::where('flight_id',$flight->id)->where('state','!=',PirepState::CANCELLED)->lockForUpdate()->first()) {
                $this->fail('An active or filed report prevents cancellation.');
            }
            $before = $mission->getAttributes();
            Bid::where('user_id',$actor->id)->where('flight_id',$flight->id)->delete();
            $flight->active=false;
            $flight->has_bid=false;
            $flight->saveOrFail();
            $tail = Aircraft::lockForUpdate()->find($mission->aircraft_id);
            $reopen = $tail && !$mission->expires_at?->isPast()
                && CharterValidationService::openAssignment($tail->id) === null
                && !CharterValidationService::issues($mission->dpt_airport_id, $mission->arr_airport_id,
                    (int) $mission->pax_count, (float) $mission->cargo_kg, $tail);
            $mission->update(['status'=>$reopen ? 'open' : 'cancelled',
                'accepted_by_user_id'=>null,'flight_id'=>null,'accepted_at'=>null]);
            app(CharterPolicyService::class)->audit($actor->id,'mission.released',(string)$id,$before,null);
        },3);
    }

    public function reconcile($event): void
    {
        $report=$event->pirep;
        if (!$report->flight_id) return;
        DB::transaction(function () use ($report) {
            $mission=CharterRequest::where('flight_id',$report->flight_id)->where('accepted_by_user_id',$report->user_id)
                ->whereIn('status',['accepted','flying','completed'])->lockForUpdate()->first();
            if (!$mission) return;
            $accepted=Pirep::where('flight_id',$mission->flight_id)->where('user_id',$report->user_id)
                ->where('aircraft_id',$mission->aircraft_id)->where('state',PirepState::ACCEPTED)
                ->where('dpt_airport_id',$mission->dpt_airport_id)->where('arr_airport_id',$mission->arr_airport_id)
                ->orderBy('submitted_at')->first();
            if (!$accepted && !$mission->pirep_id) return;
            $mission->update(['status'=>$accepted?'completed':'accepted','pirep_id'=>$accepted?->id,
                'completed_at'=>$accepted?->submitted_at]);
        },3);
    }
}
