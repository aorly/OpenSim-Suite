<?php
namespace Modules\OpenSimThemes\Services;

use Illuminate\Validation\ValidationException;
use Igaster\LaravelTheme\Facades\Theme;

final class Library
{
    public const DEFAULTS = ['name'=>'Horizon','primary'=>'#142B4D','accent'=>'#FFAE67','action'=>'#1756C5','radius'=>18,'density'=>'regular'];
    public const PRESETS = [
        'horizon'=>self::DEFAULTS,
        'indigo'=>['name'=>'Indigo','primary'=>'#230C93','accent'=>'#FFBF46','action'=>'#4926BD','radius'=>12,'density'=>'compact'],
        'spruce'=>['name'=>'Spruce','primary'=>'#133B3A','accent'=>'#9BE3BD','action'=>'#126055','radius'=>22,'density'=>'regular'],
    ];

    public function __construct(private ?string $directory=null) {}

    private function path(): string
    {
        return ($this->directory ?? storage_path('app/opensim/themes')).'/styles.json';
    }

    public function validate(array $input): array
    {
        $data = validator($input,[
            'name'=>['required','string','max:36','regex:/^[\pL\pN][\pL\pN ._-]*$/uD'],
            'primary'=>['required','regex:/^#[a-fA-F0-9]{6}$/D'],
            'accent'=>['required','regex:/^#[a-fA-F0-9]{6}$/D'],
            'action'=>['required','regex:/^#[a-fA-F0-9]{6}$/D'],
            'radius'=>'required|integer|between:0,26',
            'density'=>'required|in:regular,compact',
        ])->validate();
        $data['radius']=(int)$data['radius'];
        foreach (['primary','action'] as $key) {
            $rgb = array_map(static function ($pair) {
                $c=hexdec($pair)/255;
                return $c<=0.04045 ? $c/12.92 : pow(($c+0.055)/1.055,2.4);
            },str_split(substr($data[$key],1),2));
            if (1.05/(0.05+0.2126*$rgb[0]+0.7152*$rgb[1]+0.0722*$rgb[2]) < 4.5) {
                throw ValidationException::withMessages([$key=>'Choose a darker '.$key.' colour for readable white text.']);
            }
        }
        return $data;
    }

    public function state(): array
    {
        if (!is_file($this->path())) return ['selected'=>'horizon','custom'=>[]];
        return json_decode(file_get_contents($this->path()),true,16,JSON_THROW_ON_ERROR);
    }

    public function active(): array
    {
        try {
            $state=$this->state();
            return $this->validate((self::PRESETS+$state['custom'])[$state['selected']]);
        } catch (\Throwable $e) {
            report($e);
            return self::DEFAULTS;
        }
    }

    public function change(string $action, string $key, array $data=[]): void
    {
        app('files')->ensureDirectoryExists(dirname($this->path()),0700);
        $lock=fopen($this->path().'.lock','c');
        try {
            if (!$lock || !flock($lock,LOCK_EX)) throw new \RuntimeException('Theme library is busy.');
            $state=$this->state();
            if ($action==='save' || $action==='import') {
                $style=$this->validate($data);
                $key='style-'.substr(hash('sha256',$style['name']),0,16);
                if (isset($state['custom'][$key]) || in_array($style['name'],array_column(self::PRESETS,'name'),true)) {
                    throw ValidationException::withMessages(['name'=>'Give the new style a unique name.']);
                }
                $state['custom'][$key]=$style;
            } elseif ($action==='select' && isset((self::PRESETS+$state['custom'])[$key])) {
                $state['selected']=$key;
            } elseif ($action==='remove' && isset($state['custom'][$key]) && $state['selected']!==$key) {
                unset($state['custom'][$key]);
            } else {
                throw ValidationException::withMessages(['style'=>'Select an available style. Active and built-in styles cannot be removed.']);
            }
            app('files')->replace($this->path(),json_encode($state,JSON_THROW_ON_ERROR),0600);
        } finally {
            if (is_resource($lock)) fclose($lock);
        }
    }

