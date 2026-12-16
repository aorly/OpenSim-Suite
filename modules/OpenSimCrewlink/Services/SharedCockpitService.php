<?php

namespace Modules\OpenSimCrewlink\Services;

use App\Models\Airport;
use App\Models\Flight;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimCrewlink\Models\SharedCockpitListing;
use Modules\OpenSimCrewlink\Models\SharedCockpitRequest;

class SharedCockpitService
{
    /**
     * Get active and upcoming cockpit listings
     */
    public static function getListings($filters = [])
    {
        $query = SharedCockpitListing::upcoming()->with(['user', 'paired_user', 'dpt_airport', 'arr_airport', 'requests.user']);

        if (!empty($filters['simulator']) && $filters['simulator'] !== 'all') {
            $query->where('simulator', 'LIKE', '%' . $filters['simulator'] . '%');
        }

        if (!empty($filters['role']) && $filters['role'] !== 'all') {
            $query->where('required_role', 'LIKE', '%' . $filters['role'] . '%');
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        } else {
            // By default show open and paired flights
            $query->whereIn('status', ['open', 'paired']);
        }

        if (!empty($filters['search'])) {
            $s = trim($filters['search']);
            $query->where(function ($q) use ($s) {
                $q->where('flight_number', 'LIKE', "%$s%")
                  ->orWhere('dpt_airport_id', 'LIKE', "%$s%")
                  ->orWhere('arr_airport_id', 'LIKE', "%$s%")
                  ->orWhere('aircraft_type', 'LIKE', "%$s%");
            });
        }

        return $query->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'paired' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END ASC")
                     ->orderBy('departure_time', 'ASC')
                     ->paginate(12);
    }

    /**
     * Get user-specific listings (as host or co-pilot)
     */
    public static function getUserListings($userId)
    {
        $hosted = SharedCockpitListing::with(['bid.flight','user', 'paired_user', 'dpt_airport', 'arr_airport', 'requests.user'])
            ->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->get();

        $joined = SharedCockpitListing::with(['user', 'paired_user', 'dpt_airport', 'arr_airport'])
            ->where('paired_user_id', $userId)
            ->orderBy('departure_time', 'ASC')
            ->get();

        $applied = SharedCockpitRequest::with(['listing.user', 'listing.dpt_airport', 'listing.arr_airport'])
            ->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->get();

        return [
            'hosted'  => $hosted,
            'joined'  => $joined,
            'applied' => $applied,
        ];
    }

    /**
     * Create a new crew pairing listing
     */
    public static function listBid(array $data, User $user)
    {
        return DB::transaction(function () use ($data,$user) {
            $bid=$user->bids()->with(['flight.airline','aircraft'])->whereKey($data['bid_id'])->lockForUpdate()->first();
            if (!$bid?->flight) throw \Illuminate\Validation\ValidationException::withMessages(['bid_id'=>'Choose one of your current reservations.']);
            if (SharedCockpitListing::where('bid_id',$bid->id)->whereIn('status',['open','paired'])->where('departure_time','>',now('UTC'))->exists())
                throw \Illuminate\Validation\ValidationException::withMessages(['bid_id'=>'You already listed this reservation.']);
            $flight=$bid->flight;
            $data['flight_number']=$flight->ident;
            $data['dpt_airport_id']=$flight->dpt_airport_id;
            $data['arr_airport_id']=$flight->arr_airport_id;
            $data['aircraft_type']=$bid->aircraft?->icao ?: ($data['aircraft_type']??'');
            if (!$data['aircraft_type']) throw \Illuminate\Validation\ValidationException::withMessages(['aircraft_type'=>'Specify the aircraft type for this session.']);
            return self::createListing($data,$user);
        });
    }

    public static function createListing($data, User $user)
    {
        return SharedCockpitListing::create([
            'user_id'         => $user->id,
            'bid_id'          => $data['bid_id']??null,
            'flight_number'   => strtoupper(trim($data['flight_number'] ?? 'CREW' . rand(100, 999))),
            'dpt_airport_id'  => strtoupper(trim($data['dpt_airport_id'])),
            'arr_airport_id'  => strtoupper(trim($data['arr_airport_id'])),
            'aircraft_type'   => trim($data['aircraft_type']),
            'simulator'       => trim($data['simulator']),
            'connection_tool' => trim($data['connection_tool']),
            'departure_time'  => Carbon::parse($data['departure_time'], 'UTC')->utc(),
            'required_role'   => trim($data['required_role'] ?? 'First Officer (FO)'),
            'discord_tag'     => trim($data['discord_tag'] ?? ($user->discord_id ?? '')),
            'notes'           => trim($data['notes'] ?? ''),
            'status'          => 'open',
        ]);
    }

