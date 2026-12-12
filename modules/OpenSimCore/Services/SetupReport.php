<?php
namespace Modules\OpenSimCore\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Yaml\Yaml;

final class SetupReport
{
    public function inspect(): array
    {
        $catalogue=json_decode(file_get_contents(__DIR__.'/../Config/catalogue.json'),true,32,JSON_THROW_ON_ERROR);
        $host=is_file(config_path('version.yml')) ? Yaml::parseFile(config_path('version.yml'))['current']??[] : [];
        $version=implode('.',[$host['major']??'?', $host['minor']??'?', $host['patch']??'?']);
        $checks=[
            'phpVMS '.$version.' · tested target '.$catalogue['target']['phpvms']=>$version===$catalogue['target']['phpvms'] && empty($host['prerelease']),
            'PHP '.PHP_VERSION.' · requires '.$catalogue['target']['php']=>PHP_VERSION_ID>=80100,
            'Stock users, settings and reports'=>Schema::hasTable('users') && Schema::hasTable('settings') && Schema::hasTable('pireps'),
            'Application storage writable'=>is_writable(storage_path('app')),
        ];
        $root=config('modules.paths.modules',base_path('modules'));
        $ran=Schema::hasTable('migrations') ? DB::table('migrations')->pluck('migration')->all() : [];
        $rows=[]; $paths=[]; $pending=[]; $managed=true;
        $entries=(new DependencyHealth)->inspect($catalogue,fn($name)=>app('modules')->find($name));
        array_unshift($entries,['module'=>'OpenSimCore','installed'=>true,'enabled'=>true,'missing_dependencies'=>[]]);
        foreach ($entries as $entry) {
            $name=$entry['module'];
            $dir=$root.'/'.$name;
            $issues=[];
            $enabled=$entry['enabled'];
            $count=0;
            $package='Absent';
            if ($entry['installed']) {
                $manifest=$dir.'/opensim-package.json';
                $package='Unmanaged';
                if (is_file($manifest)) {
                    $meta=json_decode(file_get_contents($manifest),true);
                    $package=($meta['version']??null)===$catalogue['version'] && isset($meta['files']['module.json']) ? 'Matched' : 'Mismatch';
                    if ($package==='Matched') {
                        foreach ($meta['files'] as $file=>$digest) {
                            if (!is_string($file) || !preg_match('~^[a-zA-Z0-9_./-]+$~D',$file) || str_contains($file,'..')
                                || !is_file($dir.'/'.$file) || hash_file('sha256',$dir.'/'.$file)!==$digest) {
                                $package='Modified';
                                break;
                            }
                        }
                    }
                }
                if ($package!=='Matched' || !is_writable($dir)) $managed=false;
            }
            if ($enabled) {
                $issues=$entry['missing_dependencies'];
                if (isset($entry['legacy_id']) && app('modules')->find($entry['legacy_id'])?->isEnabled()) $issues[]='Legacy provider active';
                if (in_array($package,['Mismatch','Modified'],true)) $issues[]='Review package differences';
                $path=$dir.'/Database/migrations';
                foreach (glob($path.'/*.php') ?: [] as $file) {
                    if (in_array(basename($file,'.php'),$ran,true)) continue;
                    $pending[]=basename($file,'.php');
                    $paths[$name]=$path;
                    $count++;
                }
            }
            $rows[]=compact('name','enabled','package','issues','count');
        }
        $ready=!in_array(false,$checks,true) && !array_filter(array_column($rows,'issues'));
        $patches=$managed && class_exists(\ZipArchive::class) && extension_loaded('openssl');
        return compact('checks','rows','ready','paths','pending','patches');
    }
}
