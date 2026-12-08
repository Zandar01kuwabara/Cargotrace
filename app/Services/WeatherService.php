<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Current weather at a coordinate through Open-Meteo.
 *
 * IMPORTANT: weather is contextual information only. It is NOT used as proof or
 * prediction of a delay (see brief); delay detection is done by EtaService.
 */
class WeatherService
{
    private const CODES = [
        0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
        45 => 'Fog', 48 => 'Rime fog', 51 => 'Light drizzle', 53 => 'Drizzle', 55 => 'Dense drizzle',
        61 => 'Light rain', 63 => 'Rain', 65 => 'Heavy rain', 71 => 'Light snow', 73 => 'Snow', 75 => 'Heavy snow',
        80 => 'Rain showers', 81 => 'Rain showers', 82 => 'Violent rain showers', 95 => 'Thunderstorm', 96 => 'Thunderstorm with hail', 99 => 'Thunderstorm with hail',
    ];

    /**
     * @return array{ok: bool, data: array<string, mixed>|null, error: string|null}
     */
    public function current(float $latitude, float $longitude): array
    {
        $cfg = config('cargotrace.weather');
        $cacheKey = sprintf('weather:%.2f:%.2f', $latitude, $longitude);

        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        try {
            $response = Http::baseUrl($cfg['base_url'])
                ->timeout($cfg['timeout'])
                ->acceptJson()
                ->get('/forecast', array_filter([
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,wind_speed_10m,precipitation,weather_code',
                    'apikey' => $cfg['api_key'],
                ]));
        } catch (Throwable $e) {
            report($e);

            return ['ok' => false, 'data' => null, 'error' => 'The weather service is unreachable or timed out.'];
        }

        if ($response->failed()) {
            return ['ok' => false, 'data' => null, 'error' => "The weather service returned an error (HTTP {$response->status()})."];
        }

        $current = $response->json('current');
        if (! is_array($current) || ! isset($current['temperature_2m'])) {
            return ['ok' => false, 'data' => null, 'error' => 'No weather data is available for this location.'];
        }

        $payload = ['ok' => true, 'error' => null, 'data' => [
            'temperature_c' => $current['temperature_2m'],
            'wind_kmh' => $current['wind_speed_10m'] ?? null,
            'precipitation_mm' => $current['precipitation'] ?? null,
            'condition' => self::CODES[$current['weather_code'] ?? -1] ?? 'Unknown',
            'observed_at' => $current['time'] ?? null,
            'source' => 'Open-Meteo',
        ]];

        Cache::put($cacheKey, $payload, now()->addMinutes(15));

        return $payload;
    }
}
