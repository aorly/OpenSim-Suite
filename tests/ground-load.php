<?php
use Illuminate\Support\Facades\{DB,Schema};
use Modules\OpenSimCore\Services\{PilotBookings,CapabilityRegistry};
use Modules\OpenSimStandplan\Models\AirportGate;

Schema::table('flights',function($t){
    $t->string('flight_number')->default('123');
    $t->string('dpt_airport_id')->default('EGLL');
});
Schema::create('bids',function($t){
    $t->increments('id');
    $t->integer('user_id');
    $t->string('flight_id');
    $t->integer('aircraft_id')->nullable();
});
DB::table('aircraft')->insert(['icao'=>'A320','registration'=>'TEST']);
foreach ([1,2] as $pilot) {
    DB::table('bids')->insert(['user_id'=>$pilot,'flight_id'=>'published','aircraft_id'=>1]);
}
$registry = app(CapabilityRegistry::class);
$stands = $registry->resolve('ground.gates');
$loads = $registry->resolve('dispatch.loadsheet');
$input = ['pax_count'=>100,'bag_count'=>50,'pax_weight_kg'=>84,'bag_weight_kg'=>13,'cargo_kg'=>100,'fuel_kg'=>2000,'user_id'=>2,'payload_kg'=>1];
foreach ([fn()=>$stands->assign(2,1),fn()=>$loads->plan(2,1,$input,true)] as $attempt) {
    try { $attempt(); throw new LogicException('Foreign booking accepted'); }
    catch (Illuminate\Database\Eloquent\ModelNotFoundException $expected) {}
}
AirportGate::create(['airport_id'=>'EGLL','gate_number'=>'A1','allowed_sizes'=>'narrowbody']);
$gate = AirportGate::create(['airport_id'=>'LPPT','gate_number'=>'B2','allowed_sizes'=>'widebody']);
function expectUnavailable($operation) {
    try { $operation(); throw new LogicException('Unavailable gate assigned'); }
    catch (Illuminate\Validation\ValidationException $expected) {}
}
expectUnavailable(fn()=>$stands->assign(1,1));
verify(DB::table('flight_gate_assignments')->count()===0,'Both stands required');
$gate->update(['allowed_sizes'=>'all']);
$pair = $stands->assign(1,1);
verify($pair->arr_gate_text==='B2' && $stands->assign(1,1)->id===$pair->id,'Duplicate request reuses gates');
expectUnavailable(fn()=>$stands->assign(2,2));
$preview = $loads->plan(1,1,$input,false)['manifest'];
verify($preview->payload_kg===9150 && !$loads->history(1)->count(),'Preview only');
DB::table('jetsgo_fleet_profiles')->insert(['aircraft_id'=>1,'seats'=>90]);
verify(str_contains(implode(' ', $loads->plan(1,1,$input,false)['warnings']), '90 seats'), 'Configured cabin warning');
$app->instance(CapabilityRegistry::class, new CapabilityRegistry);
verify(!str_contains(implode(' ', $loads->plan(1,1,$input,false)['warnings']), '90 seats'), 'Disabled Hangar ignored');
$app->instance(CapabilityRegistry::class, $registry);
DB::table('jetsgo_fleet_profiles')->where('aircraft_id',1)->delete();
$saved = $loads->plan(1,1,$input,true)['manifest'];
verify($saved->tow_kg===$saved->zfw_kg+2000 && $saved->zfw_kg>9150 && !$loads->history(2)->count(),'Server weights and ownership');
$bids = app(PilotBookings::class)->available(1);
$assignments = $stands->forPilot(1);
$html = view('opensimstandplan::planner',compact('bids','assignments'))->render();
verify(str_contains($html,'B2') && str_contains($html,'cargo-planner'),'Gate planner cross-link');
$html = view('opensimloadsheet::planner',['bids'=>$bids,'selected'=>1,'gates'=>$assignments,'history'=>$loads->history(1)])->render();
verify(str_contains($html,'B2') && str_contains($html,'9150'),'Gate and manifest integration');
$stands->assign(1,1,true);
verify($stands->assign(2,2)->user_id===2,'Released stand available');
DB::table('bids')->where('id',1)->update(['aircraft_id'=>null]);
verify($loads->plan(1,1,$input,true)['manifest']->tow_kg===null,'No invented reference weights');
expectUnavailable(fn()=>$stands->assign(1,1));
DB::table('bids')->where('id',2)->delete();
verify($stands->forPilot(2)->isEmpty(),'Removed bid no longer occupies a gate');
DB::table('bids')->where('id',1)->update(['aircraft_id'=>1]);
verify($stands->assign(1,1)->arr_gate_text==='B2','Stand reusable after booking removed');
verify(str_contains($saved->notes,' kg'),'Passenger cargo consignments saved');
foreach ([1,5,5000,35000] as $target) {
    $cargo = Modules\OpenSimLoadsheet\Services\CargoGeneratorService::generateFreighterManifest($target);
    verify(array_sum(array_column($cargo['items'],'weight_kg'))===$target,'Freight total matches planned weight');
}
echo "PASS gate compatibility, release, ownership, manifest calculations and cross-module views.\n";
