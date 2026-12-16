<?php

namespace Modules\OpenSimOperations\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class LegacyMaintenanceBridge
{
    public function exclusive(): bool
    {
        return \Illuminate\Support\Facades\Schema::hasTable('jetsgo_maintenance_policy') && app(MaintenancePolicyService::class)->settings()['work_order_billing'];
    }

    public function release(string $model): void
    {
        $rows=$model::whereNotNull('act_end')->where('act_end','<',now())->get();
        foreach ($rows as $row) {
            DB::transaction(function () use ($row, $model) {
                $aircraft=\App\Models\Aircraft::where('id',$row->aircraft_id)->lockForUpdate()->first();
                if (!$aircraft) { return; }
                if (Schema::hasTable('jetsgo_maintenance_jobs') && DB::table('jetsgo_maintenance_jobs')->where('aircraft_id',$aircraft->id)->where('status','in_progress')->whereNull('cancelled_at')->exists()) { return; }
                $active=$model::where('aircraft_id',$row->aircraft_id)->lockForUpdate()->first();
                if (!$active || !$active->act_end || \Carbon\Carbon::parse($active->act_end)->isFuture()) { return; }
                $active->last_note=$active->act_note; $active->last_time=$active->act_end;
                $active->act_note=null; $active->act_start=null; $active->act_end=null;
                if ($aircraft->status===\App\Models\Enums\AircraftStatus::MAINTENANCE && $aircraft->state==\App\Models\Enums\AircraftState::PARKED) { $aircraft->status=\App\Models\Enums\AircraftStatus::ACTIVE; $aircraft->save(); }
                $active->save();
            });
        }
    }
}
