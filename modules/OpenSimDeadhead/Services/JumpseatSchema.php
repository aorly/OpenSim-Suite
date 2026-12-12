<?php
namespace Modules\OpenSimDeadhead\Services;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
class JumpseatSchema
{
    public const DEFAULTS=['enabled'=>true,'mode'=>'distance','rate'=>'0.13','unit'=>'nmi','fixed'=>'0','discount'=>0];
    public function ready():bool{return Schema::hasTable('jetsgo_jumpseat_settings')&&Schema::hasTable('jetsgo_jumpseat_quotes')&&Schema::hasTable('jetsgo_jumpseat_travels');}
    public function install():void
    {
        if(DB::transactionLevel()>0)throw new \LogicException('Install JumpSeat before starting a travel transaction.');
        if(!Schema::hasTable('jetsgo_jumpseat_settings'))Schema::create('jetsgo_jumpseat_settings',function(Blueprint $t){$t->string('key')->primary();$t->text('value');$t->timestamps();});
        if(!Schema::hasTable('jetsgo_jumpseat_quotes'))Schema::create('jetsgo_jumpseat_quotes',function(Blueprint $t){
            $t->uuid('id')->primary();$t->unsignedBigInteger('user_id')->index();$t->unsignedBigInteger('airline_id');$t->string('origin',12);$t->string('destination',12);$t->unsignedBigInteger('amount_minor');$t->string('currency',3);$t->text('pricing');$t->string('fingerprint',64);$t->unsignedInteger('points_cost');$t->dateTime('expires_at')->index();$t->unsignedBigInteger('travel_id')->nullable()->unique();$t->timestamps();
        });
        if(!Schema::hasTable('jetsgo_jumpseat_travels'))Schema::create('jetsgo_jumpseat_travels',function(Blueprint $t){
            $t->bigIncrements('id');$t->uuid('quote_id')->unique();$t->unsignedBigInteger('user_id')->index();$t->unsignedBigInteger('airline_id');$t->string('origin',12);$t->string('destination',12);$t->unsignedBigInteger('amount_minor');$t->string('currency',3);$t->text('pricing');$t->unsignedInteger('points_cost');$t->string('debit_id',64)->nullable()->unique();$t->string('credit_id',64)->nullable()->unique();$t->uuid('points_event_id')->unique();$t->dateTime('points_recorded_at')->nullable();$t->dateTime('points_synced_at')->nullable()->index();$t->dateTime('completed_at');$t->timestamps();
        });
        $defaults=self::DEFAULTS;$unit=setting('units.distance','nmi');if(in_array($unit,['nmi','km','mi','m'],true))$defaults['unit']=$unit;
        // One-time data import, no runtime helper or dependency on the legacy module.
        if(Schema::hasTable('disposable_settings')){$discount=DB::table('disposable_settings')->where('key','dbasic.jumpseat_discount')->value('value');if(is_numeric($discount)&&$discount>=0&&$discount<100)$defaults['discount']=(float)$discount;}
        DB::table('jetsgo_jumpseat_settings')->insertOrIgnore(['key'=>'policy','value'=>json_encode($defaults,JSON_THROW_ON_ERROR),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
    }
    public function policy():array{return array_replace(self::DEFAULTS,json_decode(DB::table('jetsgo_jumpseat_settings')->where('key','policy')->value('value')?:'{}',true,512,JSON_THROW_ON_ERROR));}
}