    /**
     * Submit an application / join request
     */
    public static function submitRequest($listingId, $data, User $user)
    {
        return DB::transaction(function () use ($listingId, $data, $user) {
            $listing = SharedCockpitListing::lockForUpdate()->findOrFail($listingId);

            if ((int)$listing->user_id === (int)$user->id) {
                throw new \Exception('You cannot apply to your own flight pairing.');
            }

            if (!SharedCockpitListing::upcoming()->whereKey($listing->id)->exists() || $listing->status !== 'open') {
                throw new \Exception('This cockpit is no longer accepting requests.');
            }

            $existing = SharedCockpitRequest::where('listing_id', $listingId)
                ->where('user_id', $user->id)
                ->first();

            if ($existing) {
                throw new \Exception('You have already applied for this flight pairing.');
            }

            return SharedCockpitRequest::create([
                'listing_id'    => $listingId,
                'user_id'       => $user->id,
                'proposed_role' => trim($data['proposed_role'] ?? $listing->required_role),
                'discord_tag'   => trim($data['discord_tag'] ?? ''),
                'message'       => trim($data['message'] ?? 'Ready for duty in the cockpit!'),
                'status'        => 'pending',
            ]);
        });
    }

    /**
     * Accept a co-pilot request
     */
    public static function acceptRequest($listingId, $requestId, User $actingUser)
    {
        return DB::transaction(function () use ($listingId, $requestId, $actingUser) {
            $listing = SharedCockpitListing::lockForUpdate()->findOrFail($listingId);

            $isAdmin = $actingUser->hasRole('admin') || $actingUser->can('admin-access');
            if ((int)$listing->user_id !== (int)$actingUser->id && !$isAdmin) {
                throw new \Exception('Unauthorized: Only the flight host or an administrator can accept pairing requests.');
            }

            $request = SharedCockpitRequest::where('listing_id', $listingId)
                ->where('id', $requestId)
                ->firstOrFail();

            if (!SharedCockpitListing::upcoming()->whereKey($listing->id)->exists() || $listing->status !== 'open' || $request->status !== 'pending') {
                throw new \Exception('This crew request is no longer pending on an open pairing.');
            }

            $listing->update([
                'status'         => 'paired',
                'paired_user_id' => $request->user_id,
                'paired_role'    => $request->proposed_role,
            ]);

            $request->update(['status' => 'accepted']);

            // Decline other requests
            SharedCockpitRequest::where('listing_id', $listingId)
                ->where('id', '!=', $requestId)
                ->where('status', 'pending')
                ->update(['status' => 'declined']);

            return $listing;
        });
    }

    /**
     * Cancel a flight listing
     */
    public static function cancelListing($listingId, User $actingUser)
    {
        return DB::transaction(function () use ($listingId, $actingUser) {
            $listing = SharedCockpitListing::lockForUpdate()->findOrFail($listingId);

            $isAdmin = $actingUser->hasRole('admin') || $actingUser->can('admin-access');
            if ((int)$listing->user_id !== (int)$actingUser->id && !$isAdmin) {
                throw new \Exception('Unauthorized: Only the host or an administrator can cancel this flight.');
            }

            $listing->update(['status' => 'cancelled']);
            SharedCockpitRequest::where('listing_id', $listingId)->update(['status' => 'declined']);

            return $listing;
        });
    }

    /**
     * Calculate global statistics for the board header
     */
    public static function getStats()
    {
        $openCount = SharedCockpitListing::upcoming()->where('status', 'open')->count();
        $pairedCount = SharedCockpitListing::where('status', 'paired')->count();
        $totalFlights = SharedCockpitListing::count();
        $pilotsActive = DB::table('shared_cockpit_listings')->distinct()->count('user_id');

        return [
            'open_flights'   => $openCount,
            'paired_flights' => $pairedCount,
            'total_flights'  => $totalFlights,
            'active_pilots'  => $pilotsActive,
        ];
    }

    /**
     * Get paginated listings for the admin console with comprehensive filters
     */
    public static function getAdminListings($filters = [])
    {
        $query = SharedCockpitListing::with(['user', 'paired_user', 'dpt_airport', 'arr_airport', 'requests.user']);

        if (!empty($filters['simulator']) && $filters['simulator'] !== 'all') {
            $query->where('simulator', 'LIKE', '%' . $filters['simulator'] . '%');
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['search'])) {
            $s = trim($filters['search']);
            $query->where(function ($q) use ($s) {
                $q->where('flight_number', 'LIKE', "%$s%")
                  ->orWhere('dpt_airport_id', 'LIKE', "%$s%")
                  ->orWhere('arr_airport_id', 'LIKE', "%$s%")
                  ->orWhere('aircraft_type', 'LIKE', "%$s%")
                  ->orWhereHas('user', function ($uq) use ($s) {
                      $uq->where('name', 'LIKE', "%$s%")
                         ->orWhere('callsign', 'LIKE', "%$s%");
                  });
            });
        }

