<?php
namespace Modules\OpenSimOperations\Services;
use App\Models\Aircraft;
use App\Models\Enums\AircraftStatus;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
class MaintenancePolicyService
{
    public function ensure(): void
    {
        if (!Schema::hasTable('jetsgo_maintenance_policy')) {
            try { Schema::create('jetsgo_maintenance_policy',function ($t) {
                $t->unsignedInteger('id')->primary(); $t->text('configuration'); $t->unsignedBigInteger('updated_by')->nullable(); $t->timestamps();
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_maintenance_policy')) { throw $e; } }
        }
        DB::table('jetsgo_maintenance_policy')->insertOrIgnore(['id'=>1,'configuration'=>json_encode($this->defaults()),'created_at'=>now(),'updated_at'=>now()]);
    }
    public function defaults(): array { return ['cash_reserve'=>50000,'max_concurrent'=>3,'subfleet_percent'=>25,'work_order_billing'=>true]; }
    public function settings(): array
    {
        return array_replace($this->defaults(),json_decode(DB::table('jetsgo_maintenance_policy')->where('id',1)->value('configuration') ?: '{}',true) ?: []);
    }
    // Called only for automatic starts while the airline journal is locked.
    public function guard($aircraft,$journal,Money $cost): void
    {
        $policy=$this->settings();
        $offline=Aircraft::whereHas('subfleet',function ($q) use ($aircraft) { $q->where('airline_id',$aircraft->subfleet->airline_id); })->where('status',AircraftStatus::MAINTENANCE)->count();
        if ($offline >= $policy['max_concurrent']) { $this->blocked('Queued: airline maintenance capacity is full ('.$offline.'/'.$policy['max_concurrent'].').'); }
        $fleet=Aircraft::where('subfleet_id',$aircraft->subfleet_id)->whereIn('status',[AircraftStatus::ACTIVE,AircraftStatus::MAINTENANCE])->count();
        $limit=max(1,(int)floor($fleet*$policy['subfleet_percent']/100));
        $subfleetOffline=Aircraft::where('subfleet_id',$aircraft->subfleet_id)->where('status',AircraftStatus::MAINTENANCE)->count();
        if ($subfleetOffline >= $limit) { $this->blocked('Queued: subfleet maintenance allocation is full ('.$subfleetOffline.'/'.$limit.').'); }
        $remaining=(float)app(MaintenanceService::class)->availableFunds($journal)->getValue()-(float)$cost->getValue();
        if ($remaining < $policy['cash_reserve']) { $this->blocked('Queued: this service would reduce airline funds below the protected reserve of '.number_format($policy['cash_reserve'],2).' '.$journal->currency.'.'); }
    }
    private function blocked(string $message): void { throw ValidationException::withMessages(['maintenance'=>$message]); }
}
