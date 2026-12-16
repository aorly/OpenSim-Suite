<?php

namespace Modules\OpenSimCore\Services;

use App\Models\{Aircraft, Bid, Flight, User};
use App\Services\BidService;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;

class BookingFinder
{
    public function options(User $pilot, array $input): array
    {
        $mode = (string) ($input['mode'] ?? 'schedule');
        if (!in_array($mode, ['schedule', 'free', 'missions', 'journeys'], true)) {
            throw ValidationException::withMessages(['mode' => 'Choose a supported booking mode.']);
        }
        $station = strtoupper(trim((string) ($pilot->curr_airport_id ?: $pilot->home_airport_id ?: '')));
        $departure = strtoupper(trim((string) ($input['departure'] ?? ''))) ?: $station;
        $minutes = max(0, min(1440, (int) ($input['minutes'] ?? 90)));
        $allowance = max(0, min(1440, (int) ($input['allowance'] ?? 30)));
        $search = trim((string) ($input['q'] ?? ''));
        $page = max(1, (int) ($input['page'] ?? 1));
        $selected = strtoupper(trim((string) ($input['aircraft'] ?? '')));
        $includeUnavailable = filter_var($input['include_unavailable'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $availability = app(FlightAvailability::class);
        $context = $availability->context($pilot);
        $tails = Aircraft::with('subfleet.airline')->whereIn('subfleet_id', $context['allowed'])
            ->orderBy('registration')->get();
        $aircraft = $tails->map(function (Aircraft $tail) use ($pilot, $departure, $availability, $context) {
            return ['id' => (int) $tail->id, 'registration' => (string) $tail->registration,
                'type' => (string) ($tail->icao ?: $tail->subfleet?->name ?: ''),
                'station' => (string) ($tail->airport_id ?? ''),
                'reason' => $availability->reason($pilot, $tail, $departure, $context)];
        })->values()->all();
        if ($selected !== '') {
            $tails = $tails->filter(fn ($tail) => (string)$tail->id === $selected
                || str_contains(strtoupper($tail->registration.' '.$tail->icao), $selected));
        }
        $jump = $this->moduleEnabled('OpenSimDeadhead') ? app(\Modules\OpenSimDeadhead\Services\JumpseatSchema::class) : null;
        $transfer = $this->moduleEnabled('OpenSimReposition') ? app(\Modules\OpenSimReposition\Services\TransferSchema::class) : null;
        $capabilities = [
            'schedule' => true,
            'free' => $this->freeEnabled(),
            'missions' => $this->moduleEnabled('OpenSimCharter') && Schema::hasTable('charter_requests'),
            'journeys' => $this->moduleEnabled('OpenSimChallenges') && Schema::hasTable('event_challenges') && Schema::hasTable('event_legs') && Schema::hasTable('event_registrations'),
            'jumpseat' => $jump?->ready() && !empty($jump->policy()['enabled']),
            'transfer' => $transfer?->ready() && !empty($transfer->settings()['enabled']),
        ];
        $items = match ($mode) {
            'schedule' => $this->schedules($pilot, $departure, $minutes, $allowance, $search, $tails, $availability, $context, $includeUnavailable),
            'free' => $capabilities['free'] ? $this->free($departure, $selected === '' ? $aircraft : array_values(array_filter($aircraft, fn ($tail) => $tails->contains('id',$tail['id'])))) : [],
            'missions' => $capabilities['missions'] ? $this->missions($pilot, $departure, $minutes, $allowance, $search, $tails, $availability, $context, $includeUnavailable) : [],
            'journeys' => $capabilities['journeys'] ? $this->journeys($pilot, $departure, $minutes, $allowance, $search, $tails, $availability, $context, $includeUnavailable) : [],
        };
        $perPage = 30;
        $offset = ($page - 1) * $perPage;
        return ['station' => $station, 'capabilities' => $capabilities, 'aircraft' => $aircraft,
            'items' => array_slice($items, $offset, $perPage), 'has_more' => count($items) > $offset + $perPage];
    }

    public function reserveScheduled(User $pilot, string $flightId, int $aircraftId): Bid
    {
        return DB::transaction(function () use ($pilot, $flightId, $aircraftId) {
            $pilot = User::whereKey($pilot->id)->lockForUpdate()->firstOrFail();
            $flight = Flight::with(['subfleets', 'airline'])->whereKey($flightId)->lockForUpdate()->firstOrFail();
            $tail = Aircraft::with('subfleet.airline')->whereKey($aircraftId)->lockForUpdate()->firstOrFail();
            if ($flight->user_id) $this->fail('flight_id', 'This private flight cannot be booked from the schedule.');
            if ($reason = app(OperatingCalendar::class)->reasonForPilot($flight, $pilot)) $this->fail('flight_id', $reason);
            if (!$flight->airline?->active) $this->fail('flight_id', 'The operating airline is inactive.');
            if (!$flight->subfleets->contains('id', $tail->subfleet_id)) $this->fail('aircraft_id', 'This aircraft is not assigned to the schedule.');
            app(FlightAvailability::class)->assert($pilot, $tail, $flight->dpt_airport_id);
            if (!setting('bids.allow_multiple_bids', false) && Bid::where('user_id', $pilot->id)->lockForUpdate()->exists()) {
                $this->fail('flight_id', 'You already have a reservation.');
            }
            if (setting('bids.disable_flight_on_bid') && Bid::where('flight_id', $flight->id)->lockForUpdate()->where('user_id', '!=', $pilot->id)->exists()) {
                $this->fail('flight_id', 'This flight is already reserved.');
            }
            return app(BidService::class)->addBid($flight, $pilot, $tail);
        });
    }

    public function nextLeg(int $pilotId, int $journeyId): array
    {
        if (!$this->moduleEnabled('OpenSimChallenges') || !Schema::hasTable('event_challenges') || !Schema::hasTable('event_registrations') || !Schema::hasTable('event_legs')) {
            $this->fail('id', 'Journeys are unavailable.');
        }
        $registration = DB::table('event_registrations')->where('event_id', $journeyId)->where('user_id', $pilotId)->first();
        $event = DB::table('event_challenges')->where('id', $journeyId)->where('is_public', true)
            ->where('status', 'active')->where('start_date', '<=', now('UTC'))->where('end_date', '>=', now('UTC'))->first();
        if (!$registration || !$event || !in_array($event->type, ['tour', 'group_flight'], true)) $this->fail('id', 'Join an active journey first.');
        $leg = DB::table('event_legs')->where('event_id', $journeyId)
            ->orderBy('leg_number')->orderBy('id')->skip((int) $registration->legs_completed_count)->first();
        if (!$leg) $this->fail('id', 'This journey has no remaining leg.');
        return ['departure' => $leg->dpt_airport_id, 'arrival' => $leg->arr_airport_id];
    }

    private function schedules(User $pilot, string $station, int $minutes, int $allowance, string $search, $tails, FlightAvailability $availability, array $context, bool $include): array
    {
        $query = Flight::with(['airline', 'subfleets'])->whereNull('user_id')->where('visible',true)->where('active',true);
        if ($minutes) $query->where('flight_time','>',0)->where('flight_time','<=',$minutes-$allowance);
        if ($station !== '') $query->where('dpt_airport_id', $station);
        if ($search !== '') {
            $like='%'.$search.'%';
            $query->where(fn ($q) => $q->where('flight_number','like',$like)->orWhere('arr_airport_id','like',$like)
                ->orWhere('callsign','like',$like)->orWhere('route','like',$like)
                ->orWhereHas('arr_airport',fn($a)=>$a->where(fn($b)=>$b->where('iata','like',$like)
                    ->orWhere('location','like',$like)->orWhere('name','like',$like))));
        }
        $rows = [];
        foreach ($query->orderBy('flight_number')->orderBy('id')->lazy(100) as $flight) {
            $duration = $flight->flight_time ? (int) $flight->flight_time : null;
            $eligible = $tails->filter(fn ($tail) => $flight->subfleets->contains('id', $tail->subfleet_id));
            $ids = $eligible->filter(fn ($tail) => $availability->reason($pilot, $tail, $flight->dpt_airport_id, $context) === null)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $reason = app(OperatingCalendar::class)->reasonForPilot($flight, $pilot)
                ?? (!$flight->airline?->active ? 'The operating airline is inactive.' : null)
                ?? (!$eligible->count() ? 'No permitted aircraft type serves this flight.' : (!$ids ? 'No available aircraft serves this flight.' : null));
            if ($reason && !$include) continue;
            $rows[] = $this->item((string) $flight->id, (string) $flight->ident, $flight->dpt_airport_id, $flight->arr_airport_id, $duration, $reason, $ids, (string) ($flight->notes ?? ''));
        }
        return $rows;
    }

    private function free(string $station, array $aircraft): array
    {
        $ids = array_column(array_filter($aircraft, fn ($tail) => $tail['reason'] === null), 'id');
        return [$this->item('free', 'Free Route', $station, '', null, $ids ? null : 'No aircraft is available at this station.', $ids, 'Choose an arrival airport and plan your route.')];
    }

    private function freeEnabled(): bool
    {
        if (!$this->moduleEnabled('OpenSimDispatch') || !Schema::hasTable('jetsgo_dispatch_settings') || !Schema::hasTable('jetsgo_dispatches')) return false;
        return !empty(app(\Modules\OpenSimDispatch\Services\DispatchSchema::class)->policy()['enabled']);
    }

    private function moduleEnabled(string $name): bool
    {
        return app()->bound('modules') && (bool) app('modules')->find($name)?->isEnabled();
    }

    private function missions(User $pilot, string $station, int $minutes, int $allowance, string $search, $tails, FlightAvailability $availability, array $context, bool $include): array
    {
        $query = DB::table('charter_requests')->where('status', 'open')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now('UTC')));
        if ($station !== '') $query->where('dpt_airport_id', $station);
        if ($search !== '') $query->where(fn ($q) => $q->where('title', 'like', '%'.$search.'%')->orWhere('arr_airport_id', 'like', '%'.$search.'%'));
        $rows = [];
        $range = app(\Modules\OpenSimCharter\Services\CharterRangeService::class);
        foreach ($query->orderBy('id')->lazy(100) as $mission) {
            $eligible = $tails->where('id', (int) $mission->aircraft_id);
            $tail = $eligible->first();
            $duration = $tail ? $range->analysis($tail,$mission->dpt_airport_id,$mission->arr_airport_id)['minutes'] : null;
            if ($minutes && $duration && $duration + $allowance > $minutes) continue;
            $ids = $eligible->filter(fn ($tail) => $availability->reason($pilot, $tail, $mission->dpt_airport_id, $context) === null)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $reason = $ids ? null : 'The mission aircraft is unavailable.';
            if ($reason && !$include) continue;
            $detail = $mission->pax_count.' passengers · '.$mission->cargo_kg.' kg cargo';
            if ($mission->expires_at) $detail .= ' · Ends '.$mission->expires_at.' UTC';
            $rows[] = $this->item((string) $mission->id, $mission->title, $mission->dpt_airport_id, $mission->arr_airport_id, $duration, $reason, $ids, trim($detail."\n".$mission->description));
        }
        return $rows;
    }

