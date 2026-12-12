<?php
namespace Modules\OpenSimDispatch\Services;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
class DispatchSchema
{
    public const DEFAULTS=['enabled'=>true,'min_number'=>9100,'max_number'=>9999];
    public function ready():bool{return Schema::hasTable('jetsgo_dispatch_settings')&&Schema::hasTable('jetsgo_dispatches');}
    public function install():void
    {
        if(DB::transactionLevel()>0)throw new \LogicException('Install dispatch outside a transaction.');
        if(!Schema::hasTable('jetsgo_dispatch_settings'))Schema::create('jetsgo_dispatch_settings',function(Blueprint $t){$t->string('key')->primary();$t->text('value');$t->timestamps();});
        if(!Schema::hasTable('jetsgo_dispatches'))Schema::create('jetsgo_dispatches',function(Blueprint $t){$t->uuid('id')->primary();$t->unsignedBigInteger('user_id')->index();$t->string('payload_hash',64);$t->string('flight_id',36)->nullable()->unique();$t->unsignedBigInteger('bid_id')->nullable();$t->unsignedBigInteger('aircraft_id');$t->string('origin',12);$t->string('destination',12);$t->decimal('distance_nm',12,2)->nullable();$t->unsignedInteger('planning_minutes')->nullable();$t->string('status',20)->default('pending');$t->timestamps();});
        DB::table('jetsgo_dispatch_settings')->insertOrIgnore(['key'=>'policy','value'=>json_encode(self::DEFAULTS),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
    }
    public function policy():array{return array_replace(self::DEFAULTS,json_decode(DB::table('jetsgo_dispatch_settings')->where('key','policy')->value('value')?:'{}',true,512,JSON_THROW_ON_ERROR));}
}
