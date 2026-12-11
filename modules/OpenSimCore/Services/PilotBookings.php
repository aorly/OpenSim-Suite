<?php
namespace Modules\OpenSimCore\Services;

use App\Models\Bid;

final class PilotBookings
{
    public function available(int $pilot)
    {
        return Bid::with(['flight','aircraft'])->where('user_id', $pilot)
            ->whereHas('flight')->orderByDesc('id')->get();
    }

    /** Call inside the transaction that consumes this booking. */
    public function lock(int $pilot, int $id): Bid
    {
        $bid = Bid::where('user_id', $pilot)->lockForUpdate()->findOrFail($id);
        $bid->setRelation('flight', $bid->flight()->lockForUpdate()->firstOrFail());
        $bid->setRelation('aircraft', $bid->aircraft_id ? $bid->aircraft()->lockForUpdate()->firstOrFail() : null);
        return $bid;
    }
}
