<?php
namespace Modules\OpenSimRoster\Services;
use Illuminate\Support\Facades\{DB,Schema};
class AssignmentSchema
{
    public function ready():bool {return Schema::hasTable('jetsgo_assignments') && Schema::hasTable('jetsgo_assignment_settings') && Schema::hasTable('jetsgo_assignment_audit');}
    public function install():void
    {
        if(!Schema::hasTable('jetsgo_assignments'))Schema::create('jetsgo_assignments',function($t){
            $t->bigIncrements('id');$t->unsignedBigInteger('user_id')->index();$t->date('period')->index();$t->unsignedSmallInteger('slot');
            $t->string('flight_id',100)->nullable()->index();$t->string('flight_ident',150);$t->string('departure',12)->nullable();$t->string('arrival',12)->nullable();
            $t->dateTime('starts_at');$t->dateTime('ends_at')->index();$t->string('status',20)->default('assigned')->index();$t->string('pirep_id',100)->nullable()->index();$t->dateTime('completed_at')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();$t->unsignedBigInteger('legacy_id')->nullable()->unique();$t->text('notes')->nullable();$t->timestamps();$t->unique(['user_id','period','slot'],'jgo_assignment_slot');
        });
        if(!Schema::hasTable('jetsgo_assignment_settings'))Schema::create('jetsgo_assignment_settings',function($t){$t->string('key',40)->primary();$t->text('value');$t->timestamps();});
        if(!Schema::hasTable('jetsgo_assignment_audit'))Schema::create('jetsgo_assignment_audit',function($t){$t->bigIncrements('id');$t->unsignedBigInteger('assignment_id')->nullable()->index();$t->unsignedBigInteger('actor_id')->nullable();$t->string('action',40);$t->text('detail');$t->timestamp('created_at');});
        DB::table('jetsgo_assignment_settings')->insertOrIgnore(['key'=>'policy','value'=>json_encode(['count'=>3,'max_minutes'=>180,'self_service'=>true]),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
    }
    public function policy():array {return array_replace(['count'=>3,'max_minutes'=>180,'self_service'=>true],json_decode(DB::table('jetsgo_assignment_settings')->where('key','policy')->value('value') ?: '{}',true) ?: []);}
    public function audit(?int $id,?int $actor,string $action,string $detail):void {DB::table('jetsgo_assignment_audit')->insert(['assignment_id'=>$id,'actor_id'=>$actor,'action'=>$action,'detail'=>$detail,'created_at'=>now('UTC')]);}
}
