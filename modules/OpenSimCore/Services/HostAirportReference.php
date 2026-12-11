<?php
namespace Modules\OpenSimCore\Services;

use App\Models\Airport;
use Modules\OpenSimCore\Contracts\AirportReference;

class HostAirportReference implements AirportReference
{
    public function airport(string $icao): ?array
    {
        $icao = strtoupper(trim($icao));
        if (!preg_match('/^[A-Z0-9]{3,4}$/D', $icao)) return null;
        $airport = Airport::where('icao', $icao)->first();
        if (!$airport) return null;
        return ['icao' => $airport->icao, 'name' => $airport->name,
            'lat' => $airport->lat, 'lon' => $airport->lon,
            'source' => 'phpVMS airport catalogue', 'cycle' => null];
    }

    public function capabilities(): array
    {
        return ['airport_metadata' => true, 'runway_geometry' => false,
            'ground_layout' => false, 'procedures' => false];
    }
}
