<?php

namespace Modules\OpenSimChallenges\Events\Services;

use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Award;
use App\Models\Bid;
use App\Models\Enums\AircraftStatus;
use App\Models\Enums\FlightType;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\OpenSimChallenges\Events\Models\Event;
use Modules\OpenSimChallenges\Events\Models\EventLeg;
use Modules\OpenSimChallenges\Events\Models\EventLegProgress;
use Modules\OpenSimChallenges\Events\Models\EventRegistration;

class EventService
{
    /**
     * Register a user for an event
     */
    public static function registerUser(Event $event, User $user): EventRegistration
    {
        $existing = EventRegistration::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $reg = EventRegistration::create([
            'event_id'             => $event->id,
            'user_id'              => $user->id,
            'status'               => 'registered',
            'progress_percent'     => 0,
            'legs_completed_count' => 0,
            'award_granted'        => false,
            'registered_at'        => Carbon::now(),
        ]);

        // Create pending progress rows for each leg
        foreach ($event->legs as $leg) {
            EventLegProgress::create([
                'event_registration_id' => $reg->id,
                'event_leg_id'          => $leg->id,
                'user_id'               => $user->id,
                'status'                => 'pending',
            ]);
        }

        // Try syncing with any already filed PIREPs in the event window
        try {
            self::syncUserProgress($reg);
        } catch (\Throwable $e) {
            Log::warning('VAEvents initial sync error: ' . $e->getMessage());
        }

        return $reg->fresh(['legProgress.leg', 'event.legs']);
    }

    /**
     * Scan accepted PIREPs of a user during event window and credit matching legs
     */
    public static function syncUserProgress(EventRegistration $reg): void
    {
        $event = $reg->event;
        $user = $reg->user;
        if (!$event || !$user) return;

        // Fetch user's accepted PIREPs filed during event active window
        $pireps = Pirep::where('user_id', $user->id)
            ->where('state', 2) // 2 = ACCEPTED in phpVMS
            ->where('submitted_at', '>=', $event->start_date)
            ->where('submitted_at', '<=', $event->end_date)
            ->orderBy('submitted_at', 'asc')
            ->get();

        $legs = $event->legs()->orderBy('leg_number', 'asc')->get();
        if ($legs->isEmpty()) {
            return;
        }

        $usedPirepIds = [];
        $completedLegsCount = 0;

        foreach ($legs as $leg) {
            $progress = EventLegProgress::where('event_registration_id', $reg->id)
                ->where('event_leg_id', $leg->id)
                ->first();

            if (!$progress) {
                $progress = EventLegProgress::create([
                    'event_registration_id' => $reg->id,
                    'event_leg_id'          => $leg->id,
                    'user_id'               => $user->id,
                    'status'                => 'pending',
                ]);
            }

            if ($progress->status === 'completed') {
                $completedLegsCount++;
                if ($progress->pirep_id) {
                    $usedPirepIds[] = $progress->pirep_id;
                }
                continue;
            }

            // Find matching accepted PIREP
            $match = $pireps->first(function ($p) use ($leg, $usedPirepIds) {
                return !in_array($p->id, $usedPirepIds) &&
                       strtoupper($p->dpt_airport_id) === strtoupper($leg->dpt_airport_id) &&
                       strtoupper($p->arr_airport_id) === strtoupper($leg->arr_airport_id);
            });

            if ($match) {
                $progress->update([
                    'status'       => 'completed',
                    'pirep_id'     => $match->id,
                    'completed_at' => $match->submitted_at ?? Carbon::now(),
                ]);
                $usedPirepIds[] = $match->id;
                $completedLegsCount++;
            }
        }

        $totalLegs = $legs->count();
        $pct = $totalLegs > 0 ? (int) round(($completedLegsCount / $totalLegs) * 100) : 0;
        $isCompleted = ($completedLegsCount >= $totalLegs && $totalLegs > 0);

        $reg->update([
            'legs_completed_count' => $completedLegsCount,
            'progress_percent'     => min(100, $pct),
            'status'               => $isCompleted ? 'completed' : ($completedLegsCount > 0 ? 'in_progress' : 'registered'),
            'completed_at'         => $isCompleted ? ($reg->completed_at ?: Carbon::now()) : null,
        ]);

        if ($isCompleted) {
            self::grantAwardIfEligible($reg);
        }
    }

    /**
     * Check if a newly submitted/accepted PIREP matches an active event leg
     */
    public static function checkAndCreditPirep(Pirep $pirep): void
    {
        if (!$pirep->user_id) return;

        $user = User::find($pirep->user_id);
        if (!$user) return;

        $activeRegs = EventRegistration::where('user_id', $user->id)
            ->whereIn('status', ['registered', 'in_progress'])
            ->with(['event.legs'])
            ->get();

        foreach ($activeRegs as $reg) {
            $event = $reg->event;
            if (!$event || !$event->isOpen()) continue;

            self::syncUserProgress($reg);
        }
    }

