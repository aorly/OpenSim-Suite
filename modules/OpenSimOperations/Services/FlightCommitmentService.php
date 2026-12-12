<?php

namespace Modules\OpenSimOperations\Services;

use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Enums\PirepState;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FlightCommitmentService
{
    public const GRACE_HOURS = 2;

    public function bookingOptions($bids, int $userId): array
    {
        $latest = $this->latestForBids($bids->pluck('id'));
        $rates = app(PilotPointsService::class)->rates();
        $availability = app(DispatchAvailabilityService::class)->map($bids->pluck('aircraft')->filter()->unique('id')->values());
        $active = array_map('strval', DB::table('jetsgo_point_commitments')->where('user_id', $userId)->where('status', 'active')->pluck('flight_id')->all());
        $now = now('UTC');
        $minimum = $now->copy()->addHours(2)->startOfMinute()->addMinute();
        $expiry = (int) setting('bids.expire_time', 0);
        $result = [];
        foreach ($bids as $bid) {
            $record = $latest->get((string) $bid->id);
            $record = $record && (int) $record->user_id === $userId ? $record : null;
            $maximum = $now->copy()->addDays(7)->startOfMinute();
            if ($expiry > 0) {
                $maximum = $maximum->min(Carbon::parse($bid->created_at)->utc()->addHours($expiry - 1)->subMinute()->startOfMinute());
            }
            $reason = $record ? 'This reservation already has a recorded commitment.'
                : (!$bid->aircraft ? 'Choose a reserved aircraft before making a commitment.'
                    : (empty($availability[$bid->aircraft_id]['available']) ? ($availability[$bid->aircraft_id]['reason'] ?? 'The aircraft is unavailable.')
                        : (in_array((string) $bid->flight_id, $active, true) ? 'You already have an active commitment for this flight.'
                            : ($maximum->lessThan($minimum) ? 'This reservation expires too soon for a new commitment.' : null))));
            $result[(string) $bid->id] = [
                'bidId' => (string) $bid->id, 'canCreate' => $reason === null, 'reason' => $reason,
                'minUtc' => $minimum->format('Y-m-d\TH:i'), 'maxUtc' => $maximum->format('Y-m-d\TH:i'),
                'bonus' => $rates['commitment_bonus'], 'noShowPenalty' => $rates['commitment_no_show'], 'graceHours' => self::GRACE_HOURS,
                'storeHref' => '/pilot-points/commitments?preview_data=1',
                'record' => $record ? [
                    'id' => $record->id, 'status' => $record->status, 'reason' => $record->reason,
                    'dueUtc' => Carbon::parse($record->due_at, 'UTC')->toIso8601String(),
                    'canWithdraw' => $record->status === 'active' && $now->lessThan(Carbon::parse($record->due_at, 'UTC')),
                    'withdrawHref' => '/pilot-points/commitments/'.$record->id.'/cancel?preview_data=1',
                ] : null,
            ];
        }
        return $result;
    }

    public function latestForBids($bidIds)
    {
        app(PilotPointsService::class)->ensure();
        return DB::table('jetsgo_point_commitments')->whereIn('bid_id', collect($bidIds)->filter()->values())
            ->orderByDesc('id')->get()->unique('bid_id')->keyBy('bid_id');
    }

    public function reconcileDue(): array
    {
        app(PilotPointsService::class)->ensure();
        $changedUsers = [];
        $rows = DB::table('jetsgo_point_commitments')->where('status', 'active')
            ->where('due_at', '<=', now('UTC')->toDateTimeString())->orderBy('due_at')->limit(1000)->get();
        foreach ($rows as $row) {
            if ($this->reconcile($row)) $changedUsers[] = (int) $row->user_id;
        }
        return array_values(array_unique($changedUsers));
    }

    public function reconcilePilot(int $userId): void
    {
        app(PilotPointsService::class)->ensure();
        $rows = DB::table('jetsgo_point_commitments')->where('user_id', $userId)
            ->whereIn('status', ['active', 'missed', 'completed', 'late'])->get();
        foreach ($rows as $row) $this->reconcile($row);
    }

    private function reconcile($row): bool
    {
        $submitted = DB::table('pireps')->where('user_id', $row->user_id)->where('flight_id', $row->flight_id)
            ->where('submitted_at', '>=', $row->created_at)->whereNull('deleted_at')
            ->whereNotIn('state', [PirepState::CANCELLED, PirepState::DELETED, PirepState::DRAFT])
            ->orderBy('submitted_at')->get();
        $accepted = $submitted->firstWhere('state', PirepState::ACCEPTED);
        if ($accepted) {
            $onTime = Carbon::parse($accepted->submitted_at, 'UTC')->lessThanOrEqualTo(Carbon::parse($row->due_at, 'UTC')->addHours(self::GRACE_HOURS));
            return $this->settle($row, $onTime ? 'completed' : 'late', $onTime ? 'Flight filed within the grace period' : 'Flight filed after the grace period', $accepted->id);
        }
        if (in_array($row->status, ['completed', 'late'], true) && $submitted->isNotEmpty()
            && !$submitted->contains(function ($pirep) { return (int) $pirep->state === PirepState::PENDING; })) {
            return $this->settle($row, 'waived', 'Report approval was reversed; no-show penalty does not apply');
        }
        if (Carbon::now('UTC')->lessThanOrEqualTo(Carbon::parse($row->due_at, 'UTC')->addHours(self::GRACE_HOURS))) return false;
        if ($submitted->contains(function ($pirep) { return in_array((int) $pirep->state, [PirepState::PENDING, PirepState::IN_PROGRESS, PirepState::PAUSED], true); })) return false;
        if ($submitted->isNotEmpty()) return $this->settle($row, 'waived', 'A report was filed; no-show penalty does not apply');
        $bid = Bid::where('id', $row->bid_id)->where('user_id', $row->user_id)->where('flight_id', $row->flight_id)->first();
        if (!$bid) return $this->settle($row, 'waived', 'Reservation removed before assessment');
        $aircraft = Aircraft::find($row->aircraft_id);
        if (!$aircraft || (int) $bid->aircraft_id !== (int) $row->aircraft_id) return $this->settle($row, 'waived', 'Assigned aircraft changed or unavailable');
        $availability = app(DispatchAvailabilityService::class)->map(collect([$aircraft]));
        if (empty($availability[$aircraft->id]['available'])) return $this->settle($row, 'waived', 'Aircraft unavailable at the deadline');
        if ($row->status === 'missed') return false;
        return $this->settle($row, 'missed', 'No flight report filed by the deadline and grace period');
    }

    private function settle($row, string $status, string $reason, ?string $pirepId = null): bool
    {
        if ($row->status === $status && (string) $row->pirep_id === (string) $pirepId) return false;
        return DB::table('jetsgo_point_commitments')->where('id', $row->id)->where('status', $row->status)->update([
            'status' => $status, 'reason' => $reason, 'pirep_id' => $pirepId,
            'settled_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]) > 0;
    }
}
