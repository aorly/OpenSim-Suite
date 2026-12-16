<?php
namespace Modules\OpenSimThemes\Services;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class Dashboard
{
    const AREAS=['top'=>'Full width','main'=>'Main column','side'=>'Side column','bottom'=>'Footer row','off'=>'Widget library'];
    // Label, default location, icon, optional list size.
    const CATALOG=[
        'hero'=>['Welcome & current flight','top','✈'],
        'intro'=>['First flight checklist','top','✓'],
        'stats'=>['Pilot totals','top','∑'],
        'departures'=>['Choose a departure','top','↗'],
        'freeroute'=>['Free route','top','↗'],
        'last'=>['Last flight','main','↶'],
        'assignments'=>['Assignments','main','◷'],
        'charters'=>['Charters','main','✈'],
        'tours'=>['Events and tours','main','⚑'],
        'crew'=>['Shared cockpit','main','◎'],
        'reports'=>['Recent reports','main','≡',5],
        'weather'=>['Station weather','side','☀'],
        'services'=>['Station services','side','↔'],
        'tools'=>['My flying','side','⌘'],
        'pilots'=>['Newest pilots','side','+ ',5],
        'news'=>['Airline news','bottom','≡',3],
        'notice'=>['Pilot bulletin','off','⚑'],
    ];

    const CUSTOM=['Custom card','off','✦'];
    const ICONS=['megaphone'=>'Announcement','airplane'=>'Flight','calendar3'=>'Event','link-45deg'=>'Link','info-circle'=>'Information','none'=>'No icon'];
    const OPTIONS=['height'=>'auto','width'=>'full','style'=>'plain','spacing'=>'normal','accent'=>'#1756C5','corners'=>'theme'];

    public static function custom(string $key): bool
    {
        return (bool)preg_match('/^custom-[a-f0-9]{12}$/D',$key);
    }

    private function link(string $url): bool
    {
        if (preg_match('/[\x00-\x20\x7f\\\\]/',$url)) return false;
        if (str_starts_with($url,'/')) return !str_starts_with($url,'//');
        return str_starts_with($url,'https://') && filter_var($url,FILTER_VALIDATE_URL)
            && parse_url($url,PHP_URL_USER)===null;
    }

    public function __construct(private ?string $directory=null) {}

    private function path(): string
    {
        return ($this->directory??storage_path('app/opensim/themes')).'/dashboard.json';
    }

    public function defaults(): array
    {
        $items=[];
        foreach(self::CATALOG as $key=>$entry)
            $items[$key]=['area'=>$entry[1],'title'=>'','count'=>$entry[3]??null];
        return ['items'=>$items,'message'=>''];
    }

    private function read(): array
    {
        if (!is_file($this->path())) return [];
        return json_decode(file_get_contents($this->path()),true,12,JSON_THROW_ON_ERROR);
    }

    public function state(): array
    {
        try {
            $saved=$this->read();
            $published=$saved['published']??$this->defaults();
            $draft=$saved['draft']??null;
            foreach ([$published,$draft] as $layout) {
                if ($layout===null) continue;
                if (!is_array($layout['items']??null))
                    throw new \UnexpectedValueException('Invalid dashboard layout');
                foreach ($layout['items'] as $key=>$item) {
                    if ((!isset(self::CATALOG[$key]) && !self::custom($key)) || !isset(self::AREAS[$item['area']??'']))
                        throw new \UnexpectedValueException('Invalid placement');
                    if (!empty($item['url']) && !$this->link($item['url'])) throw new \UnexpectedValueException('Invalid link');
                }
            }
            // Add newly installed cards without moving cards already placed or hidden.
            $defaults=$this->defaults()['items'];
            $published['items']+=$defaults;
            if ($draft!==null) $draft['items']+=$defaults;
            return compact('published','draft');
        } catch (\Throwable $e) {
            report($e);
            return ['published'=>$this->defaults(),'draft'=>null];
        }
    }

