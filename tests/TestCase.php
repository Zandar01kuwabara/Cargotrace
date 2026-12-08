<?php

namespace Tests;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite(); // tests do not need the compiled frontend assets
        Http::preventStrayRequests(); // external APIs are always faked in tests
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function operator(): User
    {
        return User::factory()->operator()->create();
    }

    protected function customer(): User
    {
        return User::factory()->customer()->create();
    }

    /** A shipment in CREATED status managed by $operator (default: a new one). */
    protected function shipmentFor(?User $customer = null, ?User $operator = null, array $attrs = []): Shipment
    {
        $operator ??= $this->operator();
        $factory = Shipment::factory()->operatedBy($operator);

        return $factory->create(array_merge(['customer_id' => ($customer ?? $this->customer())->id], $attrs));
    }

    /** Valid payload for POST /api/shipments. */
    protected function shipmentPayload(User $customer, array $override = []): array
    {
        $carrier = \App\Models\Carrier::factory()->create();
        [$a, $b] = \App\Models\Location::factory()->count(2)->create();

        return array_merge([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $a->id,
            'destination_id' => $b->id,
            'cargo_type' => 'CONTAINER',
            'weight_kg' => 1500.5,
            'volume_cbm' => 12.3,
            'expected_departure_at' => now()->addDay()->toIso8601String(),
            'expected_arrival_at' => now()->addDays(15)->toIso8601String(),
            'items' => [['description' => 'Laptops', 'quantity' => 10, 'unit' => 'pcs', 'weight_kg' => 20]],
        ], $override);
    }
}
