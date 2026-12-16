<?php

namespace Modules\OpenSimAcars\Http\Controllers\Api;

use App\Models\Bid;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimChallenges\Services\ChallengeService;
use Modules\OpenSimCharter\Models\CharterRequest;
use Modules\OpenSimCharter\Services\CharterBooking;
use Modules\OpenSimCore\Services\BookingFinder;
use Modules\OpenSimDeadhead\Services\JumpseatSchema;
use Modules\OpenSimDeadhead\Services\JumpseatService;
use Modules\OpenSimDispatch\Services\DispatchAirports;
use Modules\OpenSimDispatch\Services\DispatchService;
use Modules\OpenSimReposition\Services\AircraftTransferService;
use Modules\OpenSimReposition\Services\TransferEligibility;
use Modules\OpenSimReposition\Services\TransferSchema;

class BookingController extends Controller
{
    public function options(Request $request, BookingFinder $finder): JsonResponse
    {
        $input = $request->validate([
            'mode' => 'required|in:schedule,free,missions,journeys',
            'departure' => 'nullable|regex:/^[A-Za-z0-9]{4}$/',
            'minutes' => 'nullable|integer|min:0|max:1440',
            'allowance' => 'nullable|integer|min:0|max:1440',
            'q' => 'nullable|string|max:100',
            'aircraft' => 'nullable|string|max:30',
            'include_unavailable' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1|max:1000',
        ]);
        if (isset($input['departure'])) $input['departure'] = strtoupper($input['departure']);
        return $this->privateJson($finder->options($request->user(), $input));
    }

    public function airports(Request $request): JsonResponse
    {
        $input = $request->validate(['q' => 'nullable|string|max:100']);
        /** @var DispatchAirports $airports */
        $airports = $this->requireService(DispatchAirports::class, 'Free Route airports are unavailable.');
        $results = array_map(static fn (array $airport) => [
            'id' => $airport['icao'],
            'text' => $airport['icao'].($airport['iata'] ? ' / '.$airport['iata'] : '').' · '.$airport['name']
                .($airport['location'] ? ' · '.$airport['location'] : ''),
        ], $airports->search($input['q'] ?? ''));
        return $this->privateJson(['results' => $results]);
    }

