<?php
namespace Modules\OpenSimOperations\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
class MaintenanceBaseService
{
    public function ensure(): void
    {
        if (!Schema::hasTable('jetsgo_maintenance_bases')) {
            try { Schema::create('jetsgo_maintenance_bases',function($t){
                $t->bigIncrements('id'); $t->string('airport_id',5)->unique(); $t->unsignedInteger('slots');
                $t->text('capabilities'); $t->text('subfleet_ids'); $t->boolean('active')->default(true); $t->unsignedBigInteger('updated_by'); $t->timestamps();
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_maintenance_bases')) { throw $e; } }
        }
        if (!Schema::hasTable('jetsgo_maintenance_base_policy')) {
            try { Schema::create('jetsgo_maintenance_base_policy',function($t){$t->unsignedInteger('id')->primary();$t->boolean('enabled')->default(false);$t->unsignedBigInteger('updated_by')->nullable();$t->timestamps();}); }
            catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_maintenance_base_policy')) { throw $e; } }
        }
        DB::table('jetsgo_maintenance_base_policy')->insertOrIgnore(['id'=>1,'enabled'=>false,'created_at'=>now(),'updated_at'=>now()]);
    }
    public function scheduledRoute(string $from,string $to,int $subfleetId,?int $airlineId=null,?int $userId=null)
    {
        return app(\Modules\OpenSimCore\Services\OperatingCalendar::class)->apply(\App\Models\Flight::with('airline'))
            ->where('dpt_airport_id',$from)->where('arr_airport_id',$to)
            ->when($airlineId,function($q)use($airlineId){$q->where('airline_id',$airlineId);})
            ->when($userId,function($q)use($userId){$q->where(function($owner)use($userId){$owner->whereNull('user_id')->orWhere('user_id',$userId);});})
            ->whereHas('airline',function($q){$q->where('active',true);})
            ->where(function($q)use($subfleetId){$q->whereHas('subfleets',function($sf)use($subfleetId){$sf->where('subfleets.id',$subfleetId);})->orWhereDoesntHave('subfleets');})
            ->orderBy('flight_time')->first();
    }
    public function operatesToday($flight): bool
    {
        return app(\Modules\OpenSimCore\Services\OperatingCalendar::class)->reason($flight) === null;
    }
    public function suitableBases($aircraft,string $kind): array
    {
        $this->ensure();
        $enabled=(bool)DB::table('jetsgo_maintenance_base_policy')->where('id',1)->value('enabled');
        $bases=DB::table('jetsgo_maintenance_bases')->where('active',true)->orderBy('airport_id')->get(); $result=[];
        foreach($bases as $base){
            if(!in_array($kind,json_decode($base->capabilities,true) ?: [],true) || !in_array((int)$aircraft->subfleet_id,json_decode($base->subfleet_ids,true) ?: [],true))continue;
            $airport=\App\Models\Airport::find($base->airport_id); if(!$airport)continue;
            $used=$this->occupancy((int)$base->id);
            $result[]=['base'=>$base,'airport'=>$airport,'occupied'=>$used,'remaining'=>max(0,(int)$base->slots-$used),'full'=>$used>=(int)$base->slots,'enabled'=>$enabled];
        }
        return $result;
    }
    public function allocate($aircraft,string $kind): ?int
    {
        // Called inside the work-order transaction. Lock ordering: aircraft, airline journal, policy, base.
        $policy=DB::table('jetsgo_maintenance_base_policy')->where('id',1)->lockForUpdate()->first();
        if (!$policy || !$policy->enabled) { return null; }
        $base=DB::table('jetsgo_maintenance_bases')->where('airport_id',$aircraft->airport_id)->lockForUpdate()->first();
        $reason=null;
        if (!$base || !$base->active) { $reason='No active maintenance base at '.$aircraft->airport_id.'. Position the aircraft at a suitable base before starting work.'; }
        elseif (!in_array($kind,json_decode($base->capabilities,true) ?: [],true)) { $reason='This base cannot perform the required service.'; }
        elseif (!in_array((int)$aircraft->subfleet_id,json_decode($base->subfleet_ids,true) ?: [],true)) { $reason='This base is not approved for this aircraft subfleet.'; }
        elseif ($this->occupancy($base->id)>=$base->slots) { $reason='Hangar slots are full at '.$base->airport_id.'. Queued for a free slot.'; }
        if ($reason) { throw ValidationException::withMessages(['maintenance'=>$reason]); }
        return (int)$base->id;
    }
    public function occupancy(int $id): int
    {
        return DB::table('jetsgo_maintenance_jobs')->where('base_id',$id)->whereNull('cancelled_at')->where('status','in_progress')->count();
    }
}
