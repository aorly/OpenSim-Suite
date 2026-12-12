<?php
use Modules\OpenSimCore\Services\{CronMonitor,SuiteRelease,PatchInstaller};

(function () {
    $now = time();
    verify(CronMonitor::status([],3,$now)==='Not observed','No false success');
    foreach (['failure'=>'Failed','started'=>'Running','success'=>'Succeeded','skipped'=>'Skipped'] as $event=>$label) {
        verify(CronMonitor::status(['outcome'=>$event,$event=>$now],3,$now)===$label,'Cron '.$event);
    }
    verify(CronMonitor::status(['outcome'=>'success','success'=>$now-86401],3,$now)==='Overdue','Day-old heartbeat');
    verify(CronMonitor::status(['outcome'=>'success','success'=>$now+3600],3,$now)==='Clock error','Invalid time');
    $reject = static function (callable $fn) {
        try { $fn(); } catch (RuntimeException $error) { return; }
        throw new LogicException('Unsafe patch accepted');
    };
    $asset = ['name'=>'OpenSim-Suite.zip','size'=>100,'digest'=>'sha256:'.str_repeat('a',64),
        'browser_download_url'=>'https://github.com/aorly/OpenSim-Suite/releases/download/v0.1.1/OpenSim-Suite.zip'];
    $release = ['tag_name'=>'v0.1.1','prerelease'=>false,'draft'=>false,'assets'=>[$asset]];
    verify(SuiteRelease::asset($release)['version']==='0.1.1','Release metadata');
    $reject(fn()=>SuiteRelease::asset(['prerelease'=>true]+$release));
    foreach (['digest','browser_download_url'] as $field) {
        $reject(fn()=>SuiteRelease::asset(['assets'=>[[$field=>'invalid']+$asset]]+$release));
    }
    if (!class_exists(ZipArchive::class)) {
        echo "SKIP installer requires PHP ZIP.\n";
        return;
    }
    $dir = sys_get_temp_dir().'/os-patch-'.bin2hex(random_bytes(6));
    $modules = $dir.'/modules';
    $root = $modules.'/OpenSimCore';
    $zip = $dir.'/test.zip';
    $installer = new PatchInstaller;
    $files = static function ($version,$code,$schema=1) {
        $data = ['module.json'=>'{"name":"OpenSimCore"}',
            'Config/catalogue.json'=>json_encode(['version'=>$version,'target'=>'stock','modules'=>[['module'=>'OpenSimExtra']]]),
            'Services/Demo.php'=>"<?php return $code;",'Database/migrations/sample.php'=>"<?php return $schema;"];
        $data['opensim-package.json']=json_encode(['version'=>$version,'files'=>array_map(fn($v)=>hash('sha256',$v),$data)]);
        return $data;
    };
    $write = static function ($data) use ($zip) {
        $archive = new ZipArchive;
        $archive->open($zip,ZipArchive::CREATE|ZipArchive::OVERWRITE);
        foreach ($data as $name=>$body) $archive->addFromString('OpenSimCore/'.$name,$body);
        $archive->close();
        return hash_file('sha256',$zip);
    };
    $apply = fn($sha)=>$installer->apply($zip,$sha,'0.1.1',$modules,$dir);
    try {
        $base=$files('0.1.0',1);
        foreach ($base as $name=>$body) {
            app('files')->ensureDirectoryExists(dirname($root.'/'.$name));
            file_put_contents($root.'/'.$name,$body);
        }
        $reject(fn()=>$apply($write($files('0.1.1',2,2))));
        $reject(fn()=>$apply($write($files('0.1.1',2)+['../outside.php'=>'bad'])));
        $sha=$write($files('0.1.1',2));
        $reject(fn()=>$apply(str_repeat('b',64)));
        $demo='/Services/Demo.php';
        file_put_contents($root.$demo,'custom');
        $reject(fn()=>$apply($sha));
        verify(file_get_contents($root.$demo)==='custom','Retain edits');
        file_put_contents($root.$demo,'<?php return 1;');
        $backup=$apply($sha);
        verify(file_get_contents($dir.'/'.$backup.'/OpenSimCore'.$demo)==='<?php return 1;','Backup');
        verify(file_get_contents($root.$demo)==='<?php return 2;' && !is_dir($modules.'/OpenSimExtra'),'Patch installed modules only');
        $digest=hash_file('sha256',$dir.'/'.$backup.'/restore.json');
        $restore=fn()=>$installer->restore($modules,$dir,$backup,$digest,'0.1.1');
        $reject(fn()=>$installer->restore($modules,$dir,'../'.$backup,$digest,'0.1.1'));
        $reject(fn()=>$installer->restore($modules,$dir,$backup,str_repeat('0',64),'0.1.1'));
        file_put_contents($root.$demo,'custom');
        $reject($restore);
        verify(file_get_contents($root.$demo)==='custom','Rollback preserves later edits');
        file_put_contents($root.$demo,'<?php return 2;');
        verify($restore()==='0.1.0','Restore last version');
        foreach($base as $file=>$expected) verify(file_get_contents($root.'/'.$file)===$expected,'Restored '.$file);
        $reject($restore);
    } finally {
        app('files')->deleteDirectory($dir);
    }
    echo "PASS cron health, release checks, ZIP validation, managed patch, backup and rollback.\n";
})();
