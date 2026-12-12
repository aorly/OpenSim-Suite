<?php
use Modules\OpenSimThemes\Services\Library;
use Illuminate\Validation\ValidationException;

(function () {
    $root=sys_get_temp_dir().'/horizon-'.bin2hex(random_bytes(6));
    $library=new Library($root);
    $reject=static function(callable $fn) {
        try { $fn(); } catch (ValidationException $e) { return; }
        throw new LogicException('Expected invalid theme to be rejected');
    };
    try {
        verify($library->active()===Library::DEFAULTS,'Default theme style');
        $reject(fn()=>$library->install('../seven'));
        foreach (['primary'=>'#ffffff','action'=>'#ffff00','accent'=>'red;display:none','density'=>'tiny','radius'=>120] as $field=>$value) {
            $reject(fn()=>$library->validate([$field=>$value]+Library::DEFAULTS));
        }
        $custom=['name'=>'Northern','radius'=>2]+Library::DEFAULTS;
        $library->change('save','',$custom);
        $key=array_key_first($library->state()['custom']);
        verify($library->active()===Library::DEFAULTS,'Creating a style must not activate it');
        $library->change('select',$key);
        verify($library->active()['radius']===2,'Select saved style');
        $reject(fn()=>$library->change('remove',$key));
        $reject(fn()=>$library->change('remove','indigo'));
        $library->change('select','spruce');
        $library->change('remove',$key);
        verify(!$library->state()['custom'],'Remove inactive style');
        $nav=new \Modules\OpenSimThemes\Services\Navigation($root);
        $save=fn($values)=>$nav->save(\Illuminate\Http\Request::create('/','POST',$values));
        $save(['operation'=>'brand','brand'=>'Sample Air','layout'=>'top']);
        $reject(fn()=>$save(['operation'=>'brand','layout'=>'invalid']));
        $shortcut=['key'=>'custom-test','label'=>'Logbook','audience'=>'pilot','url'=>'/pireps'];
        $menu=['operation'=>'menu','complete'=>'yes'];
        foreach (['javascript:alert(1)','//example.com','/\\example.com','http://example.com','https://user@example.com'] as $bad) {
            $reject(fn()=>$save($menu+['links'=>[['url'=>$bad]+$shortcut]]));
        }
        $save($menu+['links'=>[$shortcut,['key'=>'flights','hide'=>1],['key'=>'dashboard','label'=>'Home']]]);
        $state=$nav->state();
        verify($state['layout']==='top' && $state['brand']==='Sample Air','Menu preserves branding');
        verify(array_keys($state['items'])===['custom-test','flights','dashboard'] && $state['items']['flights']['hide'],'Menu order and visibility');
        $save(['operation'=>'reset']);
        verify(!$nav->state()['items'] && $nav->state()['layout']==='top','Reset menu only');
        $dir=__DIR__.'/../modules/OpenSimThemes/Resources/themes/horizon';
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS)) as $file) {
            if (str_ends_with($file,'.blade.php')) token_get_all(app('blade.compiler')->compileString(file_get_contents($file)),TOKEN_PARSE);
        }
        $picker=file_get_contents($dir.'/flights/simbrief_aircraft.blade.php');
        $partial=substr($picker,strpos($picker,'@php('));
        $partial=substr($partial,0,strpos($partial,'@endsection'));
        $flight=(object)['id'=>'test','ident'=>'OS01','dpt_airport_id'=>'EGLL','arr_airport_id'=>'EGCC'];
        $aircrafts=collect([
            (object)['id'=>10,'icao'=>'A320','registration'=>'AWAY','airport_id'=>'EGCC','name'=>'Airbus'],
            (object)['id'=>11,'icao'=>'B738','registration'=>'LOCAL','airport_id'=>'EGLL','name'=>'Boeing'],
        ]);
        $html=Illuminate\Support\Facades\Blade::render($partial,compact('flight','aircrafts'));
        verify(str_contains($html,'LOCAL') && strpos($html,'LOCAL')<strpos($html,'AWAY')
            && substr_count($html,'name="aircraft_id"')===2,'SimBrief preserves supplied aircraft and sorts local first');
        $request=app('request');
        $previous=$request->getRouteResolver();
        try {
            $route=(new Illuminate\Routing\Route('GET','simbrief/{id}',fn()=>null))->name('frontend.simbrief.briefing');
            $request->setRouteResolver(fn()=>$route);
            $simbrief=(object)['xml'=>simplexml_load_string('<ofp><params><units>kg</units></params><fuel><plan_ramp>4500</plan_ramp><reserve>0</reserve></fuel><general><route>DCT ABC</route></general><weather><orig_metar>EGLL SAMPLE</orig_metar></weather></ofp>')];
            $preview=Illuminate\Support\Facades\Blade::render(file_get_contents($dir.'/horizon-plan.blade.php'),compact('simbrief'));
            verify(str_contains($preview,'4,500 kg') && str_contains($preview,'0 kg') && str_contains($preview,'EGLL SAMPLE')
                && str_contains($preview,'DCT ABC') && !str_contains($preview,'Trip fuel'),'Saved OFP uses supplied figures only');
        } finally {
            $request->setRouteResolver($previous);
        }
        echo "PASS Horizon views, colour contrast, path guard, style selection and removal.\n";
    } finally {
        if (is_dir($root)) app('files')->deleteDirectory($root);
    }
})();