    public function save(Request $request): void
    {
        $action=$request->validate(['operation'=>'required|in:draft,publish,discard'])['operation'];
        if ($action!=='discard') {
            $data=$request->validate([
                'widgets'=>'required|array|max:'.(count(self::CATALOG)+12),
                'widgets.*.key'=>'required|string|distinct|max:32',
                'widgets.*.width'=>'sometimes|in:third,half,two-thirds,full',
                'widgets.*.height'=>'sometimes|in:auto,200,300,400',
                'widgets.*.style'=>'sometimes|in:plain,tinted,stripe,outline',
                'widgets.*.spacing'=>'sometimes|in:compact,normal,roomy',
                'widgets.*.accent'=>'sometimes|regex:/^#[0-9a-fA-F]{6}$/D',
                'widgets.*.corners'=>'sometimes|in:theme,square,round',
                'widgets.*.body'=>'nullable|string|max:1200',
                'widgets.*.button'=>'nullable|string|max:36',
                'widgets.*.url'=>'nullable|string|max:500',
                'widgets.*.icon'=>'nullable|in:'.implode(',',array_keys(self::ICONS)),
                'widgets.*.area'=>'required|string|in:'.implode(',',array_keys(self::AREAS)),
                'widgets.*.title'=>'nullable|string|max:60',
                'widgets.*.count'=>'nullable|integer|between:1,10',
                'message'=>'nullable|string|max:800',
            ]);
            $items=[];
            foreach($data['widgets'] as $row){
                $key=$row['key'];
                if (!isset(self::CATALOG[$key]) && !self::custom($key))
                    throw ValidationException::withMessages(['widgets'=>'Unknown widget type.']);
                if (in_array($key,['hero','stats'],true) && in_array($row['area'],['main','side'],true))
                    throw ValidationException::withMessages(['widgets'=>'Welcome and pilot totals need full width.']);
                $options=array_intersect_key($row,self::OPTIONS)+self::OPTIONS;
                $items[$key]=$options+['area'=>$row['area'],'title'=>trim($row['title']??''),
                    'count'=>isset(self::CATALOG[$key][3])?(int)($row['count']??self::CATALOG[$key][3]):null];
                if(self::custom($key)){
                    $url=trim($row['url']??'');
                    $button=trim($row['button']??'');
                    $body=trim($row['body']??'');
                    if (($url!=='' && !$this->link($url)) || (($url==='')!==($button==='')))
                        throw ValidationException::withMessages(['widgets'=>'Use both a button label and a local /path or HTTPS link, or leave both blank.']);
                    if ($row['area']!=='off' && ($items[$key]['title']==='' || ($body==='' && $url==='')))
                        throw ValidationException::withMessages(['widgets'=>'Give each custom card a heading and a message or button.']);
                    $items[$key]+=compact('body','button','url')+['icon'=>$row['icon']??'megaphone'];
                }
            }
            if(array_diff_key(self::CATALOG,$items))
                throw ValidationException::withMessages(['widgets'=>'Incomplete dashboard. Reload the editor and try again.']);
            $message=trim($data['message']??'');
            if (!array_filter($items,fn($item)=>$item['area']!=='off'))
                throw ValidationException::withMessages(['widgets'=>'Keep at least one widget on the dashboard.']);
            if ($items['notice']['area']!=='off' && $message==='')
                throw ValidationException::withMessages(['message'=>'Write a bulletin before adding it.']);
            $layout=compact('items','message');
        }

        app('files')->ensureDirectoryExists(dirname($this->path()),0700);
        $lock=fopen($this->path().'.lock','c');
        try {
            if (!$lock || !flock($lock,LOCK_EX)) throw new \RuntimeException('Cannot lock dashboard settings');
            $state=$this->read();
            if ($action==='draft') $state['draft']=$layout;
            else {
                unset($state['draft']);
                if ($action==='publish') $state['published']=$layout;
            }
            app('files')->replace($this->path(),json_encode($state,JSON_THROW_ON_ERROR),0600);
        } finally {
            if ($lock) fclose($lock);
        }
    }
}
