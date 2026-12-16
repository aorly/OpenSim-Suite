<?php
namespace Modules\OpenSimThemes\Services;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class Navigation
{
    public const DEFAULTS = ['layout'=>'sidebar','logo'=>null,'brand'=>'','logoOnly'=>false,'items'=>[]];

    public function __construct(private ?string $directory=null) {}

    private function path(): string
    {
        return ($this->directory ?? storage_path('app/opensim/themes')).'/navigation.json';
    }

    public function state(): array
    {
        if (!is_file($this->path())) return self::DEFAULTS;
        return json_decode(file_get_contents($this->path()),true,16,JSON_THROW_ON_ERROR)+self::DEFAULTS;
    }

    public function display(): array
    {
        try {
            return $this->state();
        } catch (\Throwable $e) {
            report($e);
            return self::DEFAULTS;
        }
    }

    private function menu(Request $request): array
    {
        $rows=$request->validate([
            'links'=>'required|array|max:120',
            'links.*.key'=>'required|string|distinct|regex:/^[a-z0-9_-]{1,80}$/D',
            'links.*.label'=>'nullable|string|max:48',
            'links.*.parent'=>'nullable|string|regex:/^group-[a-z0-9_-]{1,74}$/D',
            'links.*.hide'=>'nullable|boolean',
            'links.*.audience'=>'nullable|in:all,guest,pilot',
            'links.*.url'=>'nullable|string|max:500',
            'links.*.remove'=>'nullable|boolean',
            'complete'=>'required|in:yes',
        ])['links'];
        $menu=[];
        foreach ($rows as $row) {
            $key=$row['key'];
            $item=['label'=>trim($row['label']??''),'hide'=>!empty($row['hide'])];
            if (!empty($row['parent'])) $item['parent']=$row['parent'];
            if (str_starts_with($key,'group-')) {
                if ($item['label']==='' || isset($item['parent']))
                    throw ValidationException::withMessages(['links'=>'Each dropdown needs a name and must stay at the top level.']);
            }
            if (str_starts_with($key,'custom-')) {
                if (!empty($row['remove'])) continue;
                $url=trim($row['url']??'');
                $local=str_starts_with($url,'/') && !str_starts_with($url,'//');
                $remote=str_starts_with($url,'https://') && filter_var($url,FILTER_VALIDATE_URL)
                    && !parse_url($url,PHP_URL_USER);
                if (!$item['label'] || (!$local && !$remote) || preg_match('/[\x00-\x20\x7f\\\\]/',$url)) {
                    throw ValidationException::withMessages(['links'=>'Each shortcut needs a name and a local /path or an https:// address without spaces.']);
                }
                $item+=['url'=>$url,'audience'=>$row['audience']??'pilot'];
            }
            $menu[$key]=$item;
        }
        foreach ($menu as $item) {
            if (isset($item['parent']) && !isset($menu[$item['parent']]))
                throw ValidationException::withMessages(['links'=>'Select an existing dropdown or move the link to the main menu.']);
        }
        return $menu;
    }

    public function save(Request $request): void
    {
        $operation=$request->validate(['operation'=>'required|in:brand,menu,reset'])['operation'];
        if ($operation==='brand') {
            $fields=$request->validate([
                'brand'=>'nullable|string|max:48','layout'=>'required|in:sidebar,top',
                'logo'=>'nullable|file|max:256|mimetypes:image/png,image/jpeg,image/webp|dimensions:max_width=2048,max_height=2048',
                'clear'=>'nullable|boolean','logoOnly'=>'nullable|boolean',
            ]);
            $change=['brand'=>trim($fields['brand']??''),'layout'=>$fields['layout'],'logoOnly'=>$request->boolean('logoOnly')];
            if ($request->boolean('clear')) {
                $change['logo']=null;
            } elseif ($file=$request->file('logo')) {
                $change['logo']='data:'.$file->getMimeType().';base64,'.base64_encode($file->get());
            }
        } else {
            $change=['items'=>$operation==='menu' ? $this->menu($request) : []];
        }
        app('files')->ensureDirectoryExists(dirname($this->path()),0700);
        $lock=fopen($this->path().'.lock','c');
        try {
            if (!$lock || !flock($lock,LOCK_EX)) throw new \RuntimeException('Theme library is busy.');
            $state=$change+$this->state();
            if (!$state['logo']) $state['logoOnly']=false;
            app('files')->replace($this->path(),json_encode($state,JSON_THROW_ON_ERROR),0600);
        } finally {
            if (is_resource($lock)) fclose($lock);
        }
    }
}
