<?php
namespace Modules\OpenSimCore\Services;

use Illuminate\Validation\ValidationException;

class StationDistance
{
    public function distance(array $from,array $to):float
    {
        foreach([$from,$to] as $p)if(count($p)!==2||!is_numeric($p[0])||!is_numeric($p[1])||!is_finite((float)$p[0])||!is_finite((float)$p[1])||abs((float)$p[0])>90||abs((float)$p[1])>180)throw ValidationException::withMessages(['destination'=>'Valid airport coordinates are required to calculate a fare.']);
        [$lat1,$lon1]=array_map('deg2rad',$from);[$lat2,$lon2]=array_map('deg2rad',$to);
        $a=sin(($lat2-$lat1)/2)**2+cos($lat1)*cos($lat2)*sin(($lon2-$lon1)/2)**2;
        return 3440.065*2*atan2(sqrt(max(0,min(1,$a))),sqrt(max(0,1-$a)));
    }
}
