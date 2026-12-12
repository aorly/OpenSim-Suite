<?php
namespace Modules\OpenSimCore\Services;

use RuntimeException;
use ZipArchive;

/** Apply verified, code-only packages. Never extract archive paths into the application. */
final class PatchInstaller
{
    private const MANIFEST = 'opensim-package.json';

    public function apply(string $zip, string $sha, string $version, string $modules, string $storage): string
    {
        if (!hash_equals($sha,hash_file('sha256',$zip))) throw new RuntimeException('Archive checksum mismatch.');
        $archive = new ZipArchive;
        if ($archive->open($zip, ZipArchive::RDONLY) !== true) throw new RuntimeException('Invalid ZIP.');
        $files = [];
        $size = 0;
        try {
            if ($archive->numFiles > 1500) throw new RuntimeException('Unexpected archive size.');
            for ($i=0; $i<$archive->numFiles; $i++) {
                $stat = $archive->statIndex($i);
                $name = $stat['name'];
                $size += $stat['size'];
                if ($size > 33554432 || isset($files[$name]) || str_contains($name,'..') ||
                    !preg_match('~^OpenSim[A-Za-z]+/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+\.(php|json)$~D',$name)) {
                    throw new RuntimeException('Unexpected archive entry.');
                }
                $body = $archive->getFromIndex($i);
                if ($body === false || strlen($body)!==$stat['size']) throw new RuntimeException('Incomplete entry.');
                $files[$name] = $body;
            }
        } finally {
            $archive->close();
        }

        $catalogue = json_decode(file_get_contents($modules.'/OpenSimCore/Config/catalogue.json'),true,32,JSON_THROW_ON_ERROR);
        $current = $catalogue['version'];
        if (!preg_match('/^\d+\.\d+\.\d+$/D',$version) || !version_compare($version,$current,'>') ||
            array_slice(explode('.',$current),0,2)!==array_slice(explode('.',$version),0,2)) {
            throw new RuntimeException('Only newer patches on the installed release line are supported.');
        }
        $incoming = json_decode($files['OpenSimCore/Config/catalogue.json'] ?? '{}',true,32,JSON_THROW_ON_ERROR);
        if (($incoming['version']??null)!==$version || ($incoming['target']??null)!==$catalogue['target']) {
            throw new RuntimeException('Release version or host requirements changed.');
        }
        $changes = [];
        $backups = [];
        $known = array_merge(['OpenSimCore'],array_column($catalogue['modules'],'module'));
        foreach ($known as $module) {
            if (!preg_match('/^OpenSim[A-Za-z]+$/D',$module)) throw new RuntimeException('Invalid module name.');
            $root = $modules.'/'.$module;
            if (is_link($root)) throw new RuntimeException('Linked modules require manual updates.');
            if (!is_dir($root)) {
                if ($module==='OpenSimCore') throw new RuntimeException('Core missing.');
                continue;
            }
            $manifest = $module.'/'.self::MANIFEST;
            if (!is_file($modules.'/'.$manifest) || is_link($modules.'/'.$manifest) || !isset($files[$manifest])) {
                throw new RuntimeException('Install the complete managed package before using automatic updates.');
            }
            $before = file_get_contents($modules.'/'.$manifest);
            $old = json_decode($before,true,16,JSON_THROW_ON_ERROR);
            $new = json_decode($files[$manifest],true,16,JSON_THROW_ON_ERROR);
            if (($old['version']??null)!==$current || ($new['version']??null)!==$version ||
                !isset($old['files']['module.json'],$new['files']['module.json']) ||
                array_keys($old['files'])!==array_keys($new['files'])) {
                throw new RuntimeException('Module versions or file inventory changed. Install manually.');
            }
            $entries = array_filter(array_keys($files),fn($key)=>str_starts_with($key,$module.'/'));
            if (count($entries)!==count($old['files'])+1) throw new RuntimeException('Unexpected module contents.');
            foreach ($old['files'] as $relative=>$hash) {
                $name = $module.'/'.$relative;
                $path = $modules.'/'.$name;
                if (!isset($files[$name]) || !is_file($path) || is_link($path) ||
                    realpath($path)!==realpath($modules).DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$name)) {
                    throw new RuntimeException('Missing or linked module file.');
                }
                $content = file_get_contents($path);
                if (!hash_equals($hash,hash('sha256',$content)) ||
                    !hash_equals($new['files'][$relative],hash('sha256',$files[$name]))) {
                    throw new RuntimeException('Local edits or damaged package detected.');
                }
                if ($content===$files[$name]) continue;
                if (preg_match('~(^|/)(Database|Providers|Routes)/~i',$relative) || $relative==='module.json') {
                    throw new RuntimeException('Provider, schema or route changes need a manual install.');
                }
                if (str_ends_with($name,'.json')) json_decode($files[$name],true,512,JSON_THROW_ON_ERROR);
                else {
                    $php = str_ends_with($name,'.blade.php') ? app('blade.compiler')->compileString($files[$name]) : $files[$name];
                    token_get_all($php,TOKEN_PARSE);
                }
                $changes[$name] = $files[$name];
                $backups[$name] = $content;
            }
            $changes[$manifest] = $files[$manifest];
            $backups[$manifest] = $before;
        }
        $backup = $storage.'/backup-'.date('Ymd-His').'-'.bin2hex(random_bytes(5));
        foreach ($backups as $name=>$content) {
            $path = $backup.'/'.$name;
            if (!is_dir(dirname($path))) app('files')->ensureDirectoryExists(dirname($path),0700);
            if (file_put_contents($path,$content)!==strlen($content) || !is_writable(dirname($modules.'/'.$name))) {
                throw new RuntimeException('Backup or write access failed.');
            }
        }
        $receipt=['before'=>$current,'after'=>$version,'files'=>[]];
        foreach ($changes as $name=>$body) {
            $receipt['files'][$name]=[hash('sha256',$backups[$name]),hash('sha256',$body)];
        }
        $json=json_encode($receipt,JSON_THROW_ON_ERROR);
        if (file_put_contents($backup.'/restore.json',$json)!==strlen($json)) {
            throw new RuntimeException('Cannot write rollback receipt.');
        }
        $this->commit($modules,$changes,$backups);
        return basename($backup);
    }

    public function restore(string $modules,string $storage,string $backup,string $digest,string $current): string
    {
        if (!preg_match('/^backup-\d{8}-\d{6}-[a-f0-9]{10}$/D',$backup)) throw new RuntimeException('Invalid backup.');
        $root=$storage.'/'.$backup;
        if (is_link($root) || !is_dir($root)) throw new RuntimeException('Missing backup.');
        $json=file_get_contents($root.'/restore.json');
        if (!$json || !hash_equals($digest,hash('sha256',$json))) throw new RuntimeException('Backup receipt mismatch.');
        $receipt=json_decode($json,true,16,JSON_THROW_ON_ERROR);
        if ($receipt['after']!==$current || empty($receipt['files']['OpenSimCore/Config/catalogue.json'])) {
            throw new RuntimeException('Backup does not match installed release.');
        }
        $changes=$backups=[];
        foreach ($receipt['files'] as $name=>[$before,$after]) {
            if (str_contains($name,'..') || !preg_match('~^OpenSim[A-Za-z]+/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+\.(php|json)$~D',$name)) {
                throw new RuntimeException('Unknown restore path.');
            }
            foreach ([$root,$modules] as $base) {
                $path=$base.'/'.$name;
                if (!is_file($path) || is_link($path) || realpath($path)!==realpath($base).DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$name)) {
                    throw new RuntimeException('Restore file missing or linked.');
                }
            }
            $changes[$name]=file_get_contents($root.'/'.$name);
            $backups[$name]=file_get_contents($modules.'/'.$name);
            if (!hash_equals($before,hash('sha256',$changes[$name])) || !hash_equals($after,hash('sha256',$backups[$name]))) {
                throw new RuntimeException('Backup damaged or installed files changed.');
            }
        }
        $this->commit($modules,$changes,$backups);
        return $receipt['before'];
    }

    private function commit(string $modules,array $changes,array $backups): void
    {
        $written = [];
        try {
            foreach ($changes as $name=>$content) {
                $path = $modules.'/'.$name;
                if (file_get_contents($path)!==$backups[$name]) throw new RuntimeException('File changed during installation.');
                $written[] = $name;
                $this->replace($path,$content);
            }
            foreach ($changes as $name=>$_) {
                if (!str_ends_with($name,'.blade.php')) continue;
                $compiled = app('blade.compiler')->getCompiledPath(realpath($modules.'/'.$name));
                if (is_file($compiled)) unlink($compiled);
            }
        } catch (\Throwable $e) {
            $failed = false;
            foreach (array_reverse($written) as $name) {
                try { $this->replace($modules.'/'.$name,$backups[$name]); }
                catch (\Throwable $rollback) { $failed = true; report($rollback); }
            }
            throw new RuntimeException($failed ? 'Restore the backup manually.' : 'Update reverted.',0,$e);
        }
    }

    private function replace(string $path,string $content): void
    {
        $temp = tempnam(dirname($path),'.os-');
        try {
            if (!$temp || file_put_contents($temp,$content)!==strlen($content) ||
                !chmod($temp,fileperms($path)&0777) || !rename($temp,$path)) {
                throw new RuntimeException('File replacement failed.');
            }
            if (function_exists('opcache_invalidate')) @opcache_invalidate($path,true);
        } finally {
            if ($temp && is_file($temp)) unlink($temp);
        }
    }
}