    public function reserve(Request $request, BookingFinder $finder): JsonResponse
    {
        $input = $request->validate([
            'mode' => 'required|in:schedule,free,missions,journeys',
            'id' => 'required|string|max:64',
            'aircraft_id' => 'required|integer|min:1',
            'request_key' => 'required|uuid',
            'dpt_airport_id' => 'required_if:mode,free|nullable|regex:/^[A-Za-z0-9]{4}$/',
            'arr_airport_id' => 'required_if:mode,free|nullable|regex:/^[A-Za-z0-9]{4}$/',
            'alt_airport_id' => 'nullable|regex:/^[A-Za-z0-9]{4}$/',
            'flight_type' => 'required_if:mode,free|nullable|in:C,H,K,P',
            'route' => 'nullable|string|max:1000',
        ]);
        $pilot = $request->user();
        $aircraftId = (int) $input['aircraft_id'];
        switch ($input['mode']) {
            case 'schedule':
                $bid = DB::transaction(function () use ($finder, $pilot, $input, $aircraftId): Bid {
                    User::whereKey($pilot->id)->lockForUpdate()->firstOrFail();
                    $existing = Bid::where('user_id', $pilot->id)->where('flight_id', $input['id'])
                        ->where('aircraft_id', $aircraftId)->lockForUpdate()->first();
                    return $existing ?: $finder->reserveScheduled($pilot, $input['id'], $aircraftId);
                }, 3);
                break;
            case 'missions':
                /** @var CharterBooking $charters */
                $charters = $this->requireService(CharterBooking::class, 'Missions are unavailable.');
                $missionId = filter_var($input['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (!$missionId) throw ValidationException::withMessages(['id' => 'Choose a valid mission.']);
                $mission = CharterRequest::findOrFail($missionId);
                if ((int) $mission->aircraft_id !== $aircraftId) {
                    throw ValidationException::withMessages(['aircraft_id' => 'This mission requires its assigned aircraft.']);
                }
                $bid = $charters->accept($pilot, (int) $missionId);
                break;
            case 'free':
                if ($input['id'] !== 'free') throw ValidationException::withMessages(['id' => 'Choose Free Route.']);
                /** @var DispatchService $dispatch */
                $dispatch = $this->requireService(DispatchService::class, 'Free Route is unavailable.');
                $result = $dispatch->dispatch($pilot, $input);
                $bid = $result['bid'];
                break;
            case 'journeys':
                $journeyId = filter_var($input['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (!$journeyId) throw ValidationException::withMessages(['id' => 'Choose a valid journey.']);
                /** @var DispatchService $dispatch */
                $dispatch = $this->requireService(DispatchService::class, 'Journey dispatch is unavailable.');
                abort_unless(Schema::hasTable('jetsgo_dispatches'), 503, 'Journey dispatch is awaiting installation.');
                $existing = DB::table('jetsgo_dispatches')->where('id', $input['request_key'])
                    ->where('user_id', $pilot->id)->first();
                if ($existing && $existing->flight_id) {
                    $bid = Bid::where('id', $existing->bid_id)->where('user_id', $pilot->id)
                        ->where('flight_id', $existing->flight_id)->where('aircraft_id', $aircraftId)
                        ->whereHas('flight', fn ($query) => $query->where('notes', 'Journey #'.$journeyId))->first();
                    if ($bid) break;
                }
                $leg = $finder->nextLeg((int) $pilot->id, (int) $journeyId);
                $result = $dispatch->dispatch($pilot, [
                    'request_key' => $input['request_key'],
                    'aircraft_id' => $aircraftId,
                    'dpt_airport_id' => $leg['departure'],
                    'arr_airport_id' => $leg['arrival'],
                    'flight_type' => 'C',
                    'notes' => 'Journey #'.$journeyId,
                ]);
                $bid = $result['bid'];
                break;
        }
        return $this->privateJson(['flight_id' => (string) $bid->flight_id, 'bid_id' => (int) $bid->id]);
    }

    public function join(Request $request): JsonResponse
    {
        $input = $request->validate(['id' => 'required|integer|min:1']);
        /** @var ChallengeService $challenges */
        $challenges = $this->requireService(ChallengeService::class, 'Journeys are unavailable.');
        $challenges->join((int) $input['id'], (int) $request->user()->id);
        $challenges->refresh((int) $request->user()->id);
        return $this->privateJson(['joined' => true]);
    }

    public function quote(Request $request): JsonResponse
    {
        $input = $request->validate([
            'kind' => 'required|in:jumpseat,transfer',
            'destination' => 'required|regex:/^[A-Za-z0-9]{4}$/',
            'aircraft_id' => 'required_if:kind,transfer|nullable|integer|min:1',
        ]);
        $pilot = $request->user();
        $destination = strtoupper($input['destination']);
        if ($input['kind'] === 'jumpseat') {
            /** @var JumpseatSchema $jumpseatSchema */
            $jumpseatSchema = $this->requireService(JumpseatSchema::class, 'JumpSeat is unavailable.');
            abort_unless($jumpseatSchema->ready(), 503, 'JumpSeat is awaiting installation by the airline.');
            /** @var JumpseatService $jumpseat */
            $jumpseat = $this->requireService(JumpseatService::class, 'JumpSeat is unavailable.');
            $id = $jumpseat->quote($pilot, $destination);
            $row = DB::table('jetsgo_jumpseat_quotes')->where('id', $id)->where('user_id', $pilot->id)->first();
            abort_unless($row, 404);
            $points = (int) $row->points_cost;
        } else {
            /** @var TransferSchema $transferSchema */
            $transferSchema = $this->requireService(TransferSchema::class, 'Aircraft transfers are unavailable.');
            abort_unless($transferSchema->ready(), 503, 'Aircraft transfers have not been installed.');
            /** @var TransferEligibility $transferEligibility */
            $transferEligibility = $this->requireService(TransferEligibility::class, 'Aircraft transfers are unavailable.');
            if ($destination !== $transferEligibility->destination($pilot)) {
                throw ValidationException::withMessages(['destination' => 'Aircraft transfers must end at your current station.']);
            }
            /** @var AircraftTransferService $transfer */
            $transfer = $this->requireService(AircraftTransferService::class, 'Aircraft transfers are unavailable.');
            $id = $transfer->createQuote($pilot, (int) $input['aircraft_id']);
            $row = DB::table('jetsgo_transfer_quotes')->where('id', $id)->where('user_id', $pilot->id)->first();
            abort_unless($row, 404);
            $points = 0;
        }
        $pricing = json_decode($row->pricing, true, 512, JSON_THROW_ON_ERROR);
        $precision = (int) ($pricing['precision'] ?? 2);
        return $this->privateJson([
            'quote_id' => (string) $id,
            'kind' => $input['kind'],
            'origin' => (string) $row->origin,
            'destination' => (string) $row->destination,
            'price' => number_format($row->amount_minor / (10 ** $precision), $precision, '.', '').' '.$row->currency,
            'points' => $points,
            'expires_at' => \Carbon\Carbon::parse($row->expires_at, 'UTC')->toIso8601String(),
        ]);
    }

    public function confirm(Request $request): JsonResponse
    {
        $input = $request->validate(['kind' => 'required|in:jumpseat,transfer', 'quote_id' => 'required|uuid']);
        if ($input['kind'] === 'jumpseat') {
            /** @var JumpseatSchema $jumpseatSchema */
            $jumpseatSchema = $this->requireService(JumpseatSchema::class, 'JumpSeat is unavailable.');
            abort_unless($jumpseatSchema->ready(), 503, 'JumpSeat is awaiting installation by the airline.');
            /** @var JumpseatService $jumpseat */
            $jumpseat = $this->requireService(JumpseatService::class, 'JumpSeat is unavailable.');
            $jumpseat->confirm($request->user(), $input['quote_id']);
        } else {
            /** @var TransferSchema $transferSchema */
            $transferSchema = $this->requireService(TransferSchema::class, 'Aircraft transfers are unavailable.');
            abort_unless($transferSchema->ready(), 503, 'Aircraft transfers have not been installed.');
            /** @var AircraftTransferService $transfer */
            $transfer = $this->requireService(AircraftTransferService::class, 'Aircraft transfers are unavailable.');
            $transfer->confirm($request->user(), $input['quote_id']);
        }
        return $this->privateJson(['confirmed' => true]);
    }

    private function privateJson(array $payload): JsonResponse
    {
        return response()->json($payload)->header('Cache-Control', 'private, no-store');
    }

    private function requireService(string $class, string $message): object
    {
        abort_unless(class_exists($class), 503, $message);
        if (app()->bound('modules')) {
            $moduleName = explode('\\', $class)[1] ?? '';
            $module = app('modules')->find($moduleName);
            abort_unless($module && $module->isEnabled(), 503, $message);
        }
        return app($class);
    }
}
