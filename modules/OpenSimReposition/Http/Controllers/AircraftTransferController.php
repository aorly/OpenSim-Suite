<?php

namespace Modules\OpenSimReposition\Http\Controllers;

use App\Models\Aircraft;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimReposition\Models\AircraftTransfer;
use Modules\OpenSimReposition\Services\AircraftTransferService;
use Modules\OpenSimReposition\Services\TransferEligibility;
use Modules\OpenSimReposition\Services\TransferSchema;

class AircraftTransferController
{
    public function index(Request $request, TransferSchema $schema, TransferEligibility $eligibility)
    {
        $ready = $schema->ready();
        $policy = $ready ? $schema->settings() : TransferSchema::DEFAULTS;
        $pilot = $request->user();
        $destination = $eligibility->destination($pilot);
        $aircraft = collect();
        $history = null;
        $search = trim((string) $request->query('q', ''));
        if (mb_strlen($search) > 60) $search = mb_substr($search, 0, 60);
        if ($ready) {
            $context = $eligibility->context($pilot);
            $aircraft = Aircraft::with(['airport', 'subfleet.airline'])->whereIn('subfleet_id', $context['allowed'])
                ->where('status', AircraftStatus::ACTIVE)->where('state', AircraftState::PARKED)
                ->where('airport_id', '!=', $destination)
                ->when($search !== '', fn ($query) => $query->where(function ($match) use ($search) {
                    $match->where('registration', 'like', '%'.$search.'%')->orWhere('airport_id', 'like', '%'.$search.'%')->orWhere('icao', 'like', '%'.$search.'%');
                }))->orderBy('registration')->get();
            $aircraft->each(fn ($item) => $item->setAttribute('transfer_blocker', $eligibility->reason($pilot, $item, $context)));
            $aircraft = $aircraft->sortBy(fn ($item) => $item->transfer_blocker ? 1 : 0)->values();
            $page = max(1, (int) $request->query('aircraft_page', 1));
            $aircraft = new LengthAwarePaginator($aircraft->forPage($page, 20)->values(), $aircraft->count(), 20, $page, [
                'path' => $request->url(), 'pageName' => 'aircraft_page', 'query' => $request->except('aircraft_page'),
            ]);
            $history = AircraftTransfer::where('user_id', $pilot->id)->orderByDesc('id')->paginate(10, ['*'], 'history_page');
        }
        if ($request->boolean('preview_data')) {
            return response()->json([
                'destination' => $destination,
                'enabled' => $ready && $policy['enabled'],
                'csrf' => csrf_token(),
                'aircraft' => $ready ? $aircraft->getCollection()->map(fn ($item) => [
                    'id' => $item->id,
                    'registration' => $item->registration,
                    'type' => $item->icao,
                    'station' => $item->airport_id,
                    'owner' => $item->subfleet?->airline?->name,
                    'blocker' => $item->transfer_blocker,
                ])->values() : [],
                'aircraft_last_page' => $ready ? $aircraft->lastPage() : 1,
                'history' => $history?->getCollection()->map(fn ($transfer) => [
                    'id' => $transfer->id,
                    'registration' => $transfer->registration,
                    'origin' => $transfer->origin,
                    'destination' => $transfer->destination,
                    'paid' => number_format($transfer->amount_minor / (10 ** ($transfer->pricing['precision'] ?? 2)), $transfer->pricing['precision'] ?? 2).' '.$transfer->currency,
                    'completed_at' => $transfer->completed_at->utc()->toIso8601String(),
                ])->values() ?? [],
                'history_last_page' => $history?->lastPage() ?? 1,
            ])->header('Cache-Control', 'private, no-store');
        }
        return view('opensimreposition::index', compact('ready', 'policy', 'pilot', 'destination', 'aircraft', 'history', 'search'));
    }

    public function quote(Request $request, TransferSchema $schema, AircraftTransferService $service)
    {
        abort_unless($schema->ready(), 503, 'Aircraft transfers have not been installed.');
        $values = $request->validate(['aircraft_id' => ['required', 'integer', 'min:1']]);
        $id = $service->createQuote($request->user(), (int) $values['aircraft_id']);
        if ($request->boolean('preview_data')) {
            return response()->json(['quote_id' => $id])->header('Cache-Control', 'private, no-store');
        }
        return redirect()->route('opensimreposition.review', ['quote' => $id]);
    }

    public function review(Request $request, string $quote, TransferSchema $schema)
    {
        abort_unless($schema->ready(), 503);
        $quote = DB::table('jetsgo_transfer_quotes')->where('id', $quote)->where('user_id', $request->user()->id)->first();
        abort_unless($quote, 404);
        $aircraft = Aircraft::with('subfleet.airline')->find($quote->aircraft_id);
        $pricing = json_decode($quote->pricing, true, 512, JSON_THROW_ON_ERROR);
        $expired = Carbon::parse($quote->expires_at, 'UTC')->lessThanOrEqualTo(now('UTC'));
        if ($request->boolean('preview_data')) {
            $format = fn ($minor) => number_format($minor / (10 ** $pricing['precision']), $pricing['precision']).' '.$quote->currency;
            return response()->json([
                'csrf' => csrf_token(),
                'registration' => $pricing['registration'],
                'origin' => $quote->origin,
                'destination' => $quote->destination,
                'owner' => $aircraft?->subfleet?->airline?->name,
                'distance' => $pricing['distance_nm'],
                'basis' => $pricing['basis'],
                'components' => array_map(fn ($component) => [
                    'label' => $component['label'], 'amount' => $format($component['amount_minor']),
                ], $pricing['components']),
                'total' => $format($quote->amount_minor),
                'expires_at' => Carbon::parse($quote->expires_at, 'UTC')->toIso8601String(),
                'expired' => $expired,
                'receipt' => $quote->transfer_id,
            ])->header('Cache-Control', 'private, no-store');
        }
        return view('opensimreposition::review', compact('quote', 'aircraft', 'pricing', 'expired'));
    }

    public function confirm(Request $request, string $quote, TransferSchema $schema, AircraftTransferService $service)
    {
        abort_unless($schema->ready(), 503);
        $request->validate(['confirmed' => ['accepted']]);
        $transfer = $service->confirm($request->user(), $quote);
        if ($request->boolean('preview_data')) {
            return response()->json(['receipt' => $transfer->id])->header('Cache-Control', 'private, no-store');
        }
        flash()->success($transfer->registration.' transferred to '.$transfer->destination.'. Receipt #'.$transfer->id.'.');
        return redirect()->route('opensimreposition.index');
    }
}
