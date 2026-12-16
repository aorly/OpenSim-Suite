<?php
namespace Modules\OpenSimLoadsheet\Services;

use App\Models\{Aircraft, Bid, Flight};
use App\Services\FareService;
use Illuminate\Support\Facades\{DB, Schema};
use Modules\OpenSimCore\Services\CapabilityRegistry;

final class LoadSimulation
{
    public function compose($view): void
    {
        $data = $view->getData();
        if (!isset($data['flight'], $data['aircraft'], $data['pax_load_sheet'])) return;
        $flight = $data['flight'];
        if ($flight->user_id && $flight->route_code !== 'FREE') return;

        // phpVMS has already applied fare overrides in this view. Read fresh models
        // so percentage pivots are applied exactly once, just as in the previews.
        $load = $this->make($data['aircraft']->fresh(), $flight->flight_type, $flight);
        $rows = array_merge($load['pax_load_sheet'], $load['cargo_load_sheet']);
        session()->put('simbrief_fares', $rows);
        $view->with($load + ['osLoad'=>$load]);
    }

    public function exampleAircraft(Flight $flight): ?Aircraft
    {
        $ids = $flight->subfleets->pluck('id')->all();
        return Aircraft::where('airport_id',$flight->dpt_airport_id)->where('status',\App\Models\Enums\AircraftStatus::ACTIVE)
            ->where('state',\App\Models\Enums\AircraftState::PARKED)
            ->when($ids,fn($query)=>$query->whereIn('subfleet_id',$ids))
            ->orderBy('registration')->first();
    }

    private function key($aircraft, $type, $flight, $requestKey): string
    {
        if ($flight) {
            $requestKey = $flight->route_code === 'FREE' && Schema::hasTable('jetsgo_dispatches')
                ? DB::table('jetsgo_dispatches')->where('flight_id',$flight->id)->where('user_id',auth()->id())->value('id')
                : null;
            if (!$requestKey) {
                $bid = Bid::where('user_id',auth()->id())->where('flight_id',$flight->id)->latest('id')->value('id');
                $requestKey = $flight->id.':'.($bid ?? now('UTC')->toDateString());
            }
        }
        return hash_hmac('sha256', implode(':',[auth()->id(),$aircraft?->id,$type,$requestKey]), config('app.key'));
    }

    private function distribute(array $rows, int $total): array
    {
        $remaining = array_sum(array_column($rows,'capacity'));
        foreach ($rows as &$row) {
            $row['count'] = min($row['capacity'], (int) round($total * $row['capacity'] / max(1,$remaining)));
            $remaining -= $row['capacity'];
            $total -= $row['count'];
        }
        return $rows;
    }

