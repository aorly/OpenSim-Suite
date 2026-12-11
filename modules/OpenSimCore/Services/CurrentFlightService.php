<?php
namespace Modules\OpenSimCore\Services;

use App\Models\Pirep;
use App\Models\Enums\{PirepState,PirepStatus};

/** A historical state flag alone is not evidence of a flight happening now. */
class CurrentFlightService
{
    public const RECENT_HOURS = 24;

    public function query()
    {
        $since=now('UTC')->subHours(self::RECENT_HOURS);
        $until=now('UTC')->addMinutes(5);
        return Pirep::query()->whereIn('state',[PirepState::IN_PROGRESS,PirepState::PAUSED])
            // Raw SQL avoids CarbonCast turning a missing timestamp into "now".
            ->whereNull('block_on_time')
            ->where(fn($q)=>$q->whereNull('status')->orWhereNotIn('status',[PirepStatus::ON_BLOCK,PirepStatus::ARRIVED,PirepStatus::CANCELLED]))
            ->where(function($q)use($since,$until){
                // Explicit, unfinished pauses remain resumable; ended records never block travel.
                $q->where('state',PirepState::PAUSED)
                    ->orWhereBetween('updated_at',[$since,$until])
                    ->orWhereBetween('created_at',[$since,$until])
                    ->orWhereHas('acars',fn($a)=>$a->whereBetween('created_at',[$since,$until]))
                    ->orWhereHas('acars_logs',fn($a)=>$a->whereBetween('created_at',[$since,$until]));
            });
    }
}
