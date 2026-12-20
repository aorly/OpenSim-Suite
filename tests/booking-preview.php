<?php
// Run from the isolated stock phpVMS suite_test demo root with its demo pilot and aircraft.
// No external requests. Every reservation, quote and ledger movement is rolled back.
if (PHP_SAPI !== 'cli') exit;
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (DB::connection()->getDatabaseName() !== 'suite_test' || !in_array(config('database.connections.mysql.host'),['localhost','127.0.0.1'],true)) {
    throw new RuntimeException('Only the local suite_test fixture is supported.');
}
function checkBooking($condition,string $message):void {
    if (!$condition) throw new RuntimeException($message);
}
DB::beginTransaction();
try {
Illuminate\Support\Facades\Http::preventStrayRequests();
config(['opensimacars.discord.enabled'=>false,'opensimacars.traces.disk'=>'simulation']);
Storage::fake('simulation');
$u=App\Models\User::findOrFail(14);
$prefix='/'.trim(config('opensimacars.api_prefix','api/v1/acars'),'/').'/';
$call=function($method,$path,$data=[],$auth=true)use($app,$u,$prefix){
    $request=Illuminate\Http\Request::create($prefix.$path,$method,$data,[],[],['HTTP_ACCEPT'=>'application/json']+($auth?['HTTP_X_API_KEY'=>$u->api_key]:[]));
    $app->instance('request',$request);
    $res=$app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);
    $json=json_decode($res->getContent(),true);
    checkBooking($auth ? $res->isSuccessful() : $res->status()===401, "$method $path returned ".$res->status());
    echo "\n";
    return $json;
};

DB::table('bids')->where('user_id',$u->id)->delete();
DB::table('event_challenges')->where('id',1)->update(['start_date'=>now()->subDay(),'end_date'=>now()->addDay()]);
DB::table('event_legs')->where('event_id',1)->update(['dpt_airport_id'=>'KJFK','arr_airport_id'=>'KAUS']);
DB::table('charter_requests')->where('id',1)->update(['aircraft_id'=>6,'expires_at'=>now()->addDay()]);
$currency=setting('units.currency','USD');
foreach([$u,$u->airline] as $entity){
    $j=$entity->journal()->value('id')??DB::table('journals')->insertGetId(['currency'=>$currency,'morphed_type'=>get_class($entity),'morphed_id'=>$entity->id]);
    if($entity===$u)DB::table('journal_transactions')->insert(['id'=>(string)Illuminate\Support\Str::uuid(),'journal_id'=>$j,'currency'=>$currency,'credit'=>500000000,'post_date'=>now()->subDay()]);
}