    // Only server-staged packages can supply executable Blade files.
    public function packages(): array
    {
        $packages=['horizon'=>__DIR__.'/../Resources/themes/horizon'];
        $staging=storage_path('app/opensim/theme-packages');
        if (is_dir($staging)) {
            foreach (app('files')->directories($staging) as $path) {
                $name=basename($path);
                if (!preg_match('/^[a-z][a-z0-9_-]{1,39}$/D',$name) || isset($packages[$name]) || is_link($path)) continue;
                if (!is_file($path.'/theme.json') || !is_file($path.'/app.blade.php')) continue;
                $meta=json_decode(file_get_contents($path.'/theme.json'),true);
                if (($meta['name']??null)===$name && (empty($meta['extends']) || Theme::exists($meta['extends']))) {
                    $packages[$name]=$path;
                }
            }
        }
        return array_filter($packages,static fn($name)=>!file_exists(resource_path('views/layouts/'.$name)),ARRAY_FILTER_USE_KEY);
    }

    public function horizonStatus(): array
    {
        $source=realpath(__DIR__.'/../Resources/themes/horizon');
        $dest=resource_path('views/layouts/horizon');
        $base=resource_path('views/layouts');
        $status=['installed'=>is_dir($dest),'parent'=>is_file($base.'/seven/app.blade.php'),
            'writable'=>is_writable(is_dir($dest)?$dest:$base),'missing'=>[],'different'=>[]];
        if (!$status['installed']) return $status;
        $files=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source,\FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $name=substr($file->getPathname(),strlen($source)+1);
            $target=$dest.'/'.$name;
            if (!is_file($target)) $status['missing'][]=$name;
            elseif (is_link($target) || hash_file('sha256',$file->getPathname())!==hash_file('sha256',$target)) {
                $status['different'][]=$name;
            }
        }
        return $status;
    }

    /** Restore absent bundled files only. Never replace a customized template. */
    public function repair(): void
    {
        $status=$this->horizonStatus();
        $dest=resource_path('views/layouts/horizon');
        if (!$status['installed'] || !$status['parent'] || !$status['writable'] || is_link($dest)) {
            throw ValidationException::withMessages(['theme'=>'Check Horizon, Seven and layout permissions first.']);
        }
        foreach ($status['missing'] as $name) {
            $source=__DIR__.'/../Resources/themes/horizon/'.$name;
            $target=$dest.'/'.$name;
            $dir=$dest;
            foreach (explode(DIRECTORY_SEPARATOR,dirname($name)) as $part) {
                if ($part==='.') continue;
                $dir.='/'.$part;
                if (is_link($dir)) throw new \RuntimeException('Linked layout folder.');
                if (!is_dir($dir)) app('files')->ensureDirectoryExists($dir);
            }
            if (is_link($source) || is_link($target) || (!str_ends_with($name,'.blade.php') && $name!=='theme.json')) {
                throw new \RuntimeException('Unexpected template path.');
            }
            $data=file_get_contents($source);
            $stream=fopen($target,'xb');
            if (!$stream) throw new \RuntimeException('Template already exists.');
            try {
                if (fwrite($stream,$data)!==strlen($data)) throw new \RuntimeException('Incomplete write.');
            } catch (\Throwable $e) {
                fclose($stream);
                unlink($target);
                throw $e;
            }
            fclose($stream);
        }
        Theme::rebuildCache();
    }

    public function install(string $name): void
    {
        if ($name==='horizon' && !$this->horizonStatus()['parent']) {
            throw ValidationException::withMessages(['theme'=>'Horizon requires the stock Seven layout.']);
        }
        $source=$this->packages()[$name]??null;
        if (!$source) {
            throw ValidationException::withMessages(['theme'=>'Choose an available package. Existing layouts cannot be replaced.']);
        }
        $tree=new \RecursiveDirectoryIterator($source,\FilesystemIterator::SKIP_DOTS);
        foreach (new \RecursiveIteratorIterator($tree,\RecursiveIteratorIterator::SELF_FIRST) as $entry) {
            if ($entry->isLink() || (!$entry->isDir() && !str_ends_with($entry->getFilename(),'.blade.php')
                && $entry->getFilename()!=='theme.json')) {
                throw ValidationException::withMessages(['theme'=>'Only Blade views and theme.json are supported. Install other assets separately.']);
            }
        }
        $root=resource_path('views/layouts');
        $dest=$root.'/'.$name;
        $stage=$root.'/.os-'.bin2hex(random_bytes(10));
        try {
            if (!app('files')->copyDirectory($source,$stage) || file_exists($dest) || is_link($dest) || !rename($stage,$dest)) {
                throw new \RuntimeException('Cannot install theme. Check layout permissions.');
            }
        } finally {
            if (is_dir($stage)) app('files')->deleteDirectory($stage);
        }
        Theme::rebuildCache();
    }
}
