<?php
namespace Modules\OpenSimCore\Services;
use Illuminate\Support\Facades\{DB,Schema};
class NoticeInboxService
{
    public const OPTIONAL=['assignment'=>'Assignment deadline reminders','event'=>'Event updates','charter'=>'Charter deadline reminders','cockpit'=>'Crew pairing updates'];
    public function preferences(int $user): array
    {
        $stored=Schema::hasTable('jetsgo_notice_preferences') ? DB::table('jetsgo_notice_preferences')->where('user_id',$user)->value('preferences') : null;
        $decoded=json_decode($stored ?: '{}',true);
        return array_replace(array_fill_keys(array_keys(self::OPTIONAL),true),is_array($decoded) ? $decoded : []);
    }
    public function save(int $user,array $enabled): void
    {
        if(!Schema::hasTable('jetsgo_notice_preferences')) {
            try { Schema::create('jetsgo_notice_preferences',function($t){$t->unsignedBigInteger('user_id')->primary();$t->text('preferences');$t->timestamps();}); }
            catch(\Illuminate\Database\QueryException $e){if(!Schema::hasTable('jetsgo_notice_preferences'))throw $e;}
        }
        $values=[];foreach(array_keys(self::OPTIONAL) as $kind)$values[$kind]=in_array($kind,$enabled,true);
        DB::table('jetsgo_notice_preferences')->upsert([['user_id'=>$user,'preferences'=>json_encode($values),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]],['user_id'],['preferences','updated_at']);
        cache()->forget('jetsgo-unread-'.$user);
    }
    public function group($items,array $readKeys,array $preferences)
    {
        return $items->unique('key')->filter(fn($i)=>!array_key_exists($i['kind'],self::OPTIONAL) || ($preferences[$i['kind']] ?? true))
            ->groupBy(fn($i)=>hash('sha256',$i['kind'].':'.$i['url']))->map(function($members,$key) use($readKeys){
                $members=$members->sortByDesc(fn($i)=>$i['date']->timestamp)->values();$item=$members->first();
                $item['member_keys']=$members->pluck('key')->all();$item['related']=$members->slice(1)->values()->all();
                $item['read']=$members->every(fn($i)=>in_array($i['key'],$readKeys,true));$item['key']=$key;
                return $item;
            })->sortByDesc(fn($i)=>$i['date']->timestamp)->values();
    }
}
