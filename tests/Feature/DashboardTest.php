<?php

namespace Tests\Feature;

use App\Models\Shipment;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_numbers_are_computed_from_the_database(): void
    {
        $op = $this->operator();
        $mk = fn (array $a) => Shipment::factory()->operatedBy($op)->create($a);

        $mk(['status' => 'IN_TRANSIT']);
        $mk(['status' => 'IN_TRANSIT', 'is_delayed' => true, 'delay_minutes' => 600, 'delay_severity' => 'MEDIUM']);
        $mk(['status' => 'DELIVERED']);
        $mk(['status' => 'DELIVERED', 'is_delayed' => true, 'delay_minutes' => 120, 'delay_severity' => 'LOW']);
        $mk(['status' => 'CANCELLED']);
        $withEx = $mk(['status' => 'IN_TRANSIT']);
        $withEx->exceptions()->forceCreate(['shipment_id' => $withEx->id, 'type' => 'DAMAGED', 'severity' => 'LOW', 'status' => 'OPEN', 'description' => 'x', 'detected_at' => now()]);
        $withEx->exceptions()->forceCreate(['shipment_id' => $withEx->id, 'type' => 'DAMAGED', 'severity' => 'LOW', 'status' => 'RESOLVED', 'description' => 'y', 'detected_at' => now()->subDay(), 'resolved_at' => now(), 'resolution_minutes' => 120]);

        Sanctum::actingAs($op);
        $d = $this->getJson('/api/dashboard')->assertOk()->json('data');

        $this->assertSame(6, $d['totals']['total_shipments']);
        $this->assertSame(3, $d['totals']['in_transit']);
        $this->assertSame(2, $d['totals']['delivered']);
        $this->assertSame(2, $d['totals']['delayed']);
        $this->assertSame(1, $d['totals']['open_exceptions']);
        $this->assertEquals(40.0, $d['rates']['delay_rate']);          // 2 delayed / 5 non-cancelled
        $this->assertEquals(20.0, $d['rates']['exception_rate']);      // 1 shipment with exceptions / 5
        $this->assertEquals(50.0, $d['rates']['on_time_delivery_rate']); // 1 of 2 delivered on time
        $this->assertEquals(6.0, $d['kpis']['average_delay_hours']);    // (600+120)/2 min = 360 min
        $this->assertEquals(2.0, $d['kpis']['average_exception_resolution_hours']);
        $this->assertSame(3, $d['by_status']['IN_TRANSIT']);
        $this->assertSame(1, $d['by_status']['CANCELLED']);
        $this->assertSame(0, $d['by_status']['BOOKED']);
    }

    public function test_empty_database_does_not_divide_by_zero(): void
    {
        Sanctum::actingAs($this->admin());
        $d = $this->getJson('/api/dashboard')->assertOk()->json('data');

        $this->assertEquals(0, $d['rates']['delay_rate']);
        $this->assertNull($d['rates']['on_time_delivery_rate']);
    }

    public function test_customer_dashboard_is_scoped_to_own_shipments(): void
    {
        $me = $this->customer();
        $this->shipmentFor($me, null, ['status' => 'IN_TRANSIT']);
        $this->shipmentFor($this->customer(), null, ['status' => 'IN_TRANSIT']);
        $this->shipmentFor($this->customer(), null, ['status' => 'DELIVERED']);
        Sanctum::actingAs($me);

        $this->getJson('/api/dashboard')->assertJsonPath('data.totals.total_shipments', 1)->assertJsonPath('data.totals.delivered', 0);
    }
}
