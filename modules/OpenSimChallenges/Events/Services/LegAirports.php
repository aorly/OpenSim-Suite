<?php
namespace Modules\OpenSimChallenges\Events\Services;

use App\Models\Airport;
use Modules\OpenSimDispatch\Services\DispatchAirports;

final class LegAirports
{
    public static function ensureAirport(string $code): Airport
    {
        return app(DispatchAirports::class)->persist($code);
    }

    public static function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $from = new Airport();
        $from->lat = $lat1;
        $from->lon = $lon1;
        $to = new Airport();
        $to->lat = $lat2;
        $to->lon = $lon2;
        return app(DispatchAirports::class)->distance($from, $to);
    }

    public static function calculateFlightTimeMinutes(float $distance): int
    {
        return max(30, (int) round($distance / 440 * 60) + 25);
    }
}
