<?php

namespace Modules\OpenSimChallenges\Events\Http\Controllers\Admin;

use App\Contracts\Controller;
use App\Models\Airport;
use App\Models\Award;
use Carbon\Carbon;
use Flash;
use Illuminate\Http\Request;
use Modules\OpenSimChallenges\Events\Models\Event;
use Modules\OpenSimChallenges\Events\Models\EventLeg;
use Modules\OpenSimChallenges\Events\Models\EventLegProgress;
use Modules\OpenSimChallenges\Events\Models\EventRegistration;
use Modules\OpenSimChallenges\Events\Services\EventService;

class EventAdminController extends Controller
{
    /**
     * Display all events and challenges in the admin panel
     */
    public function index()
    {
        if (!view()->exists('vaevents::admin.index')) return redirect()->route('opensimchallenges.admin.index');
        $events = Event::with(['award', 'legs'])
            ->withCount(['legs', 'registrations'])
            ->orderBy('created_at', 'desc')
            ->get();

        $totalEvents = $events->count();
        $activeEvents = $events->filter(function ($e) {
            return $e->isActive();
        })->count();
        $totalRegistrations = EventRegistration::count();
        $totalCompleted = EventRegistration::where('status', 'completed')->count();

        return view('vaevents::admin.index', compact(
            'events',
            'totalEvents',
            'activeEvents',
            'totalRegistrations',
            'totalCompleted'
        ));
    }

    /**
     * Show form to create a new challenge
     */
    public function create()
    {
        if (!view()->exists('vaevents::admin.create')) return redirect()->route('opensimchallenges.admin.index');
        $awards = Award::all();
        return view('vaevents::admin.create', compact('awards'));
    }

    /**
     * Store new event challenge
     */
    public function store(Request $request)
    {
        $request->validate([
            'title'       => 'required|string|max:150',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'type'        => 'required|in:tour,group_flight,target_hours,target_flights',
            'award_id'    => 'nullable|integer',
            'status'      => 'required|in:active,draft,completed',
            'route_code'  => 'nullable|string|max:10',
        ]);

        try {
            $event = Event::create([
                'title'              => $request->input('title'),
                'description'        => $request->input('description'),
                'banner_url'         => $request->input('banner_url'),
                'badge_image_url'    => $request->input('badge_image_url'),
                'award_id'           => $request->filled('award_id') ? (int) $request->input('award_id') : null,
                'type'               => $request->input('type', 'tour'),
                'target_value'       => (int) $request->input('target_value', 0),
                'start_date'         => Carbon::parse($request->input('start_date')),
                'end_date'           => Carbon::parse($request->input('end_date')),
                'status'             => $request->input('status', 'active'),
                'is_public'          => $request->boolean('is_public', true),
                'route_code'         => strtoupper(trim($request->input('route_code', 'EVNT'))),
                'created_by_user_id' => auth()->id() ?? 1,
            ]);

            Flash::success("Challenge '{$event->title}' created successfully! You can now configure route legs.");
            return redirect()->route('vaevents.admin.edit', $event->id);
        } catch (\Throwable $e) {
            Flash::error('Failed to create challenge: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    /**
     * Edit challenge details, route legs, and view registrations
     */
    public function edit($id)
    {
        if (!view()->exists('vaevents::admin.edit')) return redirect()->route('opensimchallenges.admin.index', ['edit' => $id]);
        $event = Event::with(['award', 'legs', 'registrations.user'])->findOrFail($id);
        $awards = Award::all();

        return view('vaevents::admin.edit', compact('event', 'awards'));
    }

    /**
     * Update challenge details
     */
    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        $request->validate([
            'title'      => 'required|string|max:150',
            'start_date' => 'required|date',
            'end_date'   => 'required|date',
            'type'       => 'required|in:tour,group_flight,target_hours,target_flights',
            'status'     => 'required|in:active,draft,completed',
            'route_code' => 'nullable|string|max:10',
        ]);

        try {
            $event->update([
                'title'           => $request->input('title'),
                'description'     => $request->input('description'),
                'banner_url'      => $request->input('banner_url'),
                'badge_image_url' => $request->input('badge_image_url'),
                'award_id'        => $request->filled('award_id') ? (int) $request->input('award_id') : null,
                'type'            => $request->input('type', 'tour'),
                'target_value'    => (int) $request->input('target_value', 0),
                'start_date'      => Carbon::parse($request->input('start_date')),
                'end_date'        => Carbon::parse($request->input('end_date')),
                'status'          => $request->input('status', 'active'),
                'is_public'       => $request->boolean('is_public', true),
                'route_code'      => strtoupper(trim($request->input('route_code', 'EVNT'))),
            ]);

            Flash::success("Challenge '{$event->title}' updated successfully.");
            return redirect()->route('vaevents.admin.edit', $event->id);
        } catch (\Throwable $e) {
            Flash::error('Failed to update challenge: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    /**
     * Delete an event and its legs/progress
     */
    public function destroy($id)
    {
        try {
            $event = Event::findOrFail($id);
            $title = $event->title;

            // Delete legs and registrations
            EventLeg::where('event_id', $event->id)->delete();
            $regs = EventRegistration::where('event_id', $event->id)->get();
            foreach ($regs as $reg) {
                EventLegProgress::where('event_registration_id', $reg->id)->delete();
                $reg->delete();
            }
            $event->delete();

            Flash::success("Challenge '{$title}' and its legs have been removed.");
            return redirect()->route('vaevents.admin.index');
        } catch (\Throwable $e) {
            Flash::error('Error deleting challenge: ' . $e->getMessage());
            return redirect()->route('vaevents.admin.index');
        }
    }

    /**
     * Add a leg to an existing event
     */
    public function storeLeg(Request $request, $id)
    {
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

        Flash::success("Added Leg {$nextNum} ({$dpt} &rarr; {$arr}) to challenge!");
        return redirect()->route('vaevents.admin.edit', $event->id);
    }

    /**
     * Delete a leg from an event
     */
    public function destroyLeg($legId)
    {
        $leg = EventLeg::findOrFail($legId);
        $eventId = $leg->event_id;
        $legNum = $leg->leg_number;
        $leg->delete();

        // Re-sequence remaining legs
        $remaining = EventLeg::where('event_id', $eventId)->orderBy('leg_number')->get();
        foreach ($remaining as $idx => $l) {
            $l->update(['leg_number' => $idx + 1]);
        }

        Flash::success("Leg {$legNum} removed and remaining legs re-sequenced.");
        return redirect()->route('vaevents.admin.edit', $eventId);
    }

    /**
     * Manually grant completion award to a registered pilot
     */
    public function grantAward($regId)
    {
        $reg = EventRegistration::with('event')->findOrFail($regId);
        $event = $reg->event;

        $reg->status = 'completed';
        $reg->progress_percent = 100;
        $reg->completed_at = Carbon::now();
        $reg->award_granted = true;
        $reg->award_granted_at = Carbon::now();
        $reg->save();

        if ($event->award_id) {
            try {
                $user = $reg->user;
                if ($user) {
                    $awardSvc = app(\App\Services\AwardService::class);
                    $awardSvc->addAwardToUser($event->award_id, $user->id);
                }
            } catch (\Throwable $e) {}
        }

        Flash::success("Granted award and marked completed for pilot {$reg->user->name}!");
        return redirect()->route('vaevents.admin.edit', $event->id);
    }
}
