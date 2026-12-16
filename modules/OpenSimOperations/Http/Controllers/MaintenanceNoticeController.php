<?php
namespace Modules\OpenSimOperations\Http\Controllers;
use App\Contracts\Controller;
use App\Models\Aircraft;
use App\Models\Enums\AircraftStatus;
use App\Models\Flight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\OpenSimOperations\Services\DispatchAvailabilityService;
use Modules\OpenSimOperations\Services\PilotMaintenanceNoticeService;
class MaintenanceNoticeController extends Controller
{
    public function index(Request $request,PilotMaintenanceNoticeService $notices,DispatchAvailabilityService $availability)
    {
        $notices->sync($request->user()->id);
        $bookings=\App\Models\Bid::with(['aircraft','flight.airline'])->where('user_id',$request->user()->id)->get();
        $bookingState=$availability->map($bookings->pluck('aircraft')->filter()->unique('id'));
        $updates=DB::table('jetsgo_pilot_maintenance_notices')->where('user_id',$request->user()->id)->orderByDesc('updated_at')->paginate(15);
        if ($request->boolean('preview_data')) {
            $request->validate(['tail' => 'nullable|string|max:40']);
            $pilot = $request->user();
            $jobs = collect();
            if (Schema::hasTable('jetsgo_maintenance_jobs')) {
                $jobs = DB::table('jetsgo_maintenance_jobs')->whereNull('cancelled_at')
                    ->where(fn ($query) => $query->where('status', 'in_progress')->orWhere(
                        fn ($legacy) => $legacy->where('status', 'legacy')->where('ends_at', '>', now())
                    ))->orderByDesc('id')->get(['aircraft_id', 'kind'])->unique('aircraft_id')->keyBy('aircraft_id');
            }
            $fleet = Aircraft::query()->when(setting('pilots.restrict_to_company'), fn ($query) =>
                $query->whereHas('subfleet', fn ($subfleet) => $subfleet->where('airline_id', $pilot->airline_id)));
            if ($request->filled('tail')) {
                $fleet->where('registration', strtoupper($request->string('tail')->trim()->toString()));
            } else {
                $fleet->where(fn ($query) => $query->where('status', AircraftStatus::MAINTENANCE)
                    ->orWhereIn('id', $jobs->keys()));
            }
            $aircraft = $fleet->orderBy('registration')->get();
            $states = $availability->map($aircraft);
            return response()->json([
                'aircraft' => $aircraft->map(fn ($tail) => [
                    'registration' => $tail->registration,
                    'type' => $tail->icao,
                    'station' => $tail->airport_id,
                    'work' => $jobs->get($tail->id)?->kind,
                    'state' => $states[$tail->id],
                ])->values(),
                'bookings' => $bookings->filter(fn ($bid) => $bid->aircraft && $bid->flight)->map(fn ($bid) => [
                    'id' => $bid->id,
                    'flight' => $bid->flight->ident,
                    'registration' => $bid->aircraft->registration,
                    'state' => $bookingState[$bid->aircraft_id],
                ])->values(),
                'updates' => $updates->getCollection()->map(fn ($notice) => [
                    'id' => $notice->id,
                    'registration' => $notice->registration,
                    'flight' => $notice->flight_ident,
                    'sector' => $notice->sector,
                    'reason' => $notice->reason,
                    'returned_at' => $notice->returned_at,
                ])->values(),
                'page' => $updates->currentPage(),
                'last_page' => $updates->lastPage(),
            ])->header('Cache-Control', 'private, no-store');
        }
        return view('opensimoperations::adventure.maintenance_updates',compact('bookings','bookingState','updates'));
    }
    public function show(Request $request,int $id,PilotMaintenanceNoticeService $notices,DispatchAvailabilityService $availability)
    {
        $notices->sync($request->user()->id);
        $notice=DB::table('jetsgo_pilot_maintenance_notices')->where('id',$id)->where('user_id',$request->user()->id)->first(); abort_unless($notice,404);
        $aircraft=Aircraft::find($notice->aircraft_id); $flight=Flight::find($notice->flight_id);
        $current=$aircraft ? $availability->map(collect([$aircraft]))[$aircraft->id] : null;
        $alternatives=$flight ? $availability->alternatives($request->user(),$flight,$notice->aircraft_id) : collect();
        if ($request->boolean('preview_data')) {
            return response()->json([
                'notice' => [
                    'registration' => $notice->registration,
                    'flight' => $notice->flight_ident,
                    'sector' => $notice->sector,
                    'reason' => $notice->reason,
                    'returned_at' => $notice->returned_at,
                ],
                'current' => $current,
                'flight_id' => $flight?->id,
                'alternatives' => $alternatives->map(fn ($tail) => [
                    'registration' => $tail->registration,
                    'type' => $tail->icao,
                    'station' => $tail->airport_id,
                ])->values(),
            ])->header('Cache-Control', 'private, no-store');
        }
        return view('opensimoperations::adventure.maintenance_notice',compact('notice','aircraft','flight','current','alternatives'));
    }
}
