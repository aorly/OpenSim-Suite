<?php
namespace Modules\OpenSimCore\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class SuiteRelease
{
    private const API = 'https://api.github.com/repos/aorly/OpenSim-Suite/releases/latest';
    private const SOURCE = 'https://github.com/aorly/OpenSim-Suite/releases/download/';

    public function version(): string
    {
        return json_decode(file_get_contents(__DIR__.'/../Config/catalogue.json'),true,32,JSON_THROW_ON_ERROR)['version'];
    }

    private function folder(): string { return storage_path('app/opensim/updates'); }

    public function state(): array
    {
        $path = $this->folder().'/state.json';
        $stored = is_file($path) ? json_decode(file_get_contents($path),true,16,JSON_THROW_ON_ERROR) : [];
        return $stored + ['auto'=>false,'checked'=>null,'latest'=>null,'pending'=>null,
            'result'=>'No release check yet.','backup'=>null,'receipt'=>null,'rollback'=>false,'error'=>null];
    }

    private function save(array $state): void
    {
        app('files')->replace($this->folder().'/state.json',json_encode($state,JSON_THROW_ON_ERROR),0600);
    }

    public static function asset(array $release): array
    {
        $tag = $release['tag_name'] ?? '';
        if (!preg_match('/^v?(\d+\.\d+\.\d+)$/D',$tag,$match) || ($release['draft']??true) || ($release['prerelease']??true)) {
            throw new RuntimeException('Unexpected release channel.');
        }
        foreach ($release['assets'] ?? [] as $asset) {
            if ($asset['name']!=='OpenSim-Suite.zip') continue;
            $url = self::SOURCE.$tag.'/OpenSim-Suite.zip';
            if ($asset['browser_download_url']!==$url || !preg_match('/^sha256:([a-f0-9]{64})$/D',$asset['digest']??'',$digest)
                || ($asset['size']??0)<1 || $asset['size']>12582912) break;
            return ['version'=>$match[1],'sha'=>$digest[1],'url'=>$url];
        }
        throw new RuntimeException('Missing official suite archive or checksum.');
    }

    private function request(int $limit)
    {
        return Http::withHeaders(['User-Agent'=>'OpenSim-Suite-Updater'])->connectTimeout(6)->timeout(30)
            ->withOptions(['allow_redirects'=>['max'=>3,'protocols'=>['https']],
                'progress'=>static function ($size,$bytes) use ($limit) {
                    if ($size>$limit || $bytes>$limit) throw new RuntimeException('Release download too large.');
                }]);
    }

    public function run(string $action, int $actor=0, string $expected=''): array
    {
        app('files')->ensureDirectoryExists($this->folder(),0700);
        $lock = fopen($this->folder().'/worker.lock','c');
        if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Update worker is busy.');
        try {
            $s = $this->state();
            if ($action==='rollback') {
                if (!$s['backup'] || !$s['receipt'] || !hash_equals($s['backup'],$expected) || $s['pending']) {
                    throw new RuntimeException('Refresh the rollback request.');
                }
                $s['auto']=false;
                $s['rollback']=true;
                $s['changed_by']=$actor;
                $s['changed_at']=time();
                $s['result']='Rollback queued.';
                $s['error']=null;
                $this->save($s);
                return $s;
            }
            if ($s['rollback']) {
                if ($action==='cancel') {
                    $s['rollback']=false;
                    $s['result']='Rollback cancelled.';
                } elseif ($action==='worker') {
                    if (app(CurrentFlightService::class)->query()->exists()) {
                        $s['result']='Rollback deferred while a flight is active.';
                    } else {
                        $s['rollback']=false;
                        try {
                            $version=app(PatchInstaller::class)->restore(config('modules.paths.modules',base_path('modules')),
                                $this->folder(),$s['backup'],$s['receipt'],$this->version());
                            $s['result']='Restored '.$version.'. Automatic installs are off.';
                            $s['receipt']=$s['backup']=$s['latest']=null;
                            $s['attempt']=0;
                        } catch (\Throwable $error) {
                            report($error);
                            $s['error']='Rollback failed. Check the log, file permissions and backup integrity.';
                            $s['result']='Rollback requires review.';
                        }
                    }
                } else {
                    throw new RuntimeException('Cancel the queued rollback first.');
                }
                $this->save($s);
                return $s;
            }
            if (in_array($action,['enable','disable','queue','cancel'],true)) {
                if ($action==='enable') $s['auto']=true;
                if ($action==='disable') $s['auto']=false;
                if ($action==='disable' || $action==='cancel') $s['pending']=null;
                if ($action==='queue') {
                    if ($s['auto'] || $s['error'] || $s['result']!=='Patch available.' || !$s['latest']
                        || !hash_equals($s['latest']['version'].'@'.$s['latest']['sha'],$expected)) {
                        throw new RuntimeException('Refresh the release before scheduling.');
                    }
                    $s['pending']=$s['latest'];
                }
                $s['changed_by']=$actor;
                $s['changed_at']=time();
                $this->save($s);
                return $s;
            }
            $worker = $action==='worker';
            if ($worker && !$s['pending'] && ($s['attempt']??0)>time()-86400) return $s;
            $s['attempt']=time();
            $s['error']=null;
            $phase='Could not verify the GitHub release. Check connectivity, TLS and the published ZIP checksum.';
            try {
                $response = $this->request(2097152)->get(self::API);
                $asset = $response->status()===404 ? null : self::asset($response->throw()->json());
                $s['latest']=$asset;
                $s['checked']=time();
                $s['result']='No stable release published.';
                if ($asset) {
                    $new = version_compare($asset['version'],$this->version(),'>');
                    $sameLine = array_slice(explode('.',$asset['version']),0,2)===array_slice(explode('.',$this->version()),0,2);
                    $s['result']=!$new ? 'Up to date.' : ($sameLine ? 'Patch available.' : 'Manual upgrade required.');
                }
                if ($worker && $s['pending'] && $s['pending']!==$asset) {
                    $s['pending']=null;
                    $s['error']='The requested release changed. Review it again.';
                } elseif ($worker && $asset && $new && $sameLine && ($s['auto'] || $s['pending'])) {
                    $phase='Installation blocked. Check ZIP support, file permissions, package hashes and local changes in the application log.';
                    if (app(CurrentFlightService::class)->query()->exists()) {
                        $s['result']='Deferred while a flight is active.';
                        $s['attempt']=0;
                    } else {
                        $installing = true;
                        $tmp = tempnam($this->folder(),'download-');
                        try {
                            $this->request(12582912)->sink($tmp)->get($asset['url'])->throw();
                            $s['backup']=app(PatchInstaller::class)->apply($tmp,$asset['sha'],$asset['version'],
                                config('modules.paths.modules',base_path('modules')),$this->folder());
                            $s['receipt']=hash_file('sha256',$this->folder().'/'.$s['backup'].'/restore.json');
                            $s['result']='Installed '.$asset['version'].'.';
                            $s['pending']=null;
                        } finally {
                            if ($tmp && is_file($tmp)) unlink($tmp);
                        }
                    }
                }
            } catch (\Throwable $e) {
                $s['error']=$phase;
                if (!empty($installing)) $s['auto']=false;
                if ($worker) $s['pending']=null;
                report($e);
            }
            $this->save($s);
            return $s;
        } finally {
            fclose($lock);
        }
    }
}
