<?php
namespace Modules\OpenSimDispatch\Services;
use App\Models\Airport;
use Illuminate\Validation\ValidationException;
class DispatchAirports
{
    public function lookup(string $code):?Airport
    {
        return Airport::find(strtoupper(trim($code)));
    }
    public function persist(string $code):Airport
    {
        $airport=$this->lookup($code);if(!$airport)throw ValidationException::withMessages(['arr_airport_id'=>'Airport '.$code.' is not in the airline airport registry.']);
        return $airport;
    }
    public function search(string $term,int $limit=15):array
    {
        $term=trim($term);if(mb_strlen($term)<2)return [];
        $results=Airport::where(function($q)use($term){foreach(['id','icao','iata','name','location'] as $col)$q->orWhere($col,'like','%'.$term.'%');})->whereRaw('LENGTH(id) = 4')->orderByRaw('CASE WHEN UPPER(id) = ? OR UPPER(iata) = ? THEN 0 ELSE 1 END',[strtoupper($term),strtoupper($term)])->orderBy('id')->limit($limit)->get()->map(fn($a)=>['icao'=>$a->id,'iata'=>$a->iata,'name'=>$a->name,'location'=>$a->display_location,'source'=>'registry'])->keyBy('icao')->all();
        return array_values($results);
    }
    public function distance(Airport $from,Airport $to):float
    {
        foreach([$from,$to] as $a)if(!is_numeric($a->lat)||!is_numeric($a->lon)||!is_finite((float)$a->lat)||!is_finite((float)$a->lon)||abs($a->lat)>90||abs($a->lon)>180)throw ValidationException::withMessages(['arr_airport_id'=>'Valid airport coordinates are required.']);
        $lat1=deg2rad($from->lat);$lat2=deg2rad($to->lat);$x=sin(($lat2-$lat1)/2)**2+cos($lat1)*cos($lat2)*sin(deg2rad($to->lon-$from->lon)/2)**2;
        return round(3440.065*2*atan2(sqrt(max(0,min(1,$x))),sqrt(max(0,1-$x))),2);
    }
}
