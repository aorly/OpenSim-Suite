<?php

namespace Modules\OpenSimAcars\Http\Controllers\Web;

use App\Models\Pirep;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\OpenSimAcars\Models\AcarsFlightTelemetry;

class AcarsDebriefController extends Controller
{
    public function show(Request $request, string $pirepId): View
    {
        $pirep = Pirep::query()
            ->with(['user', 'aircraft', 'dpt_airport', 'arr_airport'])
            ->findOrFail($pirepId);

        $user = $request->user();
        if ($user && $pirep->user_id !== $user->id && !$user->hasRole('admin')) {
            abort(403, 'You do not have permission to view this flight debrief.');
        }

        $telemetry = AcarsFlightTelemetry::query()
            ->where('pirep_id', $pirep->id)
            ->first();

        $traces = null;
        if ($telemetry && !empty($telemetry->trace_path)) {
            $disk = config('opensimacars.traces.disk', 'local');
            if (Storage::disk($disk)->exists($telemetry->trace_path)) {
                $raw = Storage::disk($disk)->get($telemetry->trace_path);
                $decoded = @gzdecode($raw);
                if ($decoded !== false) {
                    $json = json_decode($decoded, true);
                    if (is_array($json)) {
                        $traces = $json;
                    }
                }
            }
        }

        // Older clients store their continuous positions in phpVMS, separately from HD traces.
        $path = [];
        if (empty($traces['whole_flight']['samples']) || !in_array('lat', $traces['columns'] ?? [], true)) {
            $records = $pirep->acars()->whereNotNull('lat')->whereNotNull('lon');
            $stride = max(1, (int) ceil((clone $records)->count() / 6000));
            $last = null;
            foreach ($records->select(['created_at','lat','lon','altitude_msl','altitude_agl','gs','ias','vs'])->toBase()->cursor() as $i => $row) {
                $last = $row;
                if ($i % $stride === 0) $path[] = $row;
            }
            if ($last && end($path) !== $last) $path[] = $last;
            if ($path) {
                $start = strtotime($path[0]->created_at.' UTC');
                $traces['phpvms_track'] = [
                    'started_at'=>gmdate('c',$start),
                    'columns'=>['t_ms','lat','lon','altitude_msl_ft','alt_agl_ft','gs_kt','ias_kt','vs_fpm'],
                    'samples'=>array_map(fn($p)=>[
                        (strtotime($p->created_at.' UTC')-$start)*1000,$p->lat,$p->lon,
                        $p->altitude_msl,$p->altitude_agl,$p->gs,$p->ias,$p->vs,
                    ],$path),
                ];
            }
        }

        return view('opensimacars::debrief', [
            'pirep' => $pirep,
            'telemetry' => $telemetry,
            'traces' => $traces,
            'departureEnds' => $traces['departure_runways'] ?? app(\Modules\OpenSimAcars\Services\AcarsAirportGeometryService::class)
                ->departureReferences((string)$pirep->dpt_airport_id),
            'runway' => $traces['runway_reference'] ?? app(\Modules\OpenSimAcars\Services\AcarsAirportGeometryService::class)
                ->landingReference((string)$pirep->arr_airport_id, $telemetry->landing_metrics['runway'] ?? null),
        ]);
    }
}
