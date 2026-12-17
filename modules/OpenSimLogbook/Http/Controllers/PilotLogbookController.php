<?php

namespace Modules\OpenSimLogbook\Http\Controllers;

use App\Contracts\Controller;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\User;
use Modules\OpenSimCore\Services\CapabilityRegistry;
use Illuminate\Http\Request;
use Modules\OpenSimLogbook\Services\PilotLogbookService;

class PilotLogbookController extends Controller
{
    /**
     * Display personal aggregated pilot logbook & career analytics
     */
    public function index(Request $request, CapabilityRegistry $registry)
    {
        $authUser = auth()->user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $userId = $request->query('user_id');
        $preview = $request->boolean('preview_data') && $request->expectsJson();
        $recent = $request->query('history') === 'submissions';
        $reviewStates = ['pending' => PirepState::PENDING, 'accepted' => PirepState::ACCEPTED, 'rejected' => PirepState::REJECTED];
        $points = $registry->resolve('points.history') ?? $registry->resolve('pilot.points');
        abort_if($preview && $request->filled('user_id'), 403);
        if ($preview && $request->boolean('career')) {
            return response()->json(app(\Modules\OpenSimLogbook\Services\PilotCareer::class)->summary($authUser))
                ->header('Cache-Control', 'private, no-store');
        }
        validator($request->query(), [
            'search' => 'nullable|string|max:100', 'aircraft' => 'nullable|string|max:24',
            'page' => 'nullable|integer|min:1', 'review' => 'nullable|string|in:pending,accepted,rejected',
            'telemetry' => 'nullable|string|in:detailed,missing',
        ])->validate();
        $targetUser = $authUser;
        if ($userId !== null) {
            abort_unless(is_scalar($userId) && ctype_digit((string)$userId), 422);
            abort_unless((int)$userId === (int)$authUser->id || $authUser->hasRole('admin'), 403);
            $targetUser = User::findOrFail($userId);
        }

        // 5. Paginated Flight History with Search & Filter
        $pirepQuery = Pirep::where('user_id', $targetUser->id)
            ->whereIn('state', $recent ? array_values($reviewStates) : [PirepState::ACCEPTED])
            ->with(['aircraft', 'dpt_airport', 'arr_airport','airline'])
            ->orderByDesc('submitted_at')->orderByDesc('id');

        if ($recent && isset($reviewStates[$request->query('review')])) {
            $pirepQuery->where('state', $reviewStates[$request->query('review')]);
        }
        // A prefile creates an empty telemetry row. Count only saved detailed recordings.
        $providers=[];
        foreach (['jgo_acars_flight_telemetry','acars_debrief_reports'] as $table) {
            $columns = ['user_id','pirep_id'];
            if ($table==='jgo_acars_flight_telemetry') $columns[]='trace_path';
            if (!\Illuminate\Support\Facades\Schema::hasColumns($table,$columns)) continue;
            $provider=\Illuminate\Support\Facades\DB::table($table)
                ->where('user_id',$targetUser->id)->whereNotNull('pirep_id')->select('pirep_id');
            if ($table==='jgo_acars_flight_telemetry') $provider->whereNotNull('trace_path')->where('trace_path','<>','');
            $providers[]=$provider;
        }
        if ($request->filled('telemetry')) {
            $missing=$request->query('telemetry')==='missing';
            if (!$providers && !$missing) $pirepQuery->whereRaw('1=0');
            if ($providers) $pirepQuery->where(function($q)use($providers,$missing){
                foreach($providers as $provider){
                    if($missing)$q->whereNotIn('pireps.id',clone $provider);
                    else $q->orWhereIn('pireps.id',clone $provider);
                }
            });
        }

        if ($request->filled('search')) {
            $term = strtoupper(trim($request->input('search')));
            $pirepQuery->where(function ($q) use ($term) {
                $q->where('dpt_airport_id', 'like', "%{$term}%")
                  ->orWhere('arr_airport_id', 'like', "%{$term}%")
                  ->orWhere('flight_number', 'like', "%{$term}%")
                  ->orWhere('route_code', 'like', "%{$term}%")
                  ->orWhereHas('aircraft',fn($a)=>$a->where('registration','like',"%{$term}%"));
                $hasCity=\Illuminate\Support\Facades\Schema::hasColumn('airports','city');
                foreach(['dpt_airport','arr_airport'] as $station){
                    $q->orWhereHas($station,fn($a)=>$a->when($hasCity,fn($city)=>$city->where('city','like',"%{$term}%"))->orWhere('name','like',"%{$term}%")->orWhere('iata','like',"%{$term}%"));
                }
                if(preg_match('/^([A-Z]{2,3})\s*(\d+[A-Z]?)$/D',$term,$flight)){
                    $q->orWhere(fn($f)=>$f->where('flight_number',$flight[2])->whereHas('airline',fn($airline)=>$airline->where('iata',$flight[1])->orWhere('icao',$flight[1])));
                }
                if(preg_match('/^([A-Z]{4})[\s→>-]+([A-Z]{4})$/uD',$term,$pair)){
                    $q->orWhere(fn($f)=>$f->where('dpt_airport_id',$pair[1])->where('arr_airport_id',$pair[2]));
                }
            });
        }

        if ($request->filled('aircraft')) {
            $acFilter = $request->input('aircraft');
            $pirepQuery->whereHas('aircraft', function ($q) use ($acFilter) {
                $q->where('icao', $acFilter)->orWhere('registration', $acFilter);
            });
        }

        $flights = $pirepQuery->paginate(max(1,min(100,(int)config('pilotlogbook.per_page',15))))->withQueryString();
        $flightPoints = $points?->totalsForPireps((int) $targetUser->id, $flights->getCollection()->pluck('id'));

        // Get distinct aircraft ICAO types flown by this user for the filter dropdown
        $flownAircraftTypes = Pirep::where('pireps.user_id', $targetUser->id)
            ->whereIn('pireps.state', $recent ? array_values($reviewStates) : [PirepState::ACCEPTED])
            ->join('aircraft', 'pireps.aircraft_id', '=', 'aircraft.id')
            ->distinct()
            ->pluck('aircraft.icao')
            ->filter()
            ->values();

        $isOwnLogbook = ($targetUser->id === $authUser->id);
        $career = PilotLogbookService::getCareerStats($targetUser);
        $aircraftStats = PilotLogbookService::getAircraftStats($targetUser);
        $monthlyStats = PilotLogbookService::getMonthlyStats($targetUser, max(1,min(36,(int)config('pilotlogbook.chart_months',12))));

        $detailed=[];
        foreach($providers as $provider){
            foreach((clone $provider)->whereIn('pirep_id',$flights->getCollection()->pluck('id'))->pluck('pirep_id') as $id)$detailed[$id]=true;
        }
        $scope=substr(hash_hmac('sha256','logbook:'.$authUser->id.':'.$targetUser->id,config('app.key')),0,20);
        $rows = $flights->getCollection()->map(static fn (Pirep $flight) => [
                    'id' => $flight->id,
                    'ident' => $flight->ident ?: $flight->flight_number,
                    'date' => ($flight->submitted_at ?? $flight->created_at)?->copy()->utc()->format('d M Y'),
                    'departure' => $flight->dpt_airport_id,
                    'arrival' => $flight->arr_airport_id,
                    'aircraft' => $flight->aircraft?->registration,
                    'type' => $flight->aircraft?->icao,
                    'duration' => ($flight->flight_time === null ? null : sprintf('%dh %02dm', intdiv($flight->flight_time,60), $flight->flight_time % 60)),
                    'distance' => $flight->getRawOriginal('distance') === null ? null : PilotLogbookService::toNumeric($flight->distance),
                    'fuel' => $flight->getRawOriginal('fuel_used') === null ? null : PilotLogbookService::toNumeric($flight->fuel_used),
                    'landing' => $flight->landing_rate != 0 ? round($flight->landing_rate) : null,
                    'points' => ($flightPoints[$flight->id] ?? null),
                    'reviewStatus' => trans(PirepState::label($flight->state)),
                    'hasDetailedTelemetry' => $providers ? isset($detailed[$flight->id]) : null,
                ])->values();

        if ($preview) {
            return response()->json([
                'career' => [
                    'flights' => $career['total_flights'],
                    'time' => $career['hours_formatted'],
                ],
                'monthly' => $monthlyStats,
                'fleet' => array_map(static fn (array $type) => [
                    'code' => $type['code'],
                    'time' => $type['hours_formatted'],
                    'flights' => $type['flights_count'],
                    'share' => $type['percent'],
                ], $aircraftStats['list']),
                'types' => $flownAircraftTypes->sort()->values(),
                'rows' => $rows,
                'scope' => $scope,
                'telemetryAvailable'=> (bool)$providers,
                'distanceUnit' => setting('units.distance', 'nmi'),
                'fuelUnit' => setting('units.fuel', 'lbs'),
                'page' => $flights->currentPage(),
                'pages' => $flights->lastPage(),
                'total' => $flights->total(),
            ])->header('Cache-Control', 'private, no-store');
        }

        $heatmapData = PilotLogbookService::getRoutesHeatmapData($targetUser);

        return view('pilotlogbook::index', compact(
            'targetUser','recent','rows','providers','scope',
            'isOwnLogbook',
            'career',
            'aircraftStats',
            'monthlyStats',
            'heatmapData',
            'flights',
            'flightPoints',
            'flownAircraftTypes'
        ));
    }
}
