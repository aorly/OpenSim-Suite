<?php
namespace Modules\OpenSimOperations\Services;

use Illuminate\Support\Facades\DB;

final class TravelPoints
{
    public function __construct(private PilotPointsService $points, private PointsRecoveryService $recovery) {}

    public function jumpseatCost(): int
    {
        return max(0, (int) $this->points->rates()['jumpseat_cost']);
    }

    public function record(string $id, int $pilot, string $category, string $subject,
        string $from, string $to, string $label, \DateTimeInterface $occurred): void
    {
        if (DB::transactionLevel() < 1 || !in_array($category, ['jumpseat', 'aircraft_transfer'], true)) {
            throw new \LogicException('A travel spend requires a valid category and source transaction.');
        }
        $identity = ['id'=>$id, 'user_id'=>$pilot, 'category'=>$category, 'subject_id'=>$subject,
            'origin'=>$from, 'destination'=>$to];
        $inserted = DB::table('jetsgo_point_spends')->insertOrIgnore($identity + [
            'label'=>$label, 'occurred_at'=>$occurred, 'created_at'=>now('UTC'), 'updated_at'=>now('UTC'),
        ]);
        if (!$inserted && !DB::table('jetsgo_point_spends')->where($identity)->exists()) {
            throw new \RuntimeException('Travel points event conflict.');
        }
        $this->recovery->markDirty($pilot);
    }

    public function sync(int $pilot): bool
    {
        return $this->recovery->process($pilot, true);
    }
}