        return $query->orderBy('created_at', 'DESC')->paginate(20);
    }

    /**
     * Calculate administrative statistics
     */
    public static function getAdminStats()
    {
        $totalListings = SharedCockpitListing::count();
        $openCount = SharedCockpitListing::where('status', 'open')->count();
        $pairedCount = SharedCockpitListing::where('status', 'paired')->count();
        $completedCount = SharedCockpitListing::where('status', 'completed')->count();
        $cancelledCount = SharedCockpitListing::where('status', 'cancelled')->count();
        $totalRequests = SharedCockpitRequest::count();
        $pendingRequests = SharedCockpitRequest::where('status', 'pending')->count();
        $activeHosts = DB::table('shared_cockpit_listings')->distinct()->count('user_id');

        return [
            'total_listings'   => $totalListings,
            'open_count'       => $openCount,
            'paired_count'     => $pairedCount,
            'completed_count'  => $completedCount,
            'cancelled_count'  => $cancelledCount,
            'total_requests'   => $totalRequests,
            'pending_requests' => $pendingRequests,
            'active_hosts'     => $activeHosts,
        ];
    }

    /**
     * Admin: update a listing completely
     */
    public static function adminUpdateListing($id, array $data)
    {
        $listing = SharedCockpitListing::findOrFail($id);

        $update = [];
        if (isset($data['flight_number'])) $update['flight_number'] = strtoupper(trim($data['flight_number']));
        if (isset($data['dpt_airport_id'])) $update['dpt_airport_id'] = strtoupper(trim($data['dpt_airport_id']));
        if (isset($data['arr_airport_id'])) $update['arr_airport_id'] = strtoupper(trim($data['arr_airport_id']));
        if (isset($data['aircraft_type'])) $update['aircraft_type'] = trim($data['aircraft_type']);
        if (isset($data['simulator'])) $update['simulator'] = trim($data['simulator']);
        if (isset($data['connection_tool'])) $update['connection_tool'] = trim($data['connection_tool']);
        if (isset($data['departure_time'])) $update['departure_time'] = Carbon::parse($data['departure_time'], 'UTC')->utc();
        if (isset($data['required_role'])) $update['required_role'] = trim($data['required_role']);
        if (isset($data['status'])) $update['status'] = trim($data['status']);
        if (isset($data['notes'])) $update['notes'] = trim($data['notes']);
        if (isset($data['discord_tag'])) $update['discord_tag'] = trim($data['discord_tag']);

        // Optional host re-assignment
        if (!empty($data['user_id'])) {
            $update['user_id'] = (int)$data['user_id'];
        }

        // Co-pilot pairing assignment
        if (array_key_exists('paired_user_id', $data)) {
            $pairedId = !empty($data['paired_user_id']) ? (int)$data['paired_user_id'] : null;
            $update['paired_user_id'] = $pairedId;
            if ($pairedId) {
                $update['paired_role'] = trim($data['paired_role'] ?? $listing->required_role);
                if (empty($data['status']) || $data['status'] === 'open') {
                    $update['status'] = 'paired';
                }
            } else {
                $update['paired_role'] = null;
                if ($listing->status === 'paired' && empty($data['status'])) {
                    $update['status'] = 'open';
                }
            }
        }

        $listing->update($update);
        return $listing;
    }

    /**
     * Admin: quick toggle listing status
     */
    public static function adminQuickStatus($id, $status)
    {
        $valid = ['open', 'paired', 'completed', 'cancelled'];
        if (!in_array($status, $valid, true)) {
            throw new \InvalidArgumentException('Invalid status code.');
        }

        $listing = SharedCockpitListing::findOrFail($id);
        $update = ['status' => $status];

        if ($status === 'open') {
            $update['paired_user_id'] = null;
            $update['paired_role'] = null;
        }

        $listing->update($update);
        return $listing;
    }

    /**
     * Admin: delete listing and all related requests
     */
    public static function adminDeleteListing($id)
    {
        $id = (int)$id;
        $listing = SharedCockpitListing::find($id);
        SharedCockpitRequest::where('listing_id', $id)->delete();
        if ($listing) {
            $listing->delete();
        } else {
            DB::table('shared_cockpit_listings')->where('id', $id)->delete();
        }
        return true;
    }

    /**
     * Admin: delete a specific request
     */
    public static function adminDeleteRequest($requestId)
    {
        $requestId = (int)$requestId;
        $req = SharedCockpitRequest::find($requestId);
        if ($req) {
            $req->delete();
        } else {
            DB::table('shared_cockpit_requests')->where('id', $requestId)->delete();
        }
        return true;
    }

    /**
     * Admin: bulk purge old completed or cancelled listings
     */
    public static function adminPurgeOldListings($days = 7, $statuses = ['cancelled', 'completed'])
    {
        $cutoff = Carbon::now()->subDays((int)$days);
        $query = SharedCockpitListing::whereIn('status', (array)$statuses)
            ->where('updated_at', '<', $cutoff);

        $listingIds = $query->pluck('id')->toArray();
        if (!empty($listingIds)) {
            SharedCockpitRequest::whereIn('listing_id', $listingIds)->delete();
            return SharedCockpitListing::whereIn('id', $listingIds)->delete();
        }

        return 0;
    }

    /**
     * Get recent applications across all flights
     */
    public static function getAdminRecentRequests($limit = 25)
    {
        return SharedCockpitRequest::with(['listing.user', 'listing.dpt_airport', 'listing.arr_airport', 'user'])
            ->orderBy('created_at', 'DESC')
            ->paginate($limit);
    }

    /**
     * Get list of active pilots for dropdown selection
     */
    public static function getAllPilotsList()
    {
        return User::where('state', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'pilot_id', 'callsign']);
    }

}
