<?php
namespace Modules\OpenSimOperations\Services;
use App\Models\Aircraft;
use App\Models\Bid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
class PilotMaintenanceNoticeService
{
    public function ensure(): void
    {
        if (Schema::hasTable('jetsgo_pilot_maintenance_notices')) { return; }
        try { Schema::create('jetsgo_pilot_maintenance_notices',function ($t) {
            $t->bigIncrements('id'); $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('bid_id')->index(); $t->unsignedBigInteger('aircraft_id')->index();
            $t->string('flight_id',100); $t->uuid('episode_key')->unique();
            $t->string('registration',40); $t->string('flight_ident',120); $t->string('sector',100);
            $t->text('reason'); $t->timestamp('expected_return_at')->nullable();
            $t->timestamp('observed_at'); $t->timestamp('returned_at')->nullable()->index(); $t->timestamps();
        }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_pilot_maintenance_notices')) { throw $e; } }
    }
    public function sync(?int $userId=null): void
    {
        $this->ensure(); $availability=app(DispatchAvailabilityService::class);
        $bids=Bid::with(['aircraft','flight.airline'])->whereNotNull('aircraft_id')->when($userId,function ($q) use ($userId) { $q->where('user_id',$userId); })->get();
        $states=$availability->map($bids->pluck('aircraft')->filter()->unique('id'));
        foreach ($bids as $bid) {
            if (!$bid->aircraft || !$bid->flight || empty($states[$bid->aircraft_id]['maintenance'])) { continue; }
            DB::transaction(function () use ($bid,$availability) {
                $aircraft=Aircraft::where('id',$bid->aircraft_id)->lockForUpdate()->first();
                if (!$aircraft || !Bid::where('id',$bid->id)->where('user_id',$bid->user_id)->where('aircraft_id',$aircraft->id)->exists()) { return; }
                $state=$availability->map(collect([$aircraft]))[$aircraft->id];
                if (!$state['maintenance']) { return; }
                $row=DB::table('jetsgo_pilot_maintenance_notices')->where('user_id',$bid->user_id)->where('bid_id',$bid->id)->where('aircraft_id',$aircraft->id)->whereNull('returned_at')->lockForUpdate()->first();
                $expected=$state['return_at'] ? \Carbon\Carbon::parse($state['return_at'])->utc()->format('Y-m-d H:i:s') : null;
                if (!$row) {
                    DB::table('jetsgo_pilot_maintenance_notices')->insert(['user_id'=>$bid->user_id,'bid_id'=>$bid->id,'aircraft_id'=>$aircraft->id,'flight_id'=>$bid->flight_id,
                        'episode_key'=>(string)Str::uuid(),'registration'=>$aircraft->registration,'flight_ident'=>$bid->flight->ident,'sector'=>$bid->flight->dpt_airport_id.' → '.$bid->flight->arr_airport_id,
                        'reason'=>$state['reason'],'expected_return_at'=>$expected,'observed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
                    Cache::forget('jetsgo-unread-'.$bid->user_id);
                } elseif ($row->expected_return_at!==$expected || $row->reason!==$state['reason']) {
                    DB::table('jetsgo_pilot_maintenance_notices')->where('id',$row->id)->update(['expected_return_at'=>$expected,'reason'=>$state['reason'],'updated_at'=>now()]);
                    Cache::forget('jetsgo-unread-'.$bid->user_id);
                }
            });
        }
        $watchers=DB::table('jetsgo_pilot_maintenance_notices')->whereNull('returned_at')->when($userId,function ($q) use ($userId) { $q->where('user_id',$userId); })->get();
        foreach ($watchers->groupBy('aircraft_id') as $aircraftId=>$rows) {
            DB::transaction(function () use ($aircraftId,$rows,$availability) {
                $aircraft=Aircraft::where('id',$aircraftId)->lockForUpdate()->first();
                if (!$aircraft) { return; }
                $state=$availability->map(collect([$aircraft]))[$aircraft->id];
                if (!$state['available']) { return; }
                DB::table('jetsgo_pilot_maintenance_notices')->whereIn('id',$rows->pluck('id'))->whereNull('returned_at')->update(['returned_at'=>now(),'updated_at'=>now()]);
                foreach ($rows->pluck('user_id')->unique() as $recipient) { Cache::forget('jetsgo-unread-'.$recipient); }
            });
        }
    }
    public function feed($user)
    {
        $this->sync($user->id);
        return DB::table('jetsgo_pilot_maintenance_notices')->where('user_id',$user->id)->where(function ($q) { $q->whereNull('returned_at')->orWhere('returned_at','>=',now()->subDays(30)); })->orderByDesc('updated_at')->take(100)->get();
    }
}
