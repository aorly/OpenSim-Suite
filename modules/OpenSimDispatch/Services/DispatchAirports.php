<?php
namespace Modules\OpenSimDispatch\Services;
use App\Models\Airport;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
class DispatchAirports
{
    private ?array $reference = null;
    private ?bool $hasCoordinates = null;

    // Standalone Dispatch also works without the optional Charter module or a CSV import.
    private function reference(): array
    {
        return $this->reference ??= json_decode(
            file_get_contents(__DIR__.'/../Resources/airports.json'), true, 8, JSON_THROW_ON_ERROR
        );
    }

    private function hasCoordinates(): bool
    {
        return $this->hasCoordinates ??= Schema::hasTable('opensim_charter_coordinates');
    }

    public function lookup(string $code): ?Airport
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z0-9]{4}$/D',$code)) return null;
        $airport = Airport::withTrashed()->find($code);
        if ($airport) return $airport->trashed() ? null : $airport;

        $point = $this->hasCoordinates()
            ? DB::table('opensim_charter_coordinates')->where('airport_id',$code)->first() : null;
        $coords = $point ? [$point->lat,$point->lon] : ($this->reference()[$code] ?? null);
        if (!$coords) return null;
        return new Airport(['icao'=>$code,'name'=>$code,'lat'=>$coords[0],'lon'=>$coords[1],'hub'=>false]);
    }

    public function persist(string $code, string $field='arr_airport_id'): Airport
    {
        $airport = $this->lookup($code);
        if (!$airport) throw ValidationException::withMessages([$field=>"Airport $code is unavailable in the directory."]);
        if ($airport->exists) return $airport;
        if (!DB::transactionLevel()) throw new \LogicException('A dispatch transaction is required.');
        // Concurrent bookings may share a new destination. Never overwrite operator data.
        DB::table('airports')->insertOrIgnore($airport->getAttributes());
        $saved = Airport::whereKey($airport->id)->lockForUpdate()->first();
        if (!$saved) throw ValidationException::withMessages([$field=>"Could not register airport $code."]);
        return $saved;
    }

    public function search(string $term,int $limit=15): array
    {
        $term = trim($term);
        if (mb_strlen($term)<2 || $limit<1) return [];
        $prefix = strtoupper($term);
        $results = Airport::where(function($q) use ($term) {
            foreach (['id','icao','iata','name','location'] as $col) $q->orWhere($col,'like','%'.$term.'%');
        })->whereRaw('LENGTH(id) = 4')
            ->orderByRaw('CASE WHEN UPPER(id) = ? OR UPPER(iata) = ? THEN 0 ELSE 1 END',[$prefix,$prefix])
            ->orderBy('id')->limit($limit)->get()->map(fn($a)=>[
                'icao'=>$a->id,'iata'=>$a->iata,'name'=>$a->name,'location'=>$a->display_location,'source'=>'registry'
            ])->keyBy('icao')->all();

        if (preg_match('/^[A-Z0-9]{2,4}$/D',$prefix)) {
            $codes = $this->hasCoordinates()
                ? DB::table('opensim_charter_coordinates')->where('airport_id','like',$prefix.'%')
                    ->orderBy('airport_id')->limit($limit)->pluck('airport_id')->all() : [];
            if (count($codes)<$limit) {
                foreach ($this->reference() as $code=>$_) {
                    if (str_starts_with($code,$prefix)) $codes[]=$code;
                    if (count($codes)>=2*$limit) break;
                }
            }
            $deleted = Airport::onlyTrashed()->whereIn('id',$codes)->pluck('id')->flip();
            foreach ($codes as $code) {
                if ($deleted->has($code)) continue;
                $results[$code] ??= ['icao'=>$code,'iata'=>null,'name'=>'Airport directory','location'=>null,'source'=>'directory'];
            }
            $rank = static fn($a)=>$a['icao']===$prefix ? 0 : ($a['iata']===$prefix ? 1 :
                (str_starts_with($a['icao'],$prefix) ? 2 : 3));
            uasort($results,static fn($a,$b)=>[$rank($a),$a['icao']] <=> [$rank($b),$b['icao']]);
        }
        return array_slice(array_values($results),0,$limit);
    }

    public function distance(Airport $from,Airport $to):float
    {
        foreach([$from,$to] as $a)if(!is_numeric($a->lat)||!is_numeric($a->lon)||!is_finite((float)$a->lat)||!is_finite((float)$a->lon)||abs($a->lat)>90||abs($a->lon)>180)throw ValidationException::withMessages(['arr_airport_id'=>'Valid airport coordinates are required.']);
        $lat1=deg2rad($from->lat);$lat2=deg2rad($to->lat);$x=sin(($lat2-$lat1)/2)**2+cos($lat1)*cos($lat2)*sin(deg2rad($to->lon-$from->lon)/2)**2;
        return round(3440.065*2*atan2(sqrt(max(0,min(1,$x))),sqrt(max(0,1-$x))),2);
    }
}
