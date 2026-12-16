<?php

namespace Modules\OpenSimChallenges\Events\Http\Controllers;

use App\Contracts\Controller;
use App\Models\Airport;
use App\Models\Aircraft;
use App\Models\Award;
use App\Models\Bid;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use App\Models\User;
use Modules\OpenSimCore\Services\CurrentFlightService;
use App\Services\UserService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimChallenges\Events\Models\Event;
use Modules\OpenSimChallenges\Events\Models\EventLeg;
use Modules\OpenSimChallenges\Events\Models\EventLegProgress;
use Modules\OpenSimChallenges\Events\Models\EventRegistration;
use Modules\OpenSimChallenges\Events\Services\EventService;

class EventController extends Controller
{
    protected function isAdmin(): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        if (method_exists($user, 'hasRole')) {
            try {
                if ($user->hasRole('admin')) return true;
            } catch (\Throwable $e) {}
        }

        if (isset($user->roles)) {
            foreach ($user->roles as $role) {
                if (strtolower($role->name) === 'admin') return true;
            }
        }

        return false;
    }

    /**
     * Display listing of events and challenges
     */
    public function index(Request $request)
    {
        if (!view()->exists('vaevents::index')) return redirect()->route('opensimchallenges.index');
        $user = auth()->user();
        $tab = $request->query('tab', 'active');

        $query = Event::with(['award', 'legs'])->where('is_public', true);

        if ($tab === 'my' && $user) {
            $eventIds = EventRegistration::where('user_id', $user->id)->pluck('event_id')->toArray();
            $query->whereIn('id', $eventIds);
        } elseif ($tab === 'upcoming') {
            $query->upcoming();
        } elseif ($tab === 'past') {
            $query->past();
        } else {
            // Default active
            $tab = 'active';
            $query->active();
        }

        $events = $query->orderBy('start_date', 'desc')->paginate(9)->withQueryString();

        // Get user's active registrations mapped by event_id
        $userRegistrations = collect();
        if ($user) {
            $userRegistrations = EventRegistration::where('user_id', $user->id)
                ->get()
                ->keyBy('event_id');
        }

        $activeCount = Event::active()->count();
        $upcomingCount = Event::upcoming()->count();
        $pastCount = Event::past()->count();
        $myCount = $user ? EventRegistration::where('user_id', $user->id)->count() : 0;
        $isAdmin = $this->isAdmin();

        return view('vaevents::index', compact(
            'events', 'userRegistrations', 'tab', 'activeCount',
            'upcomingCount', 'pastCount', 'myCount', 'isAdmin'
        ));
    }

    /**
     * Show detailed briefing and leg board for an event
     */
    public function show(Request $request, $id_or_slug)
    {
        $user = auth()->user();
        $preview = $request->boolean('preview_data') && $request->expectsJson();

        $event = Event::with(['award', 'legs.dptAirport', 'legs.arrAirport'])
            ->when(!$preview, fn ($query) => $query->with('registrations.user'))
            ->where(function ($q) use ($id_or_slug) {
                if (is_numeric($id_or_slug)) {
                    $q->where('id', (int) $id_or_slug)->orWhere('slug', $id_or_slug);
                } else {
                    $q->where('slug', $id_or_slug);
                }
            })
            ->firstOrFail();

        $registration = null;
        $legProgress = collect();
        $nextLeg = null;

        if ($user) {
            $registration = EventRegistration::where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->with(['legProgress.leg'])
                ->first();

            if ($registration) {
                $legProgress = $registration->legProgress->keyBy('event_leg_id');

                // Determine the next leg for the pilot to fly
                foreach ($event->legs as $leg) {
                    $p = $legProgress->get($leg->id);
                    if (!$p || $p->status !== 'completed') {
                        $nextLeg = $leg;
                        break;
                    }
                }
            }
        }

        abort_unless($event->is_public || $registration || $this->isAdmin(), 404);
        if (!$preview && !view()->exists('vaevents::show')) {
            return redirect()->route('opensimchallenges.index', ['event' => $event->id]);
        }
        if ($preview) {

            return response()->json([
                'title' => $event->title,
                'description' => $event->description,
                'type' => $event->type,
                'status' => $event->isActive() ? 'Active' : ($event->isUpcoming() ? 'Upcoming' : 'Concluded'),
                'starts' => $event->start_date?->format('d M Y'),
                'ends' => $event->end_date?->format('d M Y'),
                'joined' => (bool) $registration,
                'completed' => $registration ? $legProgress->where('status', 'completed')->count() : null,
                'award' => $event->award?->title ?? $event->award?->name,
                'csrf' => csrf_token(),
                'register' => !$registration && $event->isActive() ? route('vaevents.register', $event->id) : null,
                'sync' => $registration ? route('vaevents.sync', $event->id) : null,
                'legs' => $event->legs->map(function (EventLeg $leg) use ($event, $legProgress, $nextLeg) {
                    $progress = $legProgress->get($leg->id);

                    return [
                        'id' => $leg->id,
                        'number' => $leg->leg_number,
                        'title' => $leg->title,
                        'departure' => $leg->dpt_airport_id,
                        'arrival' => $leg->arr_airport_id,
                        'route' => $leg->route,
                        'distance' => $leg->distance ? (float) $leg->distance : null,
                        'duration' => $leg->flight_time > 0 ? sprintf('%dh %02dm', intdiv((int)$leg->flight_time, 60), $leg->flight_time % 60) : null,
                        'completed' => $progress?->status === 'completed',
                        'report' => $progress?->status === 'completed' ? $progress->pirep_id : null,
                        'next' => $nextLeg?->id === $leg->id,
                        'dispatch' => $nextLeg?->id === $leg->id && $event->isActive()
                            ? route('vaevents.flyLeg', $leg->id) : null,
                    ];
                })->values(),
            ])->header('Cache-Control', 'private, no-store');
        }

        // Leaderboard: top participants by completed legs
        $participants = EventRegistration::where('event_id', $event->id)
            ->with('user')
            ->orderBy('status', 'desc') // completed first
            ->orderBy('legs_completed_count', 'desc')
            ->orderBy('updated_at', 'asc')
            ->take(15)
            ->get();

        $isAdmin = $this->isAdmin();

        return view('vaevents::show', compact(
            'event', 'registration', 'legProgress', 'nextLeg',
            'participants', 'isAdmin'
        ));
    }

    /**
     * Pilot registers for an event
     */
    public function register(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user) return redirect()->route('login');

        $event = Event::findOrFail($id);

        if ($request->expectsJson()) {
            abort_unless($event->is_public || $this->isAdmin(), 404);
            abort_unless($event->isActive(), 422, 'Registration is closed.');
            DB::transaction(function () use ($event, $user) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                EventService::registerUser($event, $user);
            });

            return response()->json(['message' => 'You joined the event.']);
        }

        if ($event->isPast()) {
            return back()->with('error', 'This event challenge has concluded and registration is closed.');
        }

        EventService::registerUser($event, $user);

        return redirect()->route('vaevents.show', $event->id)
            ->with('success', "🎉 Successfully registered for {$event->title}! Your legs checklist is ready.");
    }

    /**
     * 1-Click Fly Leg: create flight & bid and forward to SimBrief
     */
    public function flyLeg(Request $request, $legId)
    {
        $user = auth()->user();
        if (!$user) return redirect()->route('login');

        $leg = EventLeg::with('event')->findOrFail($legId);

        try {
            $dispatch = $this->dispatchLeg($user, $leg, $request->input('aircraft_id'));
            $url = route('frontend.simbrief.generate', $dispatch);
            return $request->expectsJson() ? response()->json(['dispatch'=>$url]) : redirect()->to($url);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            if ($request->expectsJson() || $e->getStatusCode() !== 422) throw $e;
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Pilot manually triggers a sync of their PIREPs
     */
    public function sync(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user) return redirect()->route('login');

        $event = Event::findOrFail($id);
        $registration = EventRegistration::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        if (!$registration) {
            abort_if($request->expectsJson(), 422, 'Join this event before checking your PIREPs.');
            return back()->with('error', 'You must register for this event first.');
        }

        EventService::syncUserProgress($registration);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Filed flights checked.']);
        }

        return redirect()->route('vaevents.show', $event->id)
            ->with('success', '🔄 Checked your filed flights! Progress updated.');
    }

    private function dispatchLeg(User $user, EventLeg $leg, $aircraftId): array
    {
        $event = $leg->event;
        abort_unless($event->isActive(), 422, 'This event is not active.');

        return DB::transaction(function () use ($user, $leg, $event, $aircraftId) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $registration = EventRegistration::where('user_id', $user->id)->where('event_id', $event->id)->first();
            abort_unless($registration, 422, 'Join this event before dispatching a leg.');
            $next = $event->legs()->whereNotIn('id', $registration->legProgress()
                ->where('status', 'completed')->select('event_leg_id'))->first();
            abort_unless($next?->id === $leg->id, 422, 'Dispatch the next incomplete leg.');

            $existing = Bid::where('user_id', $user->id)->whereHas('flight', fn ($flight) => $flight
                ->where('user_id', $user->id)
                ->where('route_code', config('vaevents.route_code', 'EVNT'))
                ->where('notes', "Event Challenge: {$event->title} (Leg {$leg->leg_number})")
                ->where('dpt_airport_id', $leg->dpt_airport_id)
                ->where('arr_airport_id', $leg->arr_airport_id))->latest()->first();
            if ($existing) {
                return ['flight_id' => $existing->flight_id, 'aircraft_id' => $existing->aircraft_id];
            }
            abort_if(app(CurrentFlightService::class)->query()->where('user_id', $user->id)->exists(), 422, 'Finish your active flight before dispatching another leg.');
            if (setting('pilots.only_flights_from_current')) {
                abort_unless(($user->curr_airport_id ?: $user->home_airport_id) === $leg->dpt_airport_id,
                    422, 'Travel to '.$leg->dpt_airport_id.' before dispatching this leg.');
            }

            $aircraft = Aircraft::where('status', AircraftStatus::ACTIVE)->where('state', AircraftState::PARKED)
                ->where('airport_id', $leg->dpt_airport_id)
                ->whereIn('subfleet_id', app(UserService::class)->getAllowableSubfleets($user)->pluck('id'))
                ->whereNotIn('id', Bid::whereNotNull('aircraft_id')->select('aircraft_id'))
                ->when($aircraftId, fn ($query) => $query->whereKey((int) $aircraftId))
                ->orderBy('registration')->lockForUpdate()->first();
            abort_unless($aircraft, 422, 'No eligible parked aircraft is available at '.$leg->dpt_airport_id.'.');
            app(\Modules\OpenSimOperations\Services\DispatchAvailabilityService::class)->assertAvailable($aircraft);
            $result = EventService::dispatchLegFlight($user, $leg, ['aircraft_id' => $aircraft->id]);

            return ['flight_id' => $result['flight']->id, 'aircraft_id' => $aircraft->id];
        });

    }

    /**
     * ADMIN: Show event creation form
     */
    public function adminCreate()
    {
        if (!view()->exists('vaevents::admin.create')) return redirect()->route('opensimchallenges.admin.index');
        if (!$this->isAdmin()) abort(403, 'Unauthorized.');

        $awards = Award::all();
        return view('vaevents::admin.create', compact('awards'));
    }

    /**
     * ADMIN: Store new event
     */
    public function adminStore(Request $request)
    {
        if (!$this->isAdmin()) abort(403, 'Unauthorized.');

        $request->validate([
            'title'       => 'required|string|max:150',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after:start_date',
            'type'        => 'required|in:tour,group_flight,target_hours,target_flights',
            'award_id'    => 'nullable|integer',
        ]);

        try {
            $event = Event::create([
                'title'              => $request->input('title'),
                'description'        => $request->input('description'),
                'banner_url'         => $request->input('banner_url'),
                'badge_image_url'    => $request->input('badge_image_url'),
                'award_id'           => $request->filled('award_id') ? (int) $request->input('award_id') : null,
                'type'               => $request->input('type', 'tour'),
                'start_date'         => Carbon::parse($request->input('start_date')),
                'end_date'           => Carbon::parse($request->input('end_date')),
                'status'             => $request->input('status', 'active'),
                'is_public'          => $request->boolean('is_public', true),
                'route_code'         => $request->input('route_code', 'EVNT'),
                'created_by_user_id' => auth()->id() ?? 1,
            ]);

            return redirect()->route('vaevents.admin.edit', $event->id)
                ->with('success', 'Event challenge created! Now add the legs for this challenge.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Failed to create event: ' . $e->getMessage());
        }
    }

    /**
     * ADMIN: Edit event and manage legs
     */
    public function adminEdit($id)
    {
        if (!view()->exists('vaevents::admin.edit')) return redirect()->route('opensimchallenges.admin.index', ['edit' => $id]);
        if (!$this->isAdmin()) abort(403, 'Unauthorized.');

        $event = Event::with(['award', 'legs'])->findOrFail($id);
        $awards = Award::all();

        return view('vaevents::admin.edit', compact('event', 'awards'));
    }

    /**
     * ADMIN: Update event details
     */
    public function adminUpdate(Request $request, $id)
    {
        if (!$this->isAdmin()) abort(403, 'Unauthorized.');

        $event = Event::findOrFail($id);

        $request->validate([
            'title'      => 'required|string|max:150',
            'start_date' => 'required|date',
            'end_date'   => 'required|date',
        ]);

        try {
            $event->update([
                'title'           => $request->input('title'),
                'description'     => $request->input('description'),
                'banner_url'      => $request->input('banner_url'),
                'badge_image_url' => $request->input('badge_image_url'),
                'award_id'        => $request->filled('award_id') ? (int) $request->input('award_id') : null,
                'type'            => $request->input('type', 'tour'),
                'start_date'      => Carbon::parse($request->input('start_date')),
                'end_date'        => Carbon::parse($request->input('end_date')),
                'status'          => $request->input('status', 'active'),
                'is_public'       => $request->boolean('is_public', true),
                'route_code'      => $request->input('route_code', 'EVNT'),
            ]);

            return redirect()->route('vaevents.admin.edit', $event->id)
                ->with('success', 'Event updated successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Update error: ' . $e->getMessage());
        }
    }

    /**
     * ADMIN: Delete event
     */
    public function adminDelete($id)
    {
        if (!$this->isAdmin()) abort(403, 'Unauthorized.');

        $event = Event::findOrFail($id);
        EventLeg::where('event_id', $event->id)->delete();
        EventRegistration::where('event_id', $event->id)->delete();
        $event->delete();

        return redirect()->route('vaevents.index')->with('success', 'Event removed.');
    }

    /**
     * ADMIN: Add leg to an event
     */
    public function adminStoreLeg(Request $request, $id)
    {
        if (!$this->isAdmin()) abort(403, 'Unauthorized.');

        $event = Event::findOrFail($id);

        $request->validate([
            'dpt_airport_id' => 'required|string|min:3|max:4',
            'arr_airport_id' => 'required|string|min:3|max:4',
        ]);

        $dpt = strtoupper(trim($request->input('dpt_airport_id')));
        $arr = strtoupper(trim($request->input('arr_airport_id')));

        if (class_exists(\Modules\OpenSimDispatch\Services\DispatchAirports::class)) {
            \Modules\OpenSimChallenges\Events\Services\LegAirports::ensureAirport($dpt);
            \Modules\OpenSimChallenges\Events\Services\LegAirports::ensureAirport($arr);
        }

        $nextNum = ($event->legs()->max('leg_number') ?? 0) + 1;

        $distance = (int) $request->input('distance');
        $flightTime = (int) $request->input('flight_time');

        if (!$distance && class_exists(\Modules\OpenSimDispatch\Services\DispatchAirports::class)) {
            $dptApt = Airport::find($dpt);
            $arrApt = Airport::find($arr);
            if ($dptApt && $arrApt && $dptApt->lat && $arrApt->lat) {
                $distance = (int) \Modules\OpenSimChallenges\Events\Services\LegAirports::calculateDistance($dptApt->lat, $dptApt->lon, $arrApt->lat, $arrApt->lon);
                $flightTime = \Modules\OpenSimChallenges\Events\Services\LegAirports::calculateFlightTimeMinutes($distance);
            }
        }

        EventLeg::create([
            'event_id'       => $event->id,
            'leg_number'     => $nextNum,
            'title'          => $request->input('title') ?: "Leg {$nextNum}: {$dpt} to {$arr}",
            'dpt_airport_id' => $dpt,
            'arr_airport_id' => $arr,
            'route'          => $request->input('route'),
            'distance'       => $distance ?: 250,
            'flight_time'    => $flightTime ?: 60,
            'notes'          => $request->input('notes'),
        ]);

        return redirect()->route('vaevents.admin.edit', $event->id)
            ->with('success', "Added Leg {$nextNum} ({$dpt} &rarr; {$arr}) to event!");
    }

    /**
     * ADMIN: Delete a leg
     */
    public function adminDeleteLeg($legId)
    {
        if (!$this->isAdmin()) abort(403, 'Unauthorized.');

        $leg = EventLeg::findOrFail($legId);
        $eventId = $leg->event_id;
        $leg->delete();

        // Re-sequence legs
        $remaining = EventLeg::where('event_id', $eventId)->orderBy('leg_number')->get();
        foreach ($remaining as $idx => $l) {
            $l->update(['leg_number' => $idx + 1]);
        }

        return redirect()->route('vaevents.admin.edit', $eventId)->with('success', 'Leg removed.');
    }

    /**
     * ADMIN: Manual force award grant
     */
    public function adminGrantAward($regId)
    {
        if (!$this->isAdmin()) abort(403, 'Unauthorized.');

        $reg = EventRegistration::with(['event', 'user'])->findOrFail($regId);
        $reg->update(['status' => 'completed', 'progress_percent' => 100, 'completed_at' => Carbon::now()]);
        EventService::grantAwardIfEligible($reg);

        return back()->with('success', "Award granted to pilot {$reg->user->name}!");
    }
}
