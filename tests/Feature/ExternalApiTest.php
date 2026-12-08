<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExternalApiTest extends TestCase
{
    private const NOMINATIM = 'nominatim.openstreetmap.org/*';
    private const METEO = 'api.open-meteo.com/*';

    public function test_geocoding_success_maps_results_and_sends_user_agent(): void
    {
        Http::fake([self::NOMINATIM => Http::response([
            ['lat' => '-6.1050', 'lon' => '106.8800', 'display_name' => 'Tanjung Priok, Jakarta', 'address' => ['country_code' => 'id', 'city' => 'Jakarta']],
            ['display_name' => 'broken row without coordinates'],
        ])]);
        Sanctum::actingAs($this->operator());

        $this->getJson('/api/geocode?q=Tanjung Priok')->assertOk()
            ->assertJsonPath('ok', true)->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.latitude', -6.105)->assertJsonPath('results.0.country_code', 'ID');

        Http::assertSent(fn (Request $r) => $r->hasHeader('User-Agent') && str_contains($r->header('User-Agent')[0], 'CargoTrace') && $r['format'] === 'jsonv2');
    }

    public function test_geocoding_empty_result_is_not_an_error(): void
    {
        Http::fake([self::NOMINATIM => Http::response([])]);

        $r = app(GeocodingService::class)->search('Nowhere land');
        $this->assertTrue($r['ok']);
        $this->assertSame([], $r['results']);
    }

    public function test_geocoding_upstream_error_and_timeout_are_handled_gracefully(): void
    {
        Http::fake([self::NOMINATIM => Http::response('oops', 500)]);
        $r = app(GeocodingService::class)->search('Jakarta port');
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('500', $r['error']);

        Http::fake([self::NOMINATIM => fn () => throw new ConnectionException('timeout')]);
        $r = app(GeocodingService::class)->search('Surabaya port');
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('unreachable', $r['error']);

        Sanctum::actingAs($this->operator());
        $this->getJson('/api/geocode?q=Medan port')->assertStatus(502)->assertJsonPath('ok', false);
    }

    public function test_geocoding_results_are_cached(): void
    {
        Http::fake([self::NOMINATIM => Http::response([['lat' => '1', 'lon' => '2', 'display_name' => 'X']])]);
        $svc = app(GeocodingService::class);

        $svc->search('Cache me');
        $svc->search('Cache me');

        Http::assertSentCount(1);
    }

    public function test_geocoding_validates_query(): void
    {
        Sanctum::actingAs($this->operator());
        $this->getJson('/api/geocode')->assertStatus(422)->assertJsonValidationErrors('q');
        $this->getJson('/api/geocode?q=ab')->assertStatus(422);
    }

    public function test_weather_for_current_location(): void
    {
        Http::fake([self::METEO => Http::response(['current' => ['time' => '2026-12-01T10:00', 'temperature_2m' => 29.4, 'wind_speed_10m' => 12.1, 'precipitation' => 0.2, 'weather_code' => 63]])]);
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        $loc = Location::factory()->create(['name' => 'Colombo', 'latitude' => 6.9, 'longitude' => 79.8]);
        $s->trackingEvents()->create(['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'occurred_at' => now()->subHour(), 'location_id' => $loc->id, 'latitude' => 6.9, 'longitude' => 79.8]);
        Sanctum::actingAs($op);

        $this->getJson("/api/shipments/{$s->id}/weather")->assertOk()
            ->assertJsonPath('ok', true)->assertJsonPath('data.condition', 'Rain')->assertJsonPath('data.temperature_c', 29.4)
            ->assertJsonPath('location', 'Colombo')
            ->assertJsonPath('disclaimer', 'Weather is contextual information only and is not a prediction or proof of delay.');

        Http::assertSent(fn (Request $r) => abs((float) $r['latitude'] - 6.9) < 0.01);
    }

    public function test_weather_failure_modes(): void
    {
        $svc = app(WeatherService::class);

        Http::fake([self::METEO => Http::sequence()
            ->push('bad gateway', 502)
            ->push(['unexpected' => true])
            ->pushFailedConnection('boom')]);

        $this->assertStringContainsString('HTTP 502', $svc->current(1.0, 2.0)['error']);
        $this->assertStringContainsString('No weather data', $svc->current(3.0, 4.0)['error']);
        $this->assertStringContainsString('unreachable', $svc->current(5.0, 6.0)['error']);
    }

    public function test_weather_endpoint_without_any_located_event_does_not_call_the_api(): void
    {
        Http::fake();
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op);
        Sanctum::actingAs($op);

        $this->getJson("/api/shipments/{$s->id}/weather")->assertOk()->assertJsonPath('ok', false);
        Http::assertNothingSent();
    }

    public function test_weather_upstream_error_returns_502_but_json(): void
    {
        Http::fake([self::METEO => Http::response('x', 500)]);
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        $s->trackingEvents()->create(['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'occurred_at' => now()->subHour(), 'latitude' => 1, 'longitude' => 2]);
        Sanctum::actingAs($op);

        $this->getJson("/api/shipments/{$s->id}/weather")->assertStatus(502)->assertJsonPath('ok', false)->assertJsonMissingPath('trace');
    }
}
