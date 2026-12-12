<?php
namespace Modules\OpenSimOperations\Services;
use App\Models\Aircraft;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
class DispatchAvailabilityService
{
    public function map($aircrafts): array
    {
        $jobs=collect();
        if (Schema::hasTable('jetsgo_maintenance_jobs')) {
            $jobs=DB::table('jetsgo_maintenance_jobs')->whereIn('aircraft_id',$aircrafts->pluck('id'))->whereNull('cancelled_at')->where(function ($q) {
                $q->where('status','in_progress')->orWhere(function ($q) { $q->where('status','legacy')->where('ends_at','>',now()); });
            })->orderByDesc('id')->get()->unique('aircraft_id')->keyBy('aircraft_id');
        }
        $result=[];
        foreach ($aircrafts as $aircraft) {
            $job=$jobs->get($aircraft->id); $maintenance=(bool)$job || $aircraft->status===AircraftStatus::MAINTENANCE;
            $available=!$maintenance && $aircraft->status===AircraftStatus::ACTIVE && $aircraft->state==AircraftState::PARKED;
            $returnAt=$job ? \Carbon\Carbon::parse($job->ends_at)->utc() : null;
            $returnLabel=$returnAt ? ($returnAt->isFuture() ? 'Expected return '.$returnAt->format('d M H:i').' UTC' : 'Service time elapsed; automatic release pending') : 'Return time not recorded';
            $reason=$maintenance ? $aircraft->registration.' is in maintenance. '.$returnLabel.'.' : ($aircraft->status!==AircraftStatus::ACTIVE ? $aircraft->registration.' is not active for dispatch.' : ($aircraft->state!=AircraftState::PARKED ? $aircraft->registration.' is not parked.' : 'Active and parked; checked again at reservation and dispatch.'));
            $result[$aircraft->id]=['available'=>$available,'maintenance'=>$maintenance,'reason'=>$reason,'return_label'=>$returnLabel,'return_at'=>$returnAt ? $returnAt->toIso8601String() : null];
        }
        return $result;
    }
}
