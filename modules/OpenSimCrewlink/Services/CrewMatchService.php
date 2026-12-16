<?php

namespace Modules\OpenSimCrewlink\Services;

use App\Models\Bid;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Modules\OpenSimCrewlink\Models\SharedCockpitListing;

class CrewMatchService
{
    public function forPilot(User $user, int $limit = 3)
    {
        $station = $user->curr_airport_id ?: $user->home_airport_id;
        if (!check_module('OpenSimCrewlink') || !Schema::hasTable('shared_cockpit_listings')) return collect();
        $booked = Bid::with('flight')->where('user_id', $user->id)->latest()->limit(8)->get()
            ->pluck('flight')->filter()->map(fn ($flight) => $flight->dpt_airport_id.'|'.$flight->arr_airport_id)->unique()->all();
        if (!$station && !$booked) return collect();
        return SharedCockpitListing::with('user')->where('status', 'open')
            ->where('departure_time', '>', now('UTC'))->where('user_id', '!=', $user->id)
            ->where(function ($query) use ($station, $booked) {
                if ($station) $query->where('dpt_airport_id', $station);
                foreach ($booked as $route) {
                    [$departure, $arrival] = explode('|', $route, 2);
                    $query->orWhere(function ($pair) use ($departure, $arrival) {
                        $pair->where('dpt_airport_id', $departure)->where('arr_airport_id', $arrival);
                    });
                }
            })->orderBy('departure_time')->limit(40)->get()->map(function ($listing) use ($booked) {
                $route = $listing->dpt_airport_id.'|'.$listing->arr_airport_id;
                return ['listing' => $listing, 'reason' => in_array($route, $booked, true)
                    ? 'Matches a flight you reserved' : 'Departs your current station',
                    'score' => in_array($route, $booked, true) ? 2 : 1];
            })->sortByDesc('score')->take($limit)->values();
    }
}
