<?php

namespace Modules\OpenSimReposition\Services;

use App\Models\Aircraft;
use App\Models\User;
use Modules\OpenSimCore\Services\{TravelLedger,CapabilityRegistry};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimReposition\Models\AircraftTransfer;

class AircraftTransferService
{
    public function __construct(
        private readonly TransferSchema $schema,
        private readonly TransferEligibility $eligibility,
        private readonly TransferPricing $pricing,
        private readonly TravelLedger $ledger,
    ) {}

    public function createQuote(User $pilot, int $aircraftId): string
    {
        $policy = $this->schema->settings();
        if (!$policy['enabled']) $this->fail('Aircraft transfers are currently disabled by the airline.');
        $aircraft = Aircraft::with(['airport', 'subfleet.airline'])->findOrFail($aircraftId);
        $this->eligibility->assertEligible($pilot, $aircraft);
        $destination = $this->eligibility->destination($pilot);
        $price = $this->pricing->quote($aircraft, $destination, $policy);
        $id = (string) Str::uuid();
        DB::table('jetsgo_transfer_quotes')->insert([
            'id' => $id, 'user_id' => $pilot->id, 'aircraft_id' => $aircraft->id,
            'origin' => $aircraft->airport_id, 'destination' => $destination,
            'aircraft_version' => (string) $aircraft->getRawOriginal('updated_at'),
            'amount_minor' => $price['amount_minor'], 'currency' => $price['currency'],
            'pricing' => json_encode($price, JSON_THROW_ON_ERROR),
            'settings_fingerprint' => $this->fingerprint($policy),
            'expires_at' => now('UTC')->addMinutes(5), 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);
        return $id;
    }

    public function confirm(User $actor, string $quoteId): AircraftTransfer
    {
        $transfer = $this->transactionWithRetry(function () use ($actor, $quoteId) {
            // The user-bound quote is also the idempotency key. Lock it before testing consumption.
            $quote = DB::table('jetsgo_transfer_quotes')->where('id', $quoteId)->where('user_id', $actor->id)->lockForUpdate()->first();
            abort_unless($quote, 404);
            if ($quote->transfer_id) return AircraftTransfer::where('id', $quote->transfer_id)->where('user_id', $actor->id)->firstOrFail();
            if (Carbon::parse($quote->expires_at, 'UTC')->lessThanOrEqualTo(now('UTC'))) $this->fail('This quote expired. Request a new quote before confirming.');

            // The aircraft lock is shared with booking, OFP saving and maintenance services.
            $aircraft = Aircraft::where('id', $quote->aircraft_id)->lockForUpdate()->firstOrFail();
            $pilot = User::where('id', $actor->id)->lockForUpdate()->firstOrFail();
            $aircraft->load(['airport', 'subfleet.airline']);
            $policy = $this->schema->settings();
            if (!$policy['enabled'] || !hash_equals($quote->settings_fingerprint, $this->fingerprint($policy))) $this->fail('The transfer policy changed. Request a new quote.');
            $this->eligibility->assertEligible($pilot, $aircraft);
            if ($aircraft->airport_id !== $quote->origin
                || $this->eligibility->destination($pilot) !== $quote->destination
                || (string) $aircraft->getRawOriginal('updated_at') !== $quote->aircraft_version) {
                $this->fail('The aircraft or your station changed after this quote. Request a new quote.');
            }
            $currency = setting('units.currency', 'USD');
            if ($quote->currency !== $currency) $this->fail('The finance currency changed. Request a new quote.');
            $airline = $aircraft->subfleet->airline;
            $price = $this->pricing->quote($aircraft,$quote->destination,$policy);
            if (json_encode($price, JSON_THROW_ON_ERROR) !== $quote->pricing || (int)$quote->amount_minor !== $price['amount_minor']) {
                $this->fail('The transfer price changed. Request a fresh quote.');
            }
            $transfer = AircraftTransfer::create([
                'quote_id' => $quote->id, 'user_id' => $pilot->id, 'aircraft_id' => $aircraft->id,
                'airline_id' => $airline->id, 'registration' => $aircraft->registration,
                'origin' => $quote->origin, 'destination' => $quote->destination,
                'distance_nm' => $price['distance_nm'], 'amount_minor' => $quote->amount_minor,
                'currency' => $currency, 'pricing' => $price, 'points_event_id' => (string) Str::uuid(),
                'completed_at' => now('UTC'),
            ]);
            $this->ledger->charge($pilot,$airline,$transfer,'Aircraft Transfer','aircraft-transfer');
            if (Carbon::parse($quote->expires_at,'UTC')->isPast()) $this->fail('This quote expired. Request a fresh quote.');
            $aircraft->airport_id = $quote->destination;
            $aircraft->save();

            $this->recordPointsEvent($transfer);
            $transfer->save();
            DB::table('jetsgo_transfer_quotes')->where('id', $quote->id)->update([
                'transfer_id' => $transfer->id, 'consumed_at' => now('UTC'), 'updated_at' => now('UTC'),
            ]);
            return $transfer;
        });

        // A failure here never loses the source event: the hourly retry reads unsynced transfers.
        $this->syncPointsSafely($transfer->id);
        return $transfer->fresh();
    }

    private function transactionWithRetry(callable $operation): AircraftTransfer
    {
        for ($attempt = 0; ; $attempt++) {
            try {
                return DB::transaction($operation);
            } catch (\Illuminate\Database\QueryException $error) {
                $state = (string) $error->getCode();
                $driverCode = (int) ($error->errorInfo[1] ?? 0);
                $retryable = in_array($state, ['40001', '40P01'], true)
                    || ($state === 'HY000' && in_array($driverCode, [5, 6, 1205, 1213], true));
                if (!$retryable || $attempt >= 3) throw $error;
                // Let the winning transaction commit before retrying the entire operation.
                usleep((50000 * (2 ** $attempt)) + random_int(0, 25000));
            }
        }
    }

    private function recordPointsEvent(AircraftTransfer $row): void
    {
        $points = app(CapabilityRegistry::class)->resolve('points.travel');
        if (!$points || $row->points_recorded_at) return;
        $points->record($row->points_event_id, (int) $row->user_id, 'aircraft_transfer',
            (string) $row->aircraft_id, $row->origin, $row->destination,
            'Aircraft transfer #'.$row->id.' · '.$row->registration.' to '.$row->destination, Carbon::parse($row->completed_at, 'UTC'));
        $row->points_recorded_at = now('UTC');
    }

    public function syncPointsSafely(int $id): void
    {
        try {
            $points = app(CapabilityRegistry::class)->resolve('points.travel');
            if (!$points) return;
            $row = AircraftTransfer::findOrFail($id);
            if (!$row->points_recorded_at || $row->points_synced_at) return;
            if ($points->sync((int) $row->user_id)) {
                AircraftTransfer::whereKey($id)->update(['points_synced_at'=>now('UTC')]);
            }
        } catch (\Throwable $error) {
            Log::error('Reposition points pending retry', ['id'=>$id, 'exception'=>$error]);
        }
    }

    public function retryPoints($event = null): void
    {
        if (!app(CapabilityRegistry::class)->resolve('points.travel')) return;
        app(\Modules\OpenSimCore\Services\CronMonitor::class)->track('transfers', function () {
            if (!$this->schema->ready()) return 'Run the travel migrations.';
            $pending = AircraftTransfer::whereNotNull('points_recorded_at')->whereNull('points_synced_at');
            $ids = (clone $pending)->orderBy('id')->limit(50)->pluck('id');
            foreach ($ids as $id) $this->syncPointsSafely((int)$id);
            return $pending->whereIn('id',$ids)->exists() ? 'Some receipts still need points reconciliation.' : null;
        });
    }

    private function fingerprint(array $policy): string
    {
        return hash('sha256', json_encode($policy, JSON_THROW_ON_ERROR));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['transfer' => $message]);
    }
}