    private function journeys(User $pilot, string $station, int $minutes, int $allowance, string $search, $tails, FlightAvailability $availability, array $context, bool $include): array
    {
        $query = DB::table('event_challenges')->where('is_public', true)->where('status', 'active')->whereIn('type', ['tour', 'group_flight'])
            ->where('start_date', '<=', now('UTC'))->where('end_date', '>=', now('UTC'));
        if ($search !== '') $query->where('title', 'like', '%'.$search.'%');
        $rows = [];
        foreach ($query->orderBy('id')->limit(200)->get() as $event) {
            $registration = DB::table('event_registrations')->where('event_id', $event->id)->where('user_id', $pilot->id)->first();
            $legs = DB::table('event_legs')->where('event_id', $event->id)->orderBy('leg_number')->orderBy('id')->get();
            $next = $legs->get((int) ($registration->legs_completed_count ?? 0));
            if (!$next || ($station !== '' && $next->dpt_airport_id !== $station)) continue;
            $duration = $next->flight_time ? (int) $next->flight_time : null;
            if ($minutes && $duration && $duration + $allowance > $minutes) continue;
            $ids = $tails->filter(fn ($tail) => $availability->reason($pilot, $tail, $next->dpt_airport_id, $context) === null)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $reason = $registration && !$ids ? 'No aircraft is available for this leg.' : null;
            if ($reason && !$include && $registration) continue;
            $item = $this->item((string) $event->id, $event->title, $next->dpt_airport_id, $next->arr_airport_id, $duration, $reason, $ids, (string) ($event->description ?? ''));
            $item['joined'] = $registration !== null;
            $item['legs'] = $legs->map(fn ($leg, $index) => ['departure' => $leg->dpt_airport_id, 'arrival' => $leg->arr_airport_id, 'completed' => $index < (int) ($registration->legs_completed_count ?? 0)])->all();
            $rows[] = $item;
        }
        return $rows;
    }

    private function item(string $id, string $title, string $departure, string $arrival, ?int $minutes, ?string $reason, array $aircraftIds, string $detail): array
    {
        return ['id' => $id, 'title' => $title, 'departure' => $departure, 'arrival' => $arrival,
            'minutes' => $minutes, 'reason' => $reason, 'aircraft_ids' => $aircraftIds, 'detail' => $detail];
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
