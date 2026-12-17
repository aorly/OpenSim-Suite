<?php

namespace Modules\OpenSimLogbook\Services;

use App\Models\Enums\PirepState;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class PilotCareer
{
    public function summary(User $pilot): array
    {
        $base = DB::table('pireps')->where('user_id', $pilot->id)
            ->where('state', PirepState::ACCEPTED)->whereNull('deleted_at');
        $end = CarbonImmutable::now('UTC')->startOfDay()->addDay();
        $periods = [];
        foreach ([30, 90, 365] as $days) {
            $start = $end->subDays($days);
            $window = (clone $base)->where('submitted_at', '>=', $start)->where('submitted_at', '<', $end);
            $prior = (clone $base)->where('submitted_at', '>=', $start->subDays($days))->where('submitted_at', '<', $start);
            $columns = "COUNT(*) AS flights, COALESCE(SUM(flight_time),0) AS minutes, COUNT(DISTINCT NULLIF(arr_airport_id,'')) AS destinations";
            $periods[$days] = [
                'current' => $window->selectRaw($columns)->first(),
                'previous' => $prior->selectRaw($columns)->first(),
            ];
        }

        $count = (clone $base)->count();
        $target = collect([1,10,25,50,100,250,500,1000,2500,5000])->last(fn ($n) => $n <= $count);
        $records = [];
        $ordered = (clone $base)->select('id','submitted_at','dpt_airport_id','arr_airport_id','flight_time')
            ->orderBy('submitted_at')->orderBy('id');
        if ($target) {
            $records[$target === 1 ? 'First flight' : "Flight #$target"] = (clone $ordered)->offset($target - 1)->first();
            $longest = (clone $ordered)->where('flight_time', '>', 0)->reorder('flight_time', 'desc')
                ->orderBy('submitted_at')->orderBy('id')->first();
            if ($longest && $longest->id !== reset($records)->id) {
                $records['Longest flight'] = $longest;
            }
        }

        $transfer = setting('pilots.count_transfer_hours', false) === true ? (int) $pilot->transfer_time : 0;
        $minutes = (int) $pilot->flight_time + $transfer;
        $manual = $pilot->rank && (!$pilot->rank->auto_promote || $pilot->rank->hours * 60 > $minutes);
        $next = $manual ? null : DB::table('ranks')->whereNull('deleted_at')->where('auto_promote', true)
            ->where('hours', '>', floor($minutes / 60))->orderBy('hours')->orderBy('id')->first(['name','hours']);
        return compact('periods', 'records', 'minutes', 'transfer', 'manual', 'next');
    }
}
