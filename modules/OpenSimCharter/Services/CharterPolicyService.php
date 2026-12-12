<?php
namespace Modules\OpenSimCharter\Services;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Validation\ValidationException;
class CharterPolicyService
{
    private ?array $saved=null;
    private ?array $profiles=null;
    public function ready():bool{return Schema::hasTable('jetsgo_charter_settings')&&Schema::hasTable('jetsgo_charter_profiles')&&Schema::hasTable('jetsgo_charter_audit');}
    public function install():void
    {
        if(DB::transactionLevel())throw new \LogicException('Install outside a transaction.');
        if(!Schema::hasTable('jetsgo_charter_settings'))Schema::create('jetsgo_charter_settings',function(Blueprint $t){$t->string('key')->primary();$t->text('value');$t->timestamps();});
        if(!Schema::hasTable('jetsgo_charter_profiles'))Schema::create('jetsgo_charter_profiles',function(Blueprint $t){$t->string('icao',4)->primary();$t->unsignedInteger('range_nm');$t->unsignedInteger('cruise_kts');$t->unsignedInteger('takeoff_m')->nullable();$t->unsignedInteger('landing_m')->nullable();$t->unsignedInteger('width_m')->nullable();$t->text('notes')->nullable();$t->unsignedBigInteger('updated_by');$t->timestamps();});
        if(!Schema::hasTable('jetsgo_charter_audit'))Schema::create('jetsgo_charter_audit',function(Blueprint $t){$t->bigIncrements('id');$t->unsignedBigInteger('user_id');$t->string('action',50);$t->string('subject',80);$t->longText('before_json')->nullable();$t->longText('after_json')->nullable();$t->timestamps();});
    }
    public function policy():array
    {
        $base=require __DIR__.'/../Config/config.php';$keys=['range_margin','range_route_factor','active_target','stale_hours'];$out=[];
        foreach($keys as $key)$out[$key]=config('opensimcharter.'.$key,$base[$key]);
        if($this->saved===null)$this->saved=$this->ready()?(json_decode(DB::table('jetsgo_charter_settings')->where('key','policy')->value('value')?:'{}',true)?:[]):[];
        return array_replace($out,$this->saved);
    }
    public function overrides():array
    {
        if($this->profiles===null)$this->profiles=$this->ready()?DB::table('jetsgo_charter_profiles')->get()->keyBy('icao')->map(fn($r)=>(array)$r)->all():[];
        return $this->profiles;
    }
    public function range(string $type,?array $fallback):?array
    {
        $r=$this->overrides()[$type]??null;return $r?['range_nm'=>$r['range_nm'],'cruise_kts'=>$r['cruise_kts']]:$fallback;
    }
    public function runway(string $type,?array $fallback):?array
    {
        $r=$this->overrides()[$type]??null;return $r&&$r['takeoff_m']!==null?['takeoff_m'=>$r['takeoff_m'],'landing_m'=>$r['landing_m'],'width_m'=>$r['width_m']]:$fallback;
    }
    public function audit(int $actor,string $action,string $subject,$before,$after):void
    {
        DB::table('jetsgo_charter_audit')->insert(['user_id'=>$actor,'action'=>$action,'subject'=>$subject,'before_json'=>$before===null?null:json_encode($before,JSON_THROW_ON_ERROR),'after_json'=>$after===null?null:json_encode($after,JSON_THROW_ON_ERROR),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
    }
    public function savePolicy(int $actor,array $input):void
    {
        $v=\Illuminate\Support\Facades\Validator::make($input,['range_margin'=>'required|numeric|min:0.1|max:0.5','range_route_factor'=>'required|numeric|min:1.05|max:1.5','active_target'=>'required|integer|min:0|max:40','stale_hours'=>'required|integer|min:6|max:720'])->validate();
        DB::transaction(function()use($actor,$v){$before=DB::table('jetsgo_charter_settings')->where('key','policy')->lockForUpdate()->value('value');DB::table('jetsgo_charter_settings')->updateOrInsert(['key'=>'policy'],['value'=>json_encode($v),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);$this->audit($actor,'policy.saved','board',$before?json_decode($before,true):null,$v);});$this->saved=null;
    }
    public function saveProfile(int $actor,string $icao,array $input):void
    {
        if(!preg_match('/^[A-Z0-9]{3,4}$/',$icao))throw ValidationException::withMessages(['icao'=>'Use a three or four character ICAO aircraft type.']);
        $v=\Illuminate\Support\Facades\Validator::make($input,['range_nm'=>'required|integer|min:50|max:12000','cruise_kts'=>'required|integer|min:50|max:600','takeoff_m'=>'nullable|required_with:landing_m,width_m|integer|min:200|max:6000','landing_m'=>'nullable|required_with:takeoff_m,width_m|integer|min:200|max:6000','width_m'=>'nullable|required_with:takeoff_m,landing_m|integer|min:8|max:100','notes'=>'nullable|string|max:2000'])->validate();
        foreach(['takeoff_m','landing_m','width_m','notes'] as $key)$v[$key]=$v[$key]??null;
        DB::transaction(function()use($actor,$icao,$v){$old=DB::table('jetsgo_charter_profiles')->where('icao',$icao)->lockForUpdate()->first();DB::table('jetsgo_charter_profiles')->updateOrInsert(['icao'=>$icao],$v+['updated_by'=>$actor,'created_at'=>$old?->created_at??now('UTC'),'updated_at'=>now('UTC')]);$this->audit($actor,'profile.saved',$icao,$old,$v);});$this->profiles=null;
    }
    public function resetProfile(int $actor,string $icao):void
    {
        DB::transaction(function()use($actor,$icao){$old=DB::table('jetsgo_charter_profiles')->where('icao',$icao)->lockForUpdate()->first();if(!$old)return;$this->audit($actor,'profile.reset',$icao,$old,null);DB::table('jetsgo_charter_profiles')->where('icao',$icao)->delete();});$this->profiles=null;
    }
}
