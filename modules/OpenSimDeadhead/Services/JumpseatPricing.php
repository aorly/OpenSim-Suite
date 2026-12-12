<?php
namespace Modules\OpenSimDeadhead\Services;
use App\Models\Airport;
use App\Support\Money;
use Illuminate\Validation\ValidationException;
class JumpseatPricing
{
    public function quote(Airport $from,Airport $to,array $policy):array
    {
        $nm=app(\Modules\OpenSimCore\Services\StationDistance::class)->distance([$from->lat,$from->lon],[$to->lat,$to->lon]);
        $distance=$nm*match($policy['unit']){'km'=>1.852,'mi'=>1.150779448,'m'=>1852,default=>1};
        $gross=match($policy['mode']){'free'=>0,'fixed'=>(float)$policy['fixed'],default=>$distance*(float)$policy['rate']};
        $amount=$gross*(1-(float)$policy['discount']/100);
        if(!is_finite($amount)||$amount<0||$amount>100000000)throw ValidationException::withMessages(['destination'=>'The configured fare is outside the supported range. Ask the airline team to review it.']);
        $precision=(new Money(0))->getPrecision();
        return ['distance_nm'=>round($nm,2),'distance'=>round($distance,2),'unit'=>$policy['unit'],'mode'=>$policy['mode'],'rate'=>$policy['rate'],'fixed'=>$policy['fixed'],'discount'=>$policy['discount'],'precision'=>$precision,'amount_minor'=>(int)round($amount*(10**$precision)),'currency'=>setting('units.currency','USD'),'origin_coords'=>[$from->lat,$from->lon],'destination_coords'=>[$to->lat,$to->lon]];
    }
}
