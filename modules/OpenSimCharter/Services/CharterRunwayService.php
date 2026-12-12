<?php
namespace Modules\OpenSimCharter\Services;
use App\Models\Aircraft;
use Illuminate\Support\Facades\DB;

/** Conservative airline screening policy, not AFM takeoff/landing performance. */
class CharterRunwayService
{
    private array $airports=[];
    private array $defaults;
    public function __construct(){ $this->defaults=require __DIR__.'/../Config/config.php'; }

    public function profile(Aircraft $aircraft):?array
    {
        $type=strtoupper(trim((string)($aircraft->icao?:optional($aircraft->subfleet)->type)));
        $override=app(CharterPolicyService::class)->runway($type,config('opensimcharter.runway_profiles.'.$type));
        if(is_array($override))return $this->validProfile($override)?$override:null;
        $weight=$aircraft->mtow?->toUnit('kg');
        if(!$weight && $aircraft->subfleet && (float)$aircraft->subfleet->gross_weight>0){
            $weight=(new \App\Support\Units\Mass($aircraft->subfleet->gross_weight,config('phpvms.internal_units.mass','lbs')))->toUnit('kg');
        }
        if (!$weight) {
            $fleet = app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->resolve('fleet.registry');
            if ($fleet && method_exists($fleet, 'referenceMtowKg')) $weight = $fleet->referenceMtowKg($type);
        }
        if(!is_numeric($weight)||!is_finite((float)$weight)||$weight<=0)return null;
        foreach((config('opensimcharter.runway_mass_bands')??$this->defaults['runway_mass_bands']) as $band)if($weight<=$band['max_kg'])return $this->validProfile($band)?$band:null;
        return null;
    }
    private function validProfile(array $p):bool
    {
        foreach(['takeoff_m','landing_m','width_m'] as $k)if(!isset($p[$k])||!is_numeric($p[$k])||!is_finite((float)$p[$k])||$p[$k]<=0)return false;
        return true;
    }
    public function hasTypeProfile(Aircraft $aircraft):bool
    {
        $type=strtoupper(trim((string)($aircraft->icao?:optional($aircraft->subfleet)->type)));
        $profile=app(CharterPolicyService::class)->runway($type,config('opensimcharter.runway_profiles.'.$type));
        return is_array($profile)&&$this->validProfile($profile);
    }
    public function runways(string $icao): array
    {
        return DB::table('opensim_charter_runways')->where('airport_id', strtoupper($icao))
            ->get()->map(fn($row)=>(array)$row)->all();
    }

    public function issues(Aircraft $aircraft,string $departure,string $arrival,array $phases=['takeoff','landing']):array
    {
        $profile=$this->profile($aircraft);if(!$profile)return ['Runway suitability cannot be verified: aircraft MTOW or a configured runway profile is missing.'];
        $issues=[];$type=strtoupper(trim((string)($aircraft->icao?:optional($aircraft->subfleet)->type)));
        foreach(['takeoff'=>$departure,'landing'=>$arrival] as $phase=>$airport){
            if(!in_array($phase,$phases,true))continue;
            $airport=strtoupper(trim($airport));$approval=config('opensimcharter.restricted_airports.'.$airport,$this->defaults['restricted_airports'][$airport]??null);
            if(is_array($approval)&&!in_array($type,$approval,true)){$issues[]=$airport.' needs an explicitly approved aircraft type for charter operations.';continue;}
            $rows=$this->runways($airport);
            if(!$rows){$issues[]='Runway data is unavailable for '.$airport.'; this aircraft cannot be assigned there.';continue;}
            if(!$this->fits($rows,$profile,$phase))$issues[]=$airport.' has no suitable '.$phase.' runway for '.$aircraft->registration.' under the charter screening policy ('.(int)$profile[$phase.'_m'].' m long / '.(int)$profile['width_m'].' m wide, paved and open).';
        }
        if(in_array('takeoff',$phases,true)&&in_array('landing',$phases,true)&&strtoupper($departure)!==strtoupper($arrival))$issues=array_merge($issues,app(CharterRangeService::class)->issues($aircraft,$departure,$arrival));
        return $issues;
    }
    public function fits(array $rows,array $profile,string $phase):bool
    {
        if(!$this->validProfile($profile)||!in_array($phase,['takeoff','landing'],true))return false;
        foreach($rows as $r){
            if(!is_array($r))continue;
            if(!empty($r['closed'])||!empty($r['is_closed']))continue;
            $flag='is_'.$phase;if(array_key_exists($flag,$r)&&$r[$flag]!==null&&!filter_var($r[$flag],FILTER_VALIDATE_BOOLEAN))continue;
            $surface=strtoupper(trim((string)($r['surface']??'')));
            if(!in_array($surface,['A','ASP','ASPH','ASPHALT','C','CON','CONC','CONCRETE','BIT','BITUMINOUS','TAR','TARMAC','PEM','PAVED'],true))continue;
            $length=$r['length_m']??(isset($r['length'])?(float)$r['length']*.3048:null);
            $width=$r['width_m']??(isset($r['width'])?(float)$r['width']*.3048:null);
            if(!is_numeric($length)||!is_numeric($width)||!is_finite((float)$length)||!is_finite((float)$width))continue;
            // Use a published usable distance if this dataset supplies it; never add displaced thresholds.
            $available=$r[$phase==='takeoff'?'tora_m':'lda_m']??$length;
            if(!is_numeric($available)||!is_finite((float)$available)||$available<=0)continue;
            if(min((float)$length,(float)$available)>=(float)$profile[$phase.'_m']&&(float)$width>=(float)$profile['width_m'])return true;
        }
        return false;
    }
}
