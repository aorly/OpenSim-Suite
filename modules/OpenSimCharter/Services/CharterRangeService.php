<?php
namespace Modules\OpenSimCharter\Services;
use App\Models\{Aircraft,Airport};

/** Conservative no-stop planning screen; final fuel/weight/weather planning stays in SimBrief. */
class CharterRangeService
{
    private array $profiles;
    private array $points=[];
    public function __construct(){ $this->profiles=require __DIR__.'/../Config/range_profiles.php'; }
    public function profile(Aircraft $aircraft):?array
    {
        $type=strtoupper(trim((string)($aircraft->icao?:optional($aircraft->subfleet)->type)));
        $p=app(CharterPolicyService::class)->range($type,config('opensimcharter.range_profiles.'.$type,$this->profiles[$type]??null));
        if(!is_array($p))return null;
        foreach(['range_nm','cruise_kts'] as $key)if(!isset($p[$key])||!is_numeric($p[$key])||!is_finite((float)$p[$key])||$p[$key]<=0)return null;
        return $p;
    }
    public function point(string $icao):?array
    {
        $icao=strtoupper(trim($icao));if(array_key_exists($icao,$this->points))return $this->points[$icao];
        $a=Airport::find($icao);$lat=$a?->lat;$lon=$a?->lon;
        if(!is_numeric($lat)||!is_numeric($lon)||!is_finite((float)$lat)||!is_finite((float)$lon)||abs((float)$lat)>90||abs((float)$lon)>180)return $this->points[$icao]=null;
        return $this->points[$icao]=[(float)$lat,(float)$lon];
    }
    public function distance(string $departure,string $arrival):?float
    {
        $a=$this->point($departure);$b=$this->point($arrival);if(!$a||!$b)return null;
        $x=sin(deg2rad($b[0]-$a[0])/2)**2+cos(deg2rad($a[0]))*cos(deg2rad($b[0]))*sin(deg2rad($b[1]-$a[1])/2)**2;
        return 3440.065*2*atan2(sqrt(max(0,min(1,$x))),sqrt(max(0,1-$x)));
    }
    public function analysis(Aircraft $aircraft,string $departure,string $arrival):array
    {
        $p=$this->profile($aircraft);$nm=$this->distance($departure,$arrival);
        $policy=app(CharterPolicyService::class)->policy();$margin=$policy['range_margin'];$factor=$policy['range_route_factor'];
        $margin=is_numeric($margin)&&is_finite((float)$margin)?max(.10,min(.50,(float)$margin)):.20;
        $factor=is_numeric($factor)&&is_finite((float)$factor)?max(1.05,min(1.5,(float)$factor)):1.10;
        $limit=$p?(float)$p['range_nm']*(1-$margin):null;$planned=$nm!==null?$nm*$factor:null;
        return ['distance_nm'=>$nm,'planning_nm'=>$planned,'limit_nm'=>$limit,'profile_nm'=>$p['range_nm']??null,'margin'=>$margin,'route_factor'=>$factor,
            'minutes'=>$p&&$planned!==null?(int)ceil($planned/(float)$p['cruise_kts']*60)+30:null,
            'allowed'=>$planned!==null&&$limit!==null&&$planned<=$limit];
    }
    public function issues(Aircraft $aircraft,string $departure,string $arrival):array
    {
        $a=$this->analysis($aircraft,$departure,$arrival);
        if($a['limit_nm']===null)return ['No reviewed charter range profile is configured for '.$aircraft->icao.'. This aircraft cannot be assigned to a direct charter.'];
        if($a['distance_nm']===null)return ['Route range cannot be verified because airport coordinates are missing or invalid.'];
        if(!$a['allowed'])return [$aircraft->registration.' cannot be assigned to '.$departure.'–'.$arrival.': '.number_format($a['planning_nm']).' nmi planning distance exceeds its '.number_format($a['limit_nm']).' nmi charter planning limit after margin.'];
        return [];
    }
}