    public function make(?Aircraft $aircraft, string $type, ?Flight $flight = null,
                         string $requestKey = '', string $profile = 'auto'): array
    {
        $key = $this->key($aircraft, $type, $flight, $requestKey);
        $i = 0;
        $draw = static function(int $min, int $max) use ($key, &$i): int {
            return $min + hexdec(substr(hash_hmac('sha256',(string) ++$i,$key),0,8)) % max(1,$max-$min+1);
        };
        $pax = $cargo = [];
        $fleet = $aircraft?->subfleet;
        if ($fleet) {
            $fares = app(FareService::class)->getFareWithOverrides(
                $fleet->fares->where('active',true)->map(fn($fare)=>clone $fare),
                $flight?->fares ?? collect()
            );
            foreach ($fares as $fare) {
                if ($fare->capacity === null) continue;
                $row = $fare->only(['id','code','name','type']);
                $row['capacity'] = max(0,(int) $fare->capacity);
                if ((int)$fare->type === 0) $pax[] = $row;
                if ((int)$fare->type === 1) $cargo[] = $row;
            }
        }
        $configured = $aircraft ? app(CapabilityRegistry::class)->resolve('fleet.registry')?->seats($aircraft->id) : 180;
        $spec = WeightBalanceService::getAircraftSpecs($aircraft ? $aircraft->icao : 'A320');
        $capacity = array_sum(array_column($pax,'capacity'));
        $freighter = $configured === 0 || (!$pax && ($cargo || ($configured === null && $fleet?->cargo_capacity > 0)));
        $empty = in_array($type,['K','P','T'],true);
        $freight = $freighter || in_array($type,['F','A','H','M','Q','R','L'],true);
        $mode = $empty ? 'Empty sector' : ($freight ? 'Cargo only' : 'Passenger & freight');
        $seats = $empty || $freight ? 0 : min($configured ?? PHP_INT_MAX, $pax ? $capacity : ($configured ?? 0));
        $max = $spec ? $spec['mzfw'] - $spec['oew'] : PHP_INT_MAX;
        $zfw = $aircraft?->zfw?->toUnit('kg');
        $dow = $aircraft?->dow?->toUnit('kg');
        if ($zfw > $dow && $dow > 0) $max = floor($zfw - $dow);
        $pw = $type==='C' ? setting('simbrief.charter_pax_weight',168) : setting('simbrief.noncharter_pax_weight',185);
        $bw = $type==='C' ? setting('simbrief.charter_baggage_weight',28) : setting('simbrief.noncharter_baggage_weight',35);
        $seats = (int) max(0,min($seats,floor($max / max(1,($pw+$bw)/2.205))));
        $factor = $flight?->load_factor ?? setting('flights.default_load_factor',85);
        $variance = $flight?->load_factor_variance ?? setting('flights.load_factor_variance',12);
        $percent = max(0,min(100,$draw((int) round($factor-$variance),(int) round($factor+$variance))));
        $tpaxfig = (int) round($seats * $percent / 100);
        $units = setting('units.weight') === 'kg' ? 1 : 2.205;
        $tpaxload = round($tpaxfig * $pw * $units / 2.205);
        $tbagload = round($tpaxfig * $bw * $units / 2.205);
        $remaining = max(0,floor($max - ($tpaxload + $tbagload)/$units));
        $hold = $fleet?->cargo_capacity;
        $estimate = !$empty && $hold === null && !$cargo;
        $limit = $hold === null ? $remaining : floor($hold / (config('phpvms.internal_units.mass','lbs')==='kg' ? 1 : 2.205) - $tbagload/$units);
        if ($cargo) $limit = min($limit,floor((array_sum(array_column($cargo,'capacity'))-$tbagload)/$units));
        if ($estimate) $limit = $freight ? ($max < PHP_INT_MAX ? $remaining : 0) : $seats * 8;
        $limit = $empty ? 0 : (int) max(0,min($remaining,$limit));
        $kg = (int) floor($limit * $draw($freight ? 56 : 18,94)/100);
        $tcargoload = (int) round($kg * $units);
        $tpayload = $tpaxload + $tbagload + $tcargoload;
        $pax_load_sheet = $this->distribute($pax,$tpaxfig);
        $cargo_load_sheet = $this->distribute($cargo,$tcargoload);
        $loaddist = 'PAX '.$tpaxfig.' BAG '.$tbagload.' CGO '.$tcargoload;
        $profiles = CargoGeneratorService::PROFILES;
        if (!isset($profiles[$profile])) {
            $keys = array_keys($profiles);
            if (!$freight) $keys = array_values(array_diff($keys,['industrial']));
            $profile = $type==='M' ? 'express' : $keys[$draw(0,count($keys)-1)];
        }
        $scenario = $kg ? $profiles[$profile] : 'No freight';
        $items = CargoGeneratorService::shipments($kg,$profile,$draw);
        $paxKg = (int) round($pw/2.205);
        $bagKg = (int) round($bw/2.205);
        $payloadKg = round($tpayload/$units);
        return compact('mode','seats','estimate','limit','kg','paxKg','bagKg','payloadKg','scenario','items','tpaxfig',
            'tpaxload','tbagload','tcargoload','tpayload','pax_load_sheet','cargo_load_sheet','loaddist');
    }
}
