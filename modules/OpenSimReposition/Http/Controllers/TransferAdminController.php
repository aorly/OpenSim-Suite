<?php

namespace Modules\OpenSimReposition\Http\Controllers;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimReposition\Models\AircraftTransfer;
use Modules\OpenSimReposition\Services\AircraftTransferService;
use Modules\OpenSimReposition\Services\TransferSchema;

class TransferAdminController
{
    public function index(TransferSchema $schema)
    {
        $ready = $schema->ready();
        $policy = $ready ? $schema->settings() : TransferSchema::DEFAULTS;
        $transfers = $ready ? AircraftTransfer::with('pilot')->orderByDesc('id')->paginate(25) : null;
        $pendingPoints = $ready ? AircraftTransfer::whereNotNull('points_recorded_at')->whereNull('points_synced_at')->count() : 0;
        return view('opensimreposition::admin', compact('ready', 'policy', 'transfers', 'pendingPoints'));
    }

    public function install(TransferSchema $schema)
    {
        $schema->install();
        flash()->success('Aircraft Transfers is installed. Automatic pricing uses recorded subfleet fuel data.');
        return redirect()->route('opensimreposition.admin.index');
    }

    public function settings(Request $request, TransferSchema $schema)
    {
        abort_unless($schema->ready(), 503);
        $values = $request->validate([
            'enabled' => ['nullable', 'boolean'], 'pricing_mode' => ['required', 'in:auto,fixed,free'],
            'fixed_amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'service_fee' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);
        $precision = 10 ** (new Money(0))->getPrecision();
        $policy = [
            'enabled' => $request->boolean('enabled'), 'pricing_mode' => $values['pricing_mode'],
            'fixed_amount_minor' => (int) round((float) $values['fixed_amount'] * $precision),
            'service_fee_minor' => (int) round((float) $values['service_fee'] * $precision),
        ];
        DB::table('jetsgo_transfer_settings')->where('key', 'policy')->update(['value' => json_encode($policy, JSON_THROW_ON_ERROR), 'updated_at' => now('UTC')]);
        flash()->success('Transfer policy saved. Existing unconfirmed quotes must be requested again.');
        return redirect()->route('opensimreposition.admin.index');
    }

    public function retryPoints(AircraftTransferService $service)
    {
        $service->retryPoints();
        flash()->success('Pending transfer points have been checked. Any failed items remain queued for the hourly retry.');
        return redirect()->route('opensimreposition.admin.index');
    }
}
