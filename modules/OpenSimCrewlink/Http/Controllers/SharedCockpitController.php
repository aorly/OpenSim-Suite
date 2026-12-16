<?php

namespace Modules\OpenSimCrewlink\Http\Controllers;

use App\Contracts\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\OpenSimCrewlink\Services\SharedCockpitService;

class SharedCockpitController extends Controller
{
    public function __construct()
    {
        \Illuminate\Support\Facades\View::addNamespace('sharedcockpit', [
            resource_path('views/modules/sharedcockpit'),
            base_path('modules/OpenSimCrewlink/Resources/views'),
        ]);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $filters = [
            'simulator' => $request->get('simulator', 'all'),
            'role'      => $request->get('role', 'all'),
            'status'    => $request->get('status', 'open'),
            'search'    => $request->get('search', ''),
        ];

        $listings = SharedCockpitService::getListings($filters);
        $stats = SharedCockpitService::getStats();
        $userListings = SharedCockpitService::getUserListings($user->id);
        if ($request->boolean('preview_data')) {
            $card = function ($listing) use ($user) {
                $host = (int) $listing->user_id === (int) $user->id;
                $crew = $host || (int) $listing->paired_user_id === (int) $user->id;
                return [
                    'id' => $listing->id,
                    'number' => $listing->flight_number,
                    'from' => $listing->dpt_airport_id,
                    'to' => $listing->arr_airport_id,
                    'aircraft' => $listing->aircraft_type,
                    'simulator' => $listing->simulator,
                    'tool' => $listing->connection_tool,
                    'departure' => \Carbon\Carbon::parse($listing->departure_time)->utc()->toIso8601String(),
                    'role' => $listing->required_role,
                    'status' => $listing->status,
                    'host' => $listing->user?->name_private,
                    'copilot' => $listing->paired_user?->name_private,
                    'notes' => $listing->notes,
                    'contact' => $crew ? $listing->discord_tag : null,
                    'join' => !$host && $listing->status === 'open' && !$listing->requests->contains('user_id', $user->id),
                    'cancel' => $host && $listing->status === 'open',
                    'requests' => $host ? $listing->requests->map(fn ($application) => [
                        'id' => $application->id,
                        'pilot' => $application->user?->name_private,
                        'contact' => $application->discord_tag,
                        'message' => $application->message,
                        'status' => $application->status,
                    ])->values() : [],
                ];
            };
            return response()->json([
                'csrf' => csrf_token(),
                'listings' => $listings->getCollection()->map($card)->values(),
                'last_page' => $listings->lastPage(),
                'hosted' => $userListings['hosted']->map($card)->values(),
                'joined' => $userListings['joined']->map($card)->values(),
                'applied' => $userListings['applied']->filter(fn ($application) => $application->listing)->map(fn ($application) => [
                    'id' => $application->id,
                    'number' => $application->listing->flight_number,
                    'status' => $application->status,
                ])->values(),
            ])->header('Cache-Control', 'private, no-store');
        }
        $bids=$user->bids()->with(['flight.airline','aircraft'])->whereHas('flight')->latest('id')->get();
        $selected=$bids->firstWhere('id',(int)old('bid_id',$request->integer('bid')))
            ?? $bids->firstWhere('flight_id',$request->query('flight_id')) ?? $bids->first();
        $viewName = 'sharedcockpit::index';

        return view($viewName, [
            'listings'     => $listings,
            'stats'        => $stats,
            'userListings' => $userListings,
            'filters'      => $filters,
            'bids'         => $bids,
            'user'         => $user,
            'selected'     => $selected,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $rules=['bid_id'=>'required|integer|min:1','aircraft_type'=>'nullable|string|max:100',
            'departure_time'=>['required','date_format:Y-m-d\TH:i',function($key,$value,$fail){
                if (\Carbon\Carbon::parse($value,'UTC')->isPast()) $fail('Choose a future departure in UTC.');
            }],
            'discord_tag'=>'required|string|max:100','notes'=>'nullable|string|max:2000'];
        foreach (['simulator'=>'simulators','connection_tool'=>'connection_tools','required_role'=>'roles'] as $name=>$key)
            $rules[$name]=['required','string',\Illuminate\Validation\Rule::in(array_keys(config('sharedcockpit.'.$key,[])))];
        $data=$request->validate($rules);
        SharedCockpitService::listBid($data,$user);
        if ($request->boolean('preview_data')) return $this->previewResult('Cockpit pairing posted.');
        return redirect()->route('sharedcockpit.index')->with('status','Your flight is listed for shared cockpit.');
    }

    public function requestJoin(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $request->validate([
            'discord_tag' => 'required|string|max:100',
        ]);

        try {
            SharedCockpitService::submitRequest($id, $request->all(), $user);
            if ($request->boolean('preview_data')) return $this->previewResult('Your request was sent to the host.');
            flash()->success('Your pairing request has been submitted to the host pilot!');
        } catch (\Exception $e) {
            if ($request->boolean('preview_data')) return $this->previewFailure($e);
            flash()->error($e->getMessage());
        }

        return redirect()->route('sharedcockpit.index');
    }

    public function accept(Request $request, $id, $requestId)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        try {
            SharedCockpitService::acceptRequest($id, $requestId, $user);
            if ($request->boolean('preview_data')) return $this->previewResult('Co-pilot confirmed.');
            flash()->success('Co-pilot confirmed! Your cockpit is now paired. Coordinate on Discord for pre-flight briefing.');
        } catch (\Exception $e) {
            if ($request->boolean('preview_data')) return $this->previewFailure($e);
            flash()->error($e->getMessage());
        }

        return redirect()->route('sharedcockpit.index');
    }

    public function cancel(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        try {
            SharedCockpitService::cancelListing($id, $user);
            if ($request->boolean('preview_data')) return $this->previewResult('Cockpit pairing cancelled.');
            flash()->info('Flight listing has been cancelled.');
        } catch (\Exception $e) {
            if ($request->boolean('preview_data')) return $this->previewFailure($e);
            flash()->error($e->getMessage());
        }

        return redirect()->route('sharedcockpit.index');
    }

    private function previewResult(string $message, int $status = 200)
    {
        return response()->json(['message' => $message], $status)->header('Cache-Control', 'private, no-store');
    }

    private function previewFailure(\Exception $error)
    {
        if (get_class($error) === \Exception::class) {
            return $this->previewResult($error->getMessage(), 422);
        }
        report($error);
        return $this->previewResult('The pairing could not be updated.', 500);
    }

    public function destroy(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $listing = \Modules\OpenSimCrewlink\Models\SharedCockpitListing::find($id);
        if (!$listing) {
            flash()->warning('Flight listing not found or already deleted.');
            return redirect()->route('sharedcockpit.index');
        }

        $isAdmin = $user->hasRole('admin') || $user->can('admin-access');
        if ((int)$listing->user_id !== (int)$user->id && !$isAdmin) {
            flash()->error('Unauthorized: Only the host or an administrator can delete this flight.');
            return redirect()->route('sharedcockpit.index');
        }

        try {
            SharedCockpitService::adminDeleteListing($id);
            flash()->success('Flight pairing #' . $id . ' (' . $listing->flight_number . ') has been permanently deleted.');
        } catch (\Exception $e) {
            flash()->error('Error deleting flight: ' . $e->getMessage());
        }

        return redirect()->route('sharedcockpit.index');
    }

    /**
     * Admin Management Dashboard
     */
    public function adminIndex(Request $request)
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('admin') && !$user->can('admin-access'))) {
            flash()->error('Unauthorized: Administrator access required.');
            return redirect()->route('sharedcockpit.index');
        }

        $filters = [
            'simulator' => $request->get('simulator', 'all'),
            'status'    => $request->get('status', 'all'),
            'search'    => $request->get('search', ''),
        ];

        $listings = SharedCockpitService::getAdminListings($filters);
        $stats = SharedCockpitService::getAdminStats();
        $recentRequests = SharedCockpitService::getAdminRecentRequests(25);
        $pilots = SharedCockpitService::getAllPilotsList();

        $airports = Airport::orderBy('id')->limit(200)->get();

        $viewName = 'sharedcockpit::admin.index';

        return view($viewName, [
            'listings'       => $listings,
            'stats'          => $stats,
            'recentRequests' => $recentRequests,
            'pilots'         => $pilots,
            'filters'        => $filters,
            'airports'       => $airports,
            'user'           => $user,
        ]);
    }

    /**
     * Admin: Update listing
     */
    public function adminUpdate(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('admin') && !$user->can('admin-access'))) {
            abort(403);
        }

        try {
            SharedCockpitService::adminUpdateListing($id, $request->all());
            flash()->success("Flight pairing #$id updated successfully.");
        } catch (\Exception $e) {
            flash()->error('Error updating flight: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Admin: Quick status transition
     */
    public function adminQuickStatus(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('admin') && !$user->can('admin-access'))) {
            abort(403);
        }

        $status = $request->input('status');
        try {
            SharedCockpitService::adminQuickStatus($id, $status);
            flash()->success("Flight status updated to: " . ucfirst($status));
        } catch (\Exception $e) {
            flash()->error('Error updating status: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Admin: Delete flight listing
     */
    public function adminDelete(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('admin') && !$user->can('admin-access'))) {
            abort(403);
        }

        try {
            SharedCockpitService::adminDeleteListing($id);
            flash()->success("Flight pairing #$id and associated requests have been deleted.");
        } catch (\Exception $e) {
            flash()->error('Error deleting flight: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Admin: Delete specific join request
     */
    public function adminDeleteRequest(Request $request, $requestId)
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('admin') && !$user->can('admin-access'))) {
            abort(403);
        }

        try {
            SharedCockpitService::adminDeleteRequest($requestId);
            flash()->success("Application #$requestId deleted.");
        } catch (\Exception $e) {
            flash()->error('Error removing application: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Admin: Purge inactive / old listings
     */
    public function adminPurge(Request $request)
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('admin') && !$user->can('admin-access'))) {
            abort(403);
        }

        $days = (int)$request->input('days', 7);
        $statuses = (array)$request->input('statuses', ['cancelled', 'completed']);

        try {
            $count = SharedCockpitService::adminPurgeOldListings($days, $statuses);
            flash()->info("Maintenance complete: $count expired / cancelled flight pairings purged.");
        } catch (\Exception $e) {
            flash()->error('Error during maintenance purge: ' . $e->getMessage());
        }

        return redirect()->back();
    }
}
