<?php

namespace Modules\OpenSimCore\Services;

use App\Models\Airport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Airline records only. A runway direction does not establish a path or threshold position. */
final class StationData
{
    public static function getConnection(): ?\PDO { return null; }
    public static function isConnected(): bool { return false; }
    public static function getMetadata(): array
    {
        return ['connected'=>false, 'cycle'=>null, 'provider'=>'Airline airport directory',
            'valid_through'=>null, 'last_loaded'=>null];
    }

    public static function getStationFacilities(string $icao): ?array { return null; }
    public static function getProcedurePath(string $icao, string $runway, string $kind, string $name): array { return []; }
    public static function decodeRoute(string $route, ?string $depIcao = null, ?string $arrIcao = null): array
    {
        return ['waypoints'=>[]];
    }

    /** Explicit airline entries (even closed or pending review) supersede the entire snapshot airport. */
    public static function directions(string $icao): array
    {
        $icao = strtoupper(trim($icao));
        if (!preg_match('/^[A-Z0-9]{3,4}$/D', $icao)) return [];
        if (Schema::hasTable('opensim_charter_runways')) {
            $rows = DB::table('opensim_charter_runways')->where('airport_id', $icao)
                ->orderBy('designator')->get();
            if ($rows->isNotEmpty()) return $rows->map(fn ($row) => (array) $row)->all();
        }

        // Optional public-domain OurAirports snapshot. No download or network lookup.
        $path = storage_path('app/opensim/ourairports-runways.sqlite');
        if (!is_file($path) || !extension_loaded('pdo_sqlite')) return [];
        try {
            $db = new \PDO('sqlite:'.$path, null, null, [
                \PDO::SQLITE_ATTR_OPEN_FLAGS => \PDO::SQLITE_OPEN_READONLY,
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ]);
            $query = $db->prepare('SELECT * FROM runways WHERE airport = ?');
            $query->execute([$icao]);
            $directions = [];
            foreach ($query->fetchAll(\PDO::FETCH_ASSOC) as $strip) {
                foreach (['le', 'he'] as $end) {
                    $name = strtoupper(trim((string) $strip[$end.'_ident']));
                    if (!preg_match('/^(?:0?[1-9]|[12][0-9]|3[0-6])[LRC]?$/D', $name)) continue;
                    $offset = $strip[$end.'_displaced_ft'];
                    $length = $strip['length_ft'];
                    $directions[] = [
                        'designator'=>$name, 'surface'=>$strip['surface'], 'closed'=>$strip['closed'] ?? true,
                        'length'=>$length, 'width'=>$strip['width_ft'], 'offset_threshold'=>$offset,
                        'source'=>'OurAirports',
                        // Conservative simulation screen only. This is not a published LDA.
                        'landing_limit_m'=>isset($length, $offset) ? max(0, $length - max(0, $offset)) * 0.3048 : null,
                    ];
                }
            }
            return $directions;
        } catch (\PDOException $error) {
            report($error);
            return [];
        }
    }

    public static function getStationProcedures(string $icao): array
    {
        $result = ['runways'=>[], 'sids'=>[], 'stars'=>[], 'approaches'=>[]];
        foreach (self::directions($icao) as $direction) {
            $row = (object) $direction;
            if ($row->closed) continue;
            $result['runways'][] = [
                'name'=>$row->designator, 'surface'=>$row->surface,
                'length'=>isset($row->length_m) ? (int) round($row->length_m / 0.3048) : ($row->length ?? null),
                'width'=>isset($row->width_m) ? (int) round($row->width_m / 0.3048) : ($row->width ?? null),
                'tora_m'=>$row->tora_m ?? null, 'lda_m'=>$row->lda_m ?? null,
                'heading'=>null, 'offset_threshold'=>$row->offset_threshold ?? null, 'source'=>$row->source ?? 'Airline', 'edge_light'=>null, 'center_light'=>null,
                'app_light_system_type'=>null, 'has_touchdown_lights'=>null, 'is_takeoff'=>null,
                'is_landing'=>null, 'ils_ident'=>null, 'ils_frequency'=>null,
            ];
        }
        return $result;
    }

    public function read(string $icao): array
    {
        $icao = strtoupper(trim($icao));
        $result = ['icao'=>$icao, 'source'=>null, 'layers'=>array_fill_keys(
            ['runways','taxiways','stands','helipads','aprons'], []), 'truncated'=>[], 'excluded'=>0];
        $airport = preg_match('/^[A-Z0-9]{3,4}$/D', $icao) ? Airport::find($icao) : null;
        if ($airport && is_numeric($airport->lat) && is_numeric($airport->lon)) {
            $result['center'] = [(float) $airport->lat, (float) $airport->lon];
        }
        return $result;
    }
}
