<?php

namespace Modules\OpenSimCrewlink\Http\Controllers\Admin;

use App\Contracts\Controller;
use App\Models\Airport;
use App\Models\User;
use Carbon\Carbon;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\OpenSimCrewlink\Models\SharedCockpitListing;
use Modules\OpenSimCrewlink\Models\SharedCockpitRequest;
use Modules\OpenSimCrewlink\Services\SharedCockpitService;

class AdminController extends Controller
{
    public function __construct()
    {
        \Illuminate\Support\Facades\View::addNamespace('sharedcockpit', [
            resource_path('views/modules/sharedcockpit'),
            base_path('modules/OpenSimCrewlink/Resources/views'),
        ]);
    }

    /**
     * Display all cockpit listings and requests in the phpVMS Admin Panel
     */
    public function index(Request $request)
    {
        $filters = [
            'simulator' => $request->get('simulator', 'all'),
            'status'    => $request->get('status', 'all'),
            'search'    => $request->get('search', ''),
        ];

        $listings = SharedCockpitService::getAdminListings($filters);
        $stats = SharedCockpitService::getAdminStats();
        $recentRequests = SharedCockpitService::getAdminRecentRequests(30);
        $pilots = SharedCockpitService::getAllPilotsList();

        $airports = Airport::orderBy('id')->limit(200)->get();

        return view('sharedcockpit::admin.index', compact(
            'listings',
            'stats',
            'recentRequests',
            'pilots',
            'filters',
            'airports'
        ));
    }

    /**
     * Store new flight pairing from Admin Panel
     */
    public function store(Request $request)
    {
        $request->validate([
            'dpt_airport_id'  => 'required|string|max:10|exists:airports,id',
            'arr_airport_id'  => 'required|string|max:10|exists:airports,id',
            'aircraft_type'   => 'required|string|max:100',
            'simulator'       => 'required|string|max:60',
            'connection_tool' => 'required|string|max:60',
            'departure_time'  => 'required|date',
            'required_role'   => 'required|string|max:60',
        ]);

        $hostUser = null;
        if ($request->filled('user_id')) {
            $hostUser = User::find($request->input('user_id'));
        }
        if (!$hostUser) {
            $hostUser = Auth::user();
        }

        try {
            SharedCockpitService::createListing($request->all(), $hostUser);
            flash()->success('Flight deck pairing created successfully.');
        } catch (\Exception $e) {
            flash()->error('Error creating flight pairing: ' . $e->getMessage());
        }

        return redirect('/admin/shared-cockpit');
    }

    /**
     * Show edit form for a flight listing
     */
    public function edit($id)
    {
        $listing = SharedCockpitListing::with(['user', 'paired_user', 'dpt_airport', 'arr_airport', 'requests.user'])
            ->findOrFail($id);
        $pilots = SharedCockpitService::getAllPilotsList();
        $airports = Airport::orderBy('id')->get(['id', 'name', 'location']);

        return view('sharedcockpit::admin.edit', compact('listing', 'pilots', 'airports'));
    }

    /**
     * Update flight listing details
     */
    public function update(Request $request, $id)
    {
        try {
            SharedCockpitService::adminUpdateListing($id, $request->all());
            flash()->success("Flight pairing #$id updated successfully.");
        } catch (\Exception $e) {
            flash()->error('Error updating flight: ' . $e->getMessage());
        }

        return redirect('/admin/shared-cockpit');
    }

    /**
     * Quick status toggle (Open, Paired, Completed, Cancelled)
     */
    public function quickStatus(Request $request, $id)
    {
        $status = $request->input('status');
        try {
            SharedCockpitService::adminQuickStatus($id, $status);
            flash()->success("Flight #$id status changed to: " . ucfirst($status));
        } catch (\Exception $e) {
            flash()->error('Error updating status: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Delete a flight pairing
     */
    public function destroy(Request $request, $id)
    {
        try {
            SharedCockpitService::adminDeleteListing($id);
            flash()->success("Flight pairing #$id and all related requests deleted.");
        } catch (\Exception $e) {
            flash()->error('Error deleting flight: ' . $e->getMessage());
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect('/admin/shared-cockpit');
    }

    /**
     * Accept a co-pilot application
     */
    public function acceptRequest(Request $request, $id)
    {
        $app = SharedCockpitRequest::findOrFail($id);
        try {
            SharedCockpitService::acceptRequest($app->listing_id, $id, Auth::user());
            flash()->success("Application accepted! Flight #{$app->listing_id} is now paired.");
        } catch (\Exception $e) {
            flash()->error('Error accepting application: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Delete / moderate a join application
     */
    public function destroyRequest($id)
    {
        try {
            SharedCockpitService::adminDeleteRequest($id);
            flash()->success("Application #$id has been removed.");
        } catch (\Exception $e) {
            flash()->error('Error deleting application: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Maintenance purge
     */
    public function purge(Request $request)
    {
        $days = (int)$request->input('days', 7);
        $statuses = (array)$request->input('statuses', ['cancelled', 'completed']);

        try {
            $count = SharedCockpitService::adminPurgeOldListings($days, $statuses);
            flash()->info("Maintenance complete: $count old flight pairings purged.");
        } catch (\Exception $e) {
            flash()->error('Error during maintenance purge: ' . $e->getMessage());
        }

        return redirect()->back();
    }
}
