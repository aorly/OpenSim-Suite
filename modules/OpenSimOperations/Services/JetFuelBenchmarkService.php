<?php

namespace Modules\OpenSimOperations\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class JetFuelBenchmarkService
{
    private const CACHE_KEY = 'jetsgo_jet_fuel_benchmark_v2';
    private const LITRES_PER_BARREL = 158.987294928;
    private const ASSUMED_KG_PER_LITRE = 0.8;

    public function latest(): ?array
    {
        $previous = Cache::get(self::CACHE_KEY);
        if (is_array($previous) && now()->timestamp < ($previous['refresh_after'] ?? 0)) {
            return $previous;
        }
        if (Cache::get(self::CACHE_KEY.'_retry_later')) {
            return is_array($previous) ? $previous : null;
        }

        try {
            $response = Http::timeout(6)->get('https://www.iata.org/fuelpricemonitor/');
            if (!$response->successful()) {
                throw new \RuntimeException('IATA returned HTTP '.$response->status());
            }

            $text = preg_replace('/\s+/u', ' ', html_entity_decode(preg_replace('/<[^>]*>/', ' ', $response->body()), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (!preg_match('/global average jet fuel price last week.{0,120}?\$\s*([0-9,.]+)\s*\/\s*bbl/i', $text, $matches)) {
                throw new \RuntimeException('IATA price was absent from the monitor');
            }

            $usdPerBarrel = (float) str_replace(',', '', $matches[1]);
            if ($usdPerBarrel < 10 || $usdPerBarrel > 500) {
                throw new \RuntimeException('IATA price was outside the expected range');
            }

            $usdPerKg = $usdPerBarrel / (self::LITRES_PER_BARREL * self::ASSUMED_KG_PER_LITRE);
            $quote = [
                'usd_per_barrel' => $usdPerBarrel,
                'usd_per_kg' => $usdPerKg,
                'eur_per_kg' => null,
                'usd_per_eur' => null,
                'fx_date' => null,
                'checked_at' => now()->toIso8601String(),
                'refresh_after' => now()->addHours(12)->timestamp,
            ];

            try {
                $exchange = Http::timeout(5)->get('https://data-api.ecb.europa.eu/service/data/EXR/D.USD.EUR.SP00.A', [
                    'lastNObservations' => 1,
                    'format' => 'csvdata',
                ]);
                if ($exchange->successful()) {
                    $lines = preg_split('/\r\n|\r|\n/', trim($exchange->body()));
                    if (count($lines) >= 2) {
                        $headers = str_getcsv($lines[0]);
                        $values = str_getcsv($lines[1]);
                        $row = count($headers) === count($values) ? array_combine($headers, $values) : [];
                        $rate = (float) ($row['OBS_VALUE'] ?? 0);
                        $date = $row['TIME_PERIOD'] ?? null;
                        if ($rate > 0.5 && $rate < 2.5 && $date && strtotime($date) >= now()->subDays(10)->timestamp) {
                            $quote['usd_per_eur'] = $rate;
                            $quote['eur_per_kg'] = $usdPerKg / $rate;
                            $quote['fx_date'] = $date;
                        }
                    }
                }
            } catch (\Throwable $exception) {
                Log::warning('Jet fuel benchmark currency conversion unavailable', ['error' => $exception->getMessage()]);
            }

            Cache::put(self::CACHE_KEY, $quote, now()->addDays(7));

            return $quote;
        } catch (\Throwable $exception) {
            Log::warning('Jet fuel benchmark unavailable', ['error' => $exception->getMessage()]);
            Cache::put(self::CACHE_KEY.'_retry_later', true, now()->addMinutes(30));

            return is_array($previous) ? $previous : null;
        }
    }
}