    /**
     * Grant associated phpVMS award badge upon event challenge completion
     */
    public static function grantAwardIfEligible(EventRegistration $reg): bool
    {
        if ($reg->award_granted || !$reg->isCompleted()) {
            return false;
        }

        $event = $reg->event;
        $user = $reg->user;
        if (!$event || !$user) {
            return false;
        }

        // Grant core phpVMS award if linked
        if ($event->award_id) {
            try {
                $alreadyHas = DB::table('user_awards')
                    ->where('user_id', $user->id)
                    ->where('award_id', $event->award_id)
                    ->exists();

                if (!$alreadyHas) {
                    DB::table('user_awards')->insert([
                        'user_id'    => $user->id,
                        'award_id'   => $event->award_id,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
                    Log::info("VAEvents: Granted award ID [{$event->award_id}] to user ID [{$user->id}] for completing event [{$event->title}].");
                }
            } catch (\Throwable $e) {
                Log::warning('VAEvents grant award error: ' . $e->getMessage());
            }
        }

        $reg->update([
            'award_granted'    => true,
            'award_granted_at' => Carbon::now(),
        ]);

        return true;
    }

    /**
     * 1-Click Fly Leg: create flight, bid, and redirect to SimBrief
     */
    public static function dispatchLegFlight(User $user, EventLeg $leg, array $options = []): array
    {
        $dptIcao = strtoupper($leg->dpt_airport_id);
        $arrIcao = strtoupper($leg->arr_airport_id);

        // Ensure airports exist
        if (class_exists(\Modules\OpenSimDispatch\Services\DispatchAirports::class)) {
            \Modules\OpenSimChallenges\Events\Services\LegAirports::ensureAirport($dptIcao);
            \Modules\OpenSimChallenges\Events\Services\LegAirports::ensureAirport($arrIcao);
        }

        $dpt = Airport::find($dptIcao);
        $arr = Airport::find($arrIcao);

        if (!$dpt || !$arr) {
            throw new \InvalidArgumentException("Airports {$dptIcao} or {$arrIcao} could not be resolved.");
        }

        // Pick aircraft: requested or from active fleet
        $aircraftId = $options['aircraft_id'] ?? null;
        $aircraft = null;
        if ($aircraftId) {
            $aircraft = Aircraft::with(['subfleet', 'airline'])->find($aircraftId);
        }

        if (!$aircraft) {
            $aircraft = Aircraft::where('status', AircraftStatus::ACTIVE)->with(['subfleet', 'airline'])->first();
        }

        if (!$aircraft) {
            $aircraft = Aircraft::first();
        }

        // Flight Distance & Time
        $distance = $leg->distance ?: 280;
        $flightTime = $leg->flight_time ?: 65;
        if (class_exists(\Modules\OpenSimDispatch\Services\DispatchAirports::class) && $dpt->lat && $arr->lat) {
            $distance = \Modules\OpenSimChallenges\Events\Services\LegAirports::calculateDistance($dpt->lat, $dpt->lon, $arr->lat, $arr->lon);
            $flightTime = \Modules\OpenSimChallenges\Events\Services\LegAirports::calculateFlightTimeMinutes($distance);
        }

        $airlineId = optional($aircraft)->airline_id ?? ($user->airline_id ?? optional(Airline::first())->id);
        $airline = Airline::find($airlineId) ?: Airline::first();

        $flightNumber = 8500 + (int) $leg->leg_number;
        $callsign = ($airline->icao ?: 'JGO') . $flightNumber;

        $now = Carbon::now('UTC');
        $dptTime = $now->copy()->addMinutes(30)->format('H:i');
        $arrTime = $now->copy()->addMinutes(30 + $flightTime)->format('H:i');

        // Create Flight
        $flight = new Flight();
        $flight->airline_id = $airline->id;
        $flight->flight_number = $flightNumber;
        $flight->callsign = $callsign;
        $flight->route_code = config('vaevents.route_code', 'EVNT');
        $flight->route_leg = $leg->leg_number;
        $flight->dpt_airport_id = $dpt->id;
        $flight->arr_airport_id = $arr->id;
        $flight->dpt_time = $dptTime;
        $flight->arr_time = $arrTime;
        $flight->distance = $distance;
        $flight->flight_time = $flightTime;
        $flight->flight_type = FlightType::CHARTER_PAX_ONLY;
        $flight->route = $leg->route;
        $flight->notes = "Event Challenge: {$leg->event->title} (Leg {$leg->leg_number})";
        $flight->active = true;
        $flight->visible = false;
        $flight->user_id = $user->id;
        $flight->has_bid = true;
        $flight->save();

        if ($aircraft && $aircraft->subfleet_id) {
            $flight->subfleets()->sync([$aircraft->subfleet_id]);
        }

        // Create Bid
        Bid::where('user_id', $user->id)->where('flight_id', $flight->id)->delete();
        $bid = Bid::create([
            'user_id'     => $user->id,
            'flight_id'   => $flight->id,
            'aircraft_id' => optional($aircraft)->id,
        ]);

        return [
            'flight'   => $flight,
            'bid'      => $bid,
            'aircraft' => $aircraft,
        ];
    }

    /** Legacy widgets still call this on empty boards. Only admins create events. */
    public static function seedDemoEventsIfEmpty(): void {}
}
