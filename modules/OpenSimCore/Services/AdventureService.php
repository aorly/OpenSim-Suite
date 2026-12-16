<?php

namespace Modules\OpenSimCore\Services;

use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use App\Models\Enums\PirepState;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use App\Services\UserService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class AdventureService
{
    public static function availability($fleet): array
    {
        if (check_module('OpenSimOperations')) {
            return app(\Modules\OpenSimOperations\Services\DispatchAvailabilityService::class)->map($fleet);
        }
        return $fleet->mapWithKeys(fn ($a) => [$a->id => ['available' =>
            $a->status === AircraftStatus::ACTIVE && $a->state == AircraftState::PARKED]])->all();
    }

    public function allowedSubfleets(User $user): array
    {
        if (setting('pireps.restrict_aircraft_to_rank', true) && !$user->rank) {
            return [];
        }
        $subfleets = app(UserService::class)->getAllowableSubfleets($user);
        if (setting('pilots.restrict_to_company')) { $subfleets = $subfleets->where('airline_id', $user->airline_id); }
        return $subfleets->pluck('id')->all();
    }

    public function flights(User $user, bool $fromCurrentStation = true)
    {
        $query = app(OperatingCalendar::class)->apply(Flight::with(['airline', 'dpt_airport', 'arr_airport', 'subfleets']))
            ->whereHas('dpt_airport')->whereHas('arr_airport')
            ->whereHas('airline', function ($q) { $q->where('active', true); })
            ->where(function ($q) use ($user) { $q->whereNull('user_id')->orWhere('user_id', $user->id); });
        if (setting('pilots.restrict_to_company')) { $query->where('airline_id', $user->airline_id); }
        if ($fromCurrentStation && setting('pilots.only_flights_from_current')) {
            $query->where('dpt_airport_id', $user->curr_airport_id ?: $user->home_airport_id);
        }
        if (setting('pireps.restrict_aircraft_to_rank', true) || setting('pireps.restrict_aircraft_to_typerating', false)) {
            $allowed = $this->allowedSubfleets($user);
            $query->where(function ($q) use ($allowed) {
                $q->whereHas('subfleets', function ($sf) use ($allowed) { $sf->whereIn('subfleets.id', $allowed); })
                    ->orWhereDoesntHave('subfleets');
            });
        }
        return $query;
    }

    public function visitedCountries(User $user): array
    {
        $reports = Pirep::where('user_id', $user->id)->where('state', PirepState::ACCEPTED);
        $ids = (clone $reports)->pluck('dpt_airport_id')->merge((clone $reports)->pluck('arr_airport_id'))->filter()->unique();
        return Airport::whereIn('id', $ids)->whereNotNull('country')->pluck('country')->map(function ($code) { return strtoupper($code); })->unique()->values()->all();
    }

    public function recommend(User $user, $query = null): ?array
    {
        $query = $query ? clone $query : $this->flights($user);
        if (!$query->getQuery()->wheres || !collect($query->getQuery()->wheres)->contains(function ($where) { return ($where['column'] ?? '') === 'dpt_airport_id'; })) {
            $station = $user->curr_airport_id ?: $user->home_airport_id;
            if ($station) { $query->where('dpt_airport_id', $station); }
        }
        $visited = $this->visitedCountries($user);
        $reports = Pirep::where('user_id', $user->id)->where('state', PirepState::ACCEPTED);
        $averageMinutes = (float) (clone $reports)->where('flight_time', '>', 0)->avg('flight_time');
        $visitedAirports = (clone $reports)->pluck('arr_airport_id')->all();
        $favouriteAircraft = (clone $reports)->whereNotNull('aircraft_id')->selectRaw('aircraft_id, COUNT(*) as flown')->groupBy('aircraft_id')->orderByDesc('flown')->first();
        $favouriteType = $favouriteAircraft ? optional(Aircraft::find($favouriteAircraft->aircraft_id))->icao : null;
        $favouriteSubfleets = $favouriteType ? array_intersect(Aircraft::where('icao', $favouriteType)->pluck('subfleet_id')->unique()->all(), $this->allowedSubfleets($user)) : [];
        $best = null;
        $candidates = $query->inRandomOrder()->take(180)->get()->unique(function ($flight) { return $flight->dpt_airport_id.'-'.$flight->arr_airport_id; });
        foreach ($candidates as $flight) {
            $reasons = []; $score = 0;
            $country = strtoupper(optional($flight->arr_airport)->country ?? '');
            if ($country && !in_array($country, $visited)) { $score += 45; $reasons[] = 'A country not yet recorded in your accepted-flight history'; }
            if (!in_array($flight->arr_airport_id, $visitedAirports)) { $score += 20; $reasons[] = 'A new arrival airport for your logbook'; }
            if ($averageMinutes > 0 && $flight->flight_time > 0 && abs($averageMinutes - $flight->flight_time) <= max(20, $averageMinutes * .25)) {
                $score += 25; $reasons[] = 'Close to your usual accepted flight duration';
            }
            if ($favouriteSubfleets && $flight->subfleets->whereIn('id', $favouriteSubfleets)->count()) {
                $score += 20; $reasons[] = 'Includes '.$favouriteType.', a type you have flown frequently';
            }
            if (!$reasons) { $reasons[] = 'A scheduled route within your current pilot restrictions'; }
            if (!$best || $score > $best['score']) { $best = ['flight' => $flight, 'reasons' => $reasons, 'score' => $score]; }
        }
        return $best;
    }

    public function rankedPicks(User $user, $query, int $limit = 6)
    {
        $station = $user->curr_airport_id ?: $user->home_airport_id;
        $visited = Pirep::where('user_id', $user->id)->where('state', PirepState::ACCEPTED)
            ->whereNotNull('arr_airport_id')->distinct()->pluck('arr_airport_id')->all();
        $nextTourRoutes = [];
        if ($this->moduleReady('VAEvents', \Modules\OpenSimChallenges\Events\Models\EventRegistration::class, 'event_registrations', 'vaevents.show')) {
            $registrations = \Modules\OpenSimChallenges\Events\Models\EventRegistration::with(['event.legs', 'legProgress'])
                ->where('user_id', $user->id)->whereIn('status', ['registered', 'in_progress'])->take(10)->get();
            foreach ($registrations as $registration) {
                if (!$registration->event || !$registration->event->is_public) continue;
                $done = $registration->legProgress->where('status', 'completed')->pluck('event_leg_id')->all();
                $next = $registration->event->legs->sortBy('leg_number')->first(fn ($leg) => !in_array($leg->id, $done));
                if ($next) $nextTourRoutes[$next->dpt_airport_id.'|'.$next->arr_airport_id] = $registration->event->title;
            }
        }
        $aircraft = Aircraft::whereIn('subfleet_id', $this->allowedSubfleets($user))
            ->where('airport_id', $station)->where('status', AircraftStatus::ACTIVE)
            ->where('state', AircraftState::PARKED)
            ->whereNotIn('id', Bid::whereNotNull('aircraft_id')->select('aircraft_id'))
            ->limit(150)->get();
        $availability = self::availability($aircraft);
        $readySubfleets = $aircraft->filter(fn ($item) => !empty($availability[$item->id]['available']))
            ->pluck('subfleet_id')->unique()->all();
        $candidates = (clone $query)->where('flight_time', '>', 0)->inRandomOrder()->limit(180)->get();
        return $candidates->map(function ($flight) use ($station, $visited, $nextTourRoutes, $readySubfleets) {
            $reasons = []; $score = 0;
            if ($station && $flight->dpt_airport_id === $station) { $score += 15; $reasons[] = 'Departs your current station'; }
            $assigned = $flight->subfleets->pluck('id')->all();
            if ($readySubfleets && (!$assigned || array_intersect($assigned, $readySubfleets))) {
                $score += 40; $reasons[] = 'Eligible aircraft is parked at departure';
            }
            $routeKey = $flight->dpt_airport_id.'|'.$flight->arr_airport_id;
            if (isset($nextTourRoutes[$routeKey])) { $score += 60; $reasons[] = 'Next leg of '.$nextTourRoutes[$routeKey]; }
            if (!in_array($flight->arr_airport_id, $visited, true)) { $score += 20; $reasons[] = 'New destination for your logbook'; }
            if (!$reasons) $reasons[] = 'Available in the current timetable';
            return ['flight' => $flight, 'reasons' => $reasons, 'score' => $score];
        })->sortByDesc('score')->unique(fn ($pick) => $pick['flight']->arr_airport_id)->take($limit)->values();
    }

    public function moduleReady(string $name, string $class, string $table, string $route): bool
    {
        $providers = [
            'CharterBoard' => 'OpenSimCharter',
            'VAEvents' => 'OpenSimChallenges',
            'SharedCockpit' => 'OpenSimCrewlink',
            'JetsGoDispatch' => 'OpenSimDispatch',
        ];
        if (isset($providers[$name])) {
            $owner = $providers[$name];
            $namespace = $owner === 'OpenSimChallenges' ? $owner.'\\Events' : $owner;
            $class = str_replace("Modules\\{$name}\\", "Modules\\{$namespace}\\", $class);
            $route = str_replace(['charterboard.', 'jetsgodispatch.'], ['opensimcharter.', 'opensimdispatch.'], $route);
            $name = $owner;
        }
        if ($route === 'vaevents.show' && !Route::has($route)) $route = 'opensimchallenges.index';
        return check_module($name) && class_exists($class) && Schema::hasTable($table) && Route::has($route);
    }

    public function timeline(User $user)
    {
        return cache()->remember('jetsgo-timeline-v1-'.$user->id, 60, function () use ($user) {
            $reports = Pirep::with(['dpt_airport', 'arr_airport', 'aircraft'])->where('user_id', $user->id)
                ->where('state', PirepState::ACCEPTED)->orderByRaw('COALESCE(submitted_at, created_at) ASC')->orderBy('id')->get();
            $entries = collect();
            $countries = [];
            $types = [];
            $minutes = 0;
            $hourTargets = [10, 25, 50, 100, 250, 500, 1000, 2500, 5000];
            $flightTargets = [1, 10, 25, 50, 100, 250, 500, 1000, 2500, 5000];
            foreach ($reports as $index => $report) {
                $date = $report->submitted_at ?? $report->created_at;
                $url = route('frontend.pireps.show', [$report->id]);
                $route = $report->dpt_airport_id.' → '.$report->arr_airport_id;
                foreach ([$report->dpt_airport, $report->arr_airport] as $airport) {
                    $country = $airport ? strtoupper($airport->country ?? '') : '';
                    if ($country && !isset($countries[$country])) {
                        $countries[$country] = true;
                        $name = class_exists(\Modules\OpenSimAtlas\Services\PassportService::class)
                            ? \Modules\OpenSimAtlas\Services\PassportService::getCountryName($country) : $country;
                        $entries->push(['kind' => 'country', 'date' => $date, 'title' => 'First recorded visit · '.$name, 'text' => $route.' · '.$report->ident, 'url' => $url, 'country' => $country]);
                    }
                }
                $type = optional($report->aircraft)->icao;
                if ($type && !isset($types[$type])) {
                    $types[$type] = true;
                    $entries->push(['kind' => 'aircraft', 'date' => $date, 'title' => 'First flight in the '.$type, 'text' => $route.' · '.optional($report->aircraft)->registration, 'url' => $url]);
                }
                $number = $index + 1;
                if (in_array($number, $flightTargets, true)) {
                    $entries->push(['kind' => 'milestone', 'date' => $date, 'title' => $number === 1 ? 'Your first accepted flight' : number_format($number).' accepted flights', 'text' => $route.' · '.$report->ident, 'url' => $url]);
                }
                $before = $minutes;
                $minutes += (float) $report->flight_time;
                foreach ($hourTargets as $hours) {
                    if ($before < $hours * 60 && $minutes >= $hours * 60) {
                        $entries->push(['kind' => 'milestone', 'date' => $date, 'title' => number_format($hours).' hours of accepted flying', 'text' => 'Reached on '.$report->ident.' · '.$route, 'url' => $url]);
                    }
                }
            }
            $longest = $reports->sortByDesc('flight_time')->first();
            if ($longest) {
                $entries->push(['kind' => 'milestone', 'date' => $longest->submitted_at ?? $longest->created_at, 'title' => 'Your longest accepted flight so far', 'text' => $longest->ident.' · '.floor($longest->flight_time / 60).'h '.((int) $longest->flight_time % 60).'m · '.$longest->dpt_airport_id.' → '.$longest->arr_airport_id, 'url' => route('frontend.pireps.show', [$longest->id])]);
            }
            foreach ($user->awards()->get() as $award) {
                if ($award->pivot && $award->pivot->created_at) {
                    $entries->push(['kind' => 'award', 'date' => \Carbon\Carbon::parse($award->pivot->created_at), 'title' => $award->name, 'text' => strip_tags($award->description ?? ''), 'url' => route('frontend.profile.index')]);
                }
            }
            if ($this->moduleReady('VAEvents', \Modules\OpenSimChallenges\Events\Models\EventRegistration::class, 'event_registrations', 'vaevents.show')) {
                foreach (\Modules\OpenSimChallenges\Events\Models\EventRegistration::with('event')->where('user_id', $user->id)->where('status', 'completed')->whereNotNull('completed_at')->get() as $registration) {
                    if ($registration->event) {
                        $entries->push(['kind' => 'challenge', 'date' => $registration->completed_at, 'title' => 'Completed · '.$registration->event->title, 'text' => 'Challenge completion recorded by Events & Challenges', 'url' => Route::has('vaevents.show') ? route('vaevents.show', [$registration->event->slug ?: $registration->event->id]) : route('opensimchallenges.index')]);
                    }
                }
            }
            return ['entries' => $entries->sortByDesc(function ($entry) { return $entry['date']->timestamp; })->values(), 'flights' => $reports->count(), 'minutes' => $minutes, 'countries' => count($countries), 'types' => count($types)];
        });
    }
}
