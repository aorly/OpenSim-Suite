<?php
use Illuminate\Support\Facades\{DB,Schema,Auth,Route};
use Modules\OpenSimAtlas\Services\PassportService;
use Modules\OpenSimLogbook\Http\Controllers\PilotLogbookController;
use Modules\OpenSimCore\Services\CapabilityRegistry;
$app->instance('env','testing');
Schema::table('users',function($t){$t->integer('state')->default(1);});
Schema::table('pireps',function($t){$t->float('distance')->nullable();$t->float('fuel_used')->nullable();$t->integer('aircraft_id')->nullable();$t->string('route_code')->nullable();$t->timestamps();});
Schema::create('aircraft',function($t){$t->increments('id');$t->string('icao');$t->string('registration');$t->softDeletes();});
Schema::create('airports',function($t){$t->string('id')->primary();$t->string('name');$t->string('country');$t->float('lat');$t->float('lon');$t->softDeletes();});
Schema::create('flights',function($t){$t->string('id')->primary();$t->string('arr_airport_id');$t->boolean('active')->default(true);$t->boolean('visible')->default(true);$t->date('start_date')->nullable();$t->date('end_date')->nullable();$t->integer('days')->default(0);$t->softDeletes();});
foreach(['EGLL'=>'GB','LFPG'=>'FR','LPPT'=>'PT','EDDF'=>'DE'] as $icao=>$country){
    DB::table('airports')->insert(['id'=>$icao,'country'=>$country,'name'=>$icao,'lat'=>50,'lon'=>0]);
}
DB::table('flights')->insert(['id'=>'published','arr_airport_id'=>'LPPT']);
DB::table('flights')->insert(['id'=>'hidden','arr_airport_id'=>'EDDF','visible'=>false]);
DB::table('pireps')->where('id','fixture-report')->update(['submitted_at'=>now(),'created_at'=>now(),'flight_time'=>90,'landing_rate'=>null]);
DB::table('pireps')->insert(['id'=>'not-earned','user_id'=>1,'state'=>App\Models\Enums\PirepState::REJECTED,'flight_number'=>'999','dpt_airport_id'=>'EGLL','arr_airport_id'=>'EDDF']);
Route::get('/airports/{id}',fn()=>null)->name('frontend.airports.show');
Route::get('/flights/search',fn()=>null)->name('frontend.flights.search');
Route::get('/flights',fn()=>null)->name('frontend.flights.index');
Route::get('/pireps/{id}',fn()=>null)->name('frontend.pireps.show');
$app['router']->getRoutes()->refreshNameLookups();
Auth::setUser($host);
$passport=PassportService::getPassportData($host);
verify($passport['airports_visited_count']===2 && $passport['visited_countries_count']===2,'Rejected PIREP cannot earn a stamp');
verify(array_column($passport['recommended_destinations'],'code')===['PT'],'Recommendation must have a published operating flight');
DB::table('pireps')->where('id','not-earned')->update(['submitted_at'=>now(),'flight_time'=>200]);
$statsRequest=Illuminate\Http\Request::create('/opensim/statistics','GET',['days'=>7]);
$statsRequest->setUserResolver(fn()=>$host);
$stats=app(Modules\OpenSimThemes\Http\Controllers\PilotLifeController::class)->statistics($statsRequest)->getData();
verify(count($stats['series'])===7 && array_sum($stats['series'])===1 && $stats['personal']===1
    && $stats['position']===1 && (int)$stats['totals']->minutes===90,'Airline totals and pilot standings use accepted reports only');
DB::table('pireps')->where('id','not-earned')->update(['submitted_at'=>null,'flight_time'=>null]);
$logRequest=Illuminate\Http\Request::create('/logbook');
$history=(new PilotLogbookController)->index($logRequest,app(CapabilityRegistry::class))->getData();
verify($history['flights']->total()===1 && $history['career']['hours_formatted']==='1h 30m','Logbook totals match accepted history');
verify(array_sum($history['monthlyStats']['flights'])===1 && array_sum($history['monthlyStats']['hours'])===1.5,'UTC activity counts only the accepted flight');
verify($history['flightPoints']===null && count($history['heatmapData']['routes'])===1,'Optional points and zero-meridian routes');
try{(new PilotLogbookController)->index(Illuminate\Http\Request::create('/logbook?user_id=2'),app(CapabilityRegistry::class));throw new LogicException('Other logbook disclosed');}
catch(Symfony\Component\HttpKernel\Exception\HttpException $e){verify($e->getStatusCode()===403,'Other logbook denied');}

$passportHtml=view('pilotpassport::history',$passport+['is_viewing_other'=>false])->render();
verify(str_contains($passportHtml,'Portugal') && str_contains($passportHtml,'Open your logbook'),'Passport content renders and links to logbook');
$historyHtml=view('pilotlogbook::history',$history)->render();
verify(str_contains($historyHtml,'1h 30m') && str_contains($historyHtml,'/pireps/fixture-report') && !str_contains($historyHtml,'>Points<'),'Logbook content renders without points provider');
