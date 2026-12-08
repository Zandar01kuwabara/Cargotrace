<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Geocoding through Nominatim (OpenStreetMap) with Laravel's HTTP client.
 * Handles timeouts, error responses and empty results without throwing.
 * Usage policy: identify the app (User-Agent), max ~1 request/second, cache results.
 */
class GeocodingService
{
    /**
     * @return array{ok: bool, results: array<int, array<string, mixed>>, error: string|null}
     */
    public function search(string $query, int $limit = 5): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 3) {
            return ['ok' => false, 'results' => [], 'error' => 'Query must be at least 3 characters.'];
        }

        $cfg = config('cargotrace.geocoding');
        $cacheKey = 'geocode:'.md5(mb_strtolower($query).$limit);

        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        try {
            $response = Http::baseUrl($cfg['base_url'])
                ->timeout($cfg['timeout'])
                ->acceptJson()
                ->withUserAgent($cfg['user_agent'])
                ->get('/search', array_filter([
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => $limit,
                    'addressdetails' => 1,
                    'email' => $cfg['email'],
                    'key' => $cfg['api_key'],
                ]));
        } catch (Throwable $e) { // timeouts / connection errors
            report($e);

            return ['ok' => false, 'results' => [], 'error' => 'The geocoding service is unreachable or timed out. Please try again later.'];
        }

        if ($response->failed()) {
            return ['ok' => false, 'results' => [], 'error' => "The geocoding service returned an error (HTTP {$response->status()})."];
        }

        $rows = $response->json();
        if (! is_array($rows) || $rows === []) {
            return ['ok' => true, 'results' => [], 'error' => null]; // empty data is a valid answer
        }

        $results = collect($rows)
            ->filter(fn ($r) => isset($r['lat'], $r['lon']))
            ->map(fn ($r) => [
                'display_name' => $r['display_name'] ?? $query,
                'latitude' => round((float) $r['lat'], 7),
                'longitude' => round((float) $r['lon'], 7),
                'country_code' => strtoupper($r['address']['country_code'] ?? ''),
                'city' => $r['address']['city'] ?? $r['address']['town'] ?? $r['address']['state'] ?? null,
            ])->values()->all();

        $payload = ['ok' => true, 'results' => $results, 'error' => null];
        Cache::put($cacheKey, $payload, now()->addHours(12));

        return $payload;
    }
}
