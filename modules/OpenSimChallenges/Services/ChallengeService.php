<?php
namespace Modules\OpenSimChallenges\Services;

use App\Models\{Pirep,User};
use App\Models\Enums\PirepState;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChallengeService
{
    public function join(int $id, int $pilot): void
    {
        DB::transaction(function () use ($id,$pilot) {
            $event=DB::table('event_challenges')->where('id',$id)->where('status','active')
                ->where('is_public',true)->where('end_date','>=',now('UTC'))->lockForUpdate()->first();
            if (!$event) throw ValidationException::withMessages(['event'=>'Registration has closed.']);
            DB::table('event_registrations')->insertOrIgnore([
                'event_id'=>$id,'user_id'=>$pilot,'registered_at'=>now('UTC'),'created_at'=>now(),'updated_at'=>now(),
            ]);
        });
    }

    public function accepted($event): void { $this->refresh($event->pirep->user_id); }
    public function rejected($event): void { $this->refresh($event->pirep->user_id); }

    public function refresh(int $pilot): void
    {
        $ids=DB::table('event_registrations')->where('user_id',$pilot)->pluck('id');
        foreach ($ids as $id) {
            DB::transaction(function () use ($id,$pilot) {
                $reg=DB::table('event_registrations')->where('id',$id)->lockForUpdate()->first();
                if (!$reg) return;
                $event=DB::table('event_challenges')->find($reg->event_id);
                if (!$event || !in_array($event->status,['active','completed'],true)) return;
                $reports=Pirep::where('user_id',$pilot)->where('state',PirepState::ACCEPTED)
                    ->whereBetween('submitted_at',[max($event->start_date,$reg->registered_at),$event->end_date])
                    ->orderBy('submitted_at')->orderBy('id')->get();
                $legs=DB::table('event_legs')->where('event_id',$event->id)->orderBy('leg_number')->get();
                $matched=0;
                $progress=DB::table('event_leg_progress')->where('event_registration_id',$id);
                foreach ($reports as $p) {
                    $leg=$legs->get($matched);
                    if (!$leg) break;
                    if ($leg->dpt_airport_id!==$p->dpt_airport_id || $leg->arr_airport_id!==$p->arr_airport_id) continue;
                    DB::table('event_leg_progress')->updateOrInsert(['event_registration_id'=>$id,'event_leg_id'=>$leg->id],[
                        'user_id'=>$pilot,'pirep_id'=>$p->id,'status'=>'completed','completed_at'=>$p->submitted_at,'updated_at'=>now(),
                    ]);
                    $matched++;
                }
                $progress->whereNotIn('event_leg_id',$legs->take($matched)->pluck('id'))->update([
                    'status'=>'pending','pirep_id'=>null,'completed_at'=>null,'updated_at'=>now(),
                ]);
                [$value,$goal]=match($event->type) {
                    'target_hours'=>[$reports->sum('flight_time'),60*$event->target_value],
                    'target_flights'=>[$reports->count(),$event->target_value],
                    default=>[$matched,$legs->count()],
                };
                $percent=$goal>0 ? min(100,(int)floor(100*$value/$goal)) : 0;
                $done=$percent===100;
                $changes=['progress_percent'=>$percent,'legs_completed_count'=>$matched,
                    'status'=>$done?'completed':($value?'in_progress':'registered'),
                    'completed_at'=>$done?($reg->completed_at??now()):null];
                if ($done && $event->award_id && !$reg->award_granted && \App\Models\Award::find($event->award_id)) {
                    User::whereKey($pilot)->lockForUpdate()->firstOrFail()->awards()->syncWithoutDetaching([$event->award_id]);
                    $changes+=['award_granted'=>true,'award_granted_at'=>now()];
                }
                if ($reg->progress_percent!=$percent || $reg->status!==$changes['status'] || isset($changes['award_granted'])) {
                    app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->resolve('points.recovery')?->markDirty($pilot);
                    DB::table('event_registrations')->where('id',$id)->update($changes+['updated_at'=>now()]);
                }
            });
        }
    }
}