$call('GET','booking/options',['mode'=>'schedule'],false);
DB::table('flights')->where('id','DemoFlight000001')->update(['flight_time'=>60]);
foreach ([90,89] as $minutes) {
    $data=$call('GET','booking/options',['mode'=>'schedule','minutes'=>$minutes,'allowance'=>30,'q'=>'Austin']);
    checkBooking(in_array('DemoFlight000001',array_column($data['items'],'id'))===($minutes===90),'Time allowance');
}
$airports=$call('GET','booking/airports',['q'=>'LPPR']);
checkBooking($airports['results'][0]['id']==='LPPR','Worldwide airports');
foreach(['schedule','free','missions','journeys'] as $mode){
DB::beginTransaction();
try{
echo "$mode ";
if($mode==='journeys')$call('POST','booking/join',['id'=>'1']);
$data=['mode'=>$mode,'id'=>match($mode){'schedule'=>'DemoFlight000001','free'=>'free',default=>'1'},'request_key'=>(string)Illuminate\Support\Str::uuid(),'aircraft_id'=>6];
if($mode==='free')$data+=['dpt_airport_id'=>'KJFK','arr_airport_id'=>'LPPR','alt_airport_id'=>'LPPT','flight_type'=>'C'];
$r=$call('POST','booking/reserve',$data);
checkBooking(isset($r['bid_id']),'Missing bid');
$retry=$call('POST','booking/reserve',$data);
$active=$call('GET','dispatch/active');
checkBooking($retry===$r && $active['dispatch']['flight_id']===$r['flight_id'] && $active['dispatch']['aircraft']['id']===6 && DB::table('bids')->where('user_id',14)->count()===1,'Retry and dispatch');
if(in_array($mode,['schedule','free'])){
 $flight=App\Models\Flight::findOrFail($r['flight_id']);
 $start=$call('POST','flights/start',['flight_id'=>$flight->id,'aircraft_id'=>6,'dpt_airport_id'=>$flight->dpt_airport_id,'arr_airport_id'=>$flight->arr_airport_id]);
 $id=$start['pirep_id'];
 $pos=$call('POST',"flights/$id/position",['phase'=>'climb','lat'=>40.6,'lon'=>-73.8,'fuel_kg'=>2300,'ias_kt'=>215,'altitude_msl_ft'=>3500]);
 checkBooking($pos['ok'],'Position');
 if($mode==='free'){
  $result=$call('POST',"flights/$id/cancel");
  checkBooking($result['ok'],'Cancel');
 }else{
  $data=['summary'=>['flight_time_sec'=>2400,'distance_nm'=>190,'fuel_used_kg'=>810],'phase_traces'=>['recording_schema'=>2,'columns'=>['t_ms','lat','lon','gs_kt','ias_kt','altitude_msl_ft','altitude_agl_ft','vs_fpm','pitch_deg','bank_deg','gear_down','flaps_index'],'whole_flight'=>['started_at'=>now()->toIso8601String(),'samples'=>[[0,40.6,-73.8,201,215,3500,3400,400,2,0,0,0],[1000,40.61,-73.81,201,215,3505,3405,400,2,0,0,0]]]],'landing_metrics'=>['touchdown_vs_fpm'=>-136],'rule_events'=>[]];
  $result=$call('POST',"flights/$id/finish",$data);
  checkBooking($result['trace_stored'] && $result['pirep_id']===$id,'Finish');
  $t=Modules\OpenSimAcars\Models\AcarsFlightTelemetry::where('pirep_id',$id)->firstOrFail();
  checkBooking($t->landing_metrics['touchdown_vs_fpm']==-136 && Storage::disk('simulation')->exists($t->trace_path),'Saved debrief');
 }
}
echo "passed\n";
}finally{DB::rollBack();}
}
DB::table('jetsgo_transfer_settings')->where('key','policy')->update(['value'=>json_encode(['enabled'=>true,'pricing_mode'=>'fixed','fixed_amount_minor'=>1250])]);
foreach(['transfer','jumpseat'] as $kind){
$data=['kind'=>$kind,'destination'=>$kind==='jumpseat'?'LPPR':'KJFK','aircraft_id'=>5];
$q=$call('POST','booking/quote',$data);
checkBooking(isset($q['quote_id'],$q['price'],$q['expires_at']),'Quote fields');
checkBooking($u->fresh()->curr_airport_id==='KJFK','Quote moved the pilot');
$before=DB::table('journal_transactions')->count();
for($i=0;$i<2;$i++){
$r=$call('POST','booking/confirm',['kind'=>$kind,'quote_id'=>$q['quote_id']]);
checkBooking($r['confirmed'] && App\Models\Aircraft::find(5)->airport_id==='KJFK'
    && $u->fresh()->curr_airport_id===$data['destination']
    && DB::table('journal_transactions')->count()===$before+2,'One movement and one debit/credit pair');
}
}
echo "Booking and travel checks passed.\n";
} finally {
    DB::rollBack();
}
if ($mode==='schedule') {
    DB::beginTransaction();
    try {
        $fleet=App\Models\Aircraft::findOrFail(6)->subfleet;
        $fleet->fares()->detach();
        $layout=fn()=>$call('GET','dispatch/active')['dispatch']['aircraft']['cabin_layout'];
        checkBooking($layout()===null,'Missing cabin configuration');
        $attach=function($code,$name,$type,$capacity,$override=null)use($fleet){
            $fare=App\Models\Fare::create(compact('code','name','type','capacity')+['active'=>true,'price'=>10,'cost'=>1]);
            $fleet->fares()->attach($fare->id,['capacity'=>$override]);
        };
        $attach('FRT','Freight',1,2000);
        checkBooking($layout()['cargo_only']===true,'Cargo-only layout');
        $attach('ECO','Economy',0,160,135);
        $attach('BUS','Executive',0,12);
        $attach('FST','First',0,8,0);
        checkBooking($layout()===['source'=>'subfleet','classes'=>[['name'=>'Economy','seats'=>135],['name'=>'Business','seats'=>12]],'cargo_only'=>false],'Cabin class and seat overrides');
        echo "Cabin layout passed\n";
    } finally { DB::rollBack(); }
}
