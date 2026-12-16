<?php

namespace Modules\OpenSimAcars\Services;

use App\Models\Airport;
use Illuminate\Support\Facades\Storage;

class AcarsAiracPackService
{
    public function getManifest(): array
    {
        $cycle = $this->resolveActiveCycle();
        $disk = Storage::disk('local');
        $relPath = $this->packRelativePath($cycle);

        if (!$disk->exists($relPath) || $disk->lastModified($relPath)<now('UTC')->startOfDay()->timestamp) {
            $this->buildPack($cycle);
        }

        $exists = $disk->exists($relPath);
        $sha = $exists ? 'sha256:'.hash('sha256', $disk->get($relPath)) : config('opensimacars.airac.pack_sha256');
        $size = $exists ? $disk->size($relPath) : (int) config('opensimacars.airac.pack_size_bytes', 0);

        return [
            'cycle' => $cycle,
            'source' => 'phpvms_airports',
            'pack_url' => config('opensimacars.airac.pack_url') ?: route('opensimacars.api.airac.pack'),
            'pack_sha256' => $sha,
            'pack_size_bytes' => $size,
        ];
    }

    public function getPackContents(): array
    {
        $cycle = $this->resolveActiveCycle();
        $disk = Storage::disk('local');
        $relPath = $this->packRelativePath($cycle);

        if (!$disk->exists($relPath) || $disk->lastModified($relPath)<now('UTC')->startOfDay()->timestamp) {
            $this->buildPack($cycle);
        }

        $bytes = $disk->get($relPath);

        return [
            'cycle' => $cycle,
            'bytes' => $bytes,
            'sha256' => 'sha256:'.hash('sha256', $bytes),
            'filename' => "airac-{$cycle}.pack.gz",
        ];
    }

    public function buildPack(string $cycle): void
    {
        $airports = $this->loadAirports();

        $payload = [
            'cycle' => $cycle,
            'generated_at' => gmdate('c'),
            'source' => 'phpvms_airports',
            'airports' => $airports,
        ];

        $gz = gzencode(json_encode($payload, JSON_UNESCAPED_SLASHES), 6);
        Storage::disk('local')->put($this->packRelativePath($cycle), $gz);
    }

    private function resolveActiveCycle(): string
    {
        $cycle = config('opensimacars.airac.cycle');
        if (is_callable($cycle) && !is_string($cycle)) $cycle = $cycle();
        return is_string($cycle) && preg_match('/^[0-9]{4}$/D', $cycle)
            ? $cycle : 'local-'.now('UTC')->format('Ymd');
    }

    private function loadAirports(): array
    {
        $rows = Airport::query()
            ->select(['icao', 'name', 'lat', 'lon', 'elevation'])
            ->whereNotNull('lat')
            ->whereNotNull('lon')
            ->orderBy('icao')
            ->get();

        $result = [];
        foreach ($rows as $ap) {
            $result[] = [
                'icao' => strtoupper((string) $ap->icao),
                'name' => (string) $ap->name,
                'lat' => round((float) $ap->lat, 5),
                'lon' => round((float) $ap->lon, 5),
                'elev_ft' => (int) ($ap->elevation ?? 0),
            ];
        }

        return $result;
    }

    private function packRelativePath(string $cycle): string
    {
        return 'opensim-airports/airports.pack.gz';
    }
}
