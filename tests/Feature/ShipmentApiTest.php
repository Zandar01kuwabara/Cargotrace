<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Shipment;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    public function test_operator_can_create_shipment_and_initial_state_is_set_by_backend(): void
    {
        $op = $this->operator();
        $customer = $this->customer();
        Sanctum::actingAs($op);

        $res = $this->postJson('/api/shipments', $this->shipmentPayload($customer, ['status' => 'DELIVERED', 'is_delayed' => true, 'shipment_number' => 'HACK']))
            ->assertCreated()
            ->assertJsonPath('data.status', 'CREATED')
            ->assertJsonPath('data.delay.is_delayed', false)
            ->assertJsonPath('data.operator.id', $op->id);

        $number = $res->json('data.shipment_number');
        $this->assertStringStartsWith('CT-', $number);
        $this->assertNotSame('HACK', $number);

        $shipment = Shipment::firstOrFail();
        $this->assertCount(1, $shipment->items);
        $this->assertCount(1, $shipment->trackingEvents);   // initial "created" event
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.created', 'entity_id' => $shipment->id, 'user_id' => $op->id]);
    }

    public function test_create_validation_errors(): void
    {
        Sanctum::actingAs($this->operator());
        $customer = $this->customer();
        $p = $this->shipmentPayload($customer);

        $this->postJson('/api/shipments', [])->assertStatus(422)->assertJsonValidationErrors(['customer_id', 'carrier_id', 'origin_id', 'cargo_type', 'weight_kg', 'expected_arrival_at']);

        $this->postJson('/api/shipments', array_merge($p, ['destination_id' => $p['origin_id']]))->assertJsonValidationErrors('destination_id');
        $this->postJson('/api/shipments', array_merge($p, ['expected_arrival_at' => now()->toIso8601String(), 'expected_departure_at' => now()->addDay()->toIso8601String()]))->assertJsonValidationErrors('expected_arrival_at');
        $this->postJson('/api/shipments', array_merge($p, ['weight_kg' => -5]))->assertJsonValidationErrors('weight_kg');
        $this->postJson('/api/shipments', array_merge($p, ['cargo_type' => 'NUCLEAR']))->assertJsonValidationErrors('cargo_type');
        $this->postJson('/api/shipments', array_merge($p, ['customer_id' => $this->operator()->id]))->assertJsonValidationErrors('customer_id');

        Carrier::query()->update(['is_active' => false]);
        $this->postJson('/api/shipments', $p)->assertJsonValidationErrors('carrier_id');
    }

    public function test_show_includes_delay_evaluation(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op);
        Sanctum::actingAs($op);

        $this->getJson("/api/shipments/{$s->id}")->assertOk()
            ->assertJsonPath('data.id', $s->id)
            ->assertJsonStructure(['data' => ['delay_evaluation' => ['delayed', 'reason', 'severity']]]);
    }

    public function test_update_does_not_allow_status_change(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op);
        Sanctum::actingAs($op);

        $this->patchJson("/api/shipments/{$s->id}", ['status' => 'DELIVERED', 'notes' => 'updated'])->assertOk()->assertJsonPath('data.status', 'CREATED');
        $this->assertSame('updated', $s->fresh()->notes);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.updated', 'entity_id' => $s->id]);
    }

    public function test_updating_eta_recomputes_delay(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op);
        Sanctum::actingAs($op);

        $eta = $s->expected_arrival_at->copy()->addHours(10)->toIso8601String();
        $this->patchJson("/api/shipments/{$s->id}", ['estimated_arrival_at' => $eta])->assertOk()
            ->assertJsonPath('data.delay.is_delayed', true)->assertJsonPath('data.delay.severity', 'MEDIUM')->assertJsonPath('data.delay.delay_minutes', 600);
    }

    public function test_finalised_shipment_cannot_be_updated(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'DELIVERED']);
        Sanctum::actingAs($op);

        $this->patchJson("/api/shipments/{$s->id}", ['notes' => 'x'])->assertStatus(422)->assertJsonPath('code', 'shipment_finalised');
    }

    public function test_delete_rules(): void
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);

        $created = $this->shipmentFor();
        $this->deleteJson("/api/shipments/{$created->id}")->assertOk();
        $this->assertSoftDeleted($created);
        $this->getJson("/api/shipments/{$created->id}")->assertNotFound();

        $inTransit = $this->shipmentFor(null, null, ['status' => 'IN_TRANSIT']);
        $this->deleteJson("/api/shipments/{$inTransit->id}")->assertStatus(422)->assertJsonPath('code', 'shipment_not_deletable');
    }

    public function test_pagination_structure_and_per_page_limit(): void
    {
        $op = $this->operator();
        Shipment::factory()->count(12)->operatedBy($op)->create();
        Sanctum::actingAs($op);

        $this->getJson('/api/shipments?per_page=5')->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('meta.total', 12)->assertJsonPath('meta.per_page', 5);
        $this->getJson('/api/shipments?per_page=500')->assertStatus(422)->assertJsonValidationErrors('per_page');
    }

    public function test_search_filter_and_sort(): void
    {
        $op = $this->operator();
        $carrierA = Carrier::factory()->create();
        $a = Shipment::factory()->operatedBy($op)->create(['carrier_id' => $carrierA->id, 'reference_number' => 'PO-ALPHA']);
        $b = Shipment::factory()->operatedBy($op)->status(\App\Enums\ShipmentStatus::InTransit)->create(['reference_number' => 'PO-BETA', 'expected_departure_at' => now()->addDays(30), 'expected_arrival_at' => now()->addDays(40)]);
        $b->forceFill(['is_delayed' => true, 'delay_minutes' => 300])->save();
        Sanctum::actingAs($op);

        $ids = fn (string $qs) => collect($this->getJson("/api/shipments?$qs")->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([$a->id], $ids('q=ALPHA'));
        $this->assertSame([$a->id], $ids('q='.$a->shipment_number));
        $this->assertSame([$b->id], $ids('status=IN_TRANSIT'));
        $this->assertSame([$a->id], $ids('carrier_id='.$carrierA->id));
        $this->assertSame([$b->id], $ids('delay=delayed'));
        $this->assertSame([$a->id], $ids('delay=on_time'));
        $this->assertSame([$b->id], $ids('date_from='.now()->addDays(20)->toDateString()));
        $this->assertSame([$a->id], $ids('date_to='.now()->addDays(10)->toDateString()));
        $this->assertSame([$a->id, $b->id], $ids('sort=expected_departure_at&direction=asc'));
        $this->assertSame([$b->id, $a->id], $ids('sort=expected_departure_at&direction=desc'));
        $this->assertSame([], $ids('q=NOTHING'));
        $this->getJson('/api/shipments?status=BOGUS')->assertStatus(422);
    }

    public function test_search_is_safe_against_sql_injection_and_wildcards(): void
    {
        $op = $this->operator();
        Shipment::factory()->count(2)->operatedBy($op)->create();
        Sanctum::actingAs($op);

        $this->getJson("/api/shipments?q=".urlencode("' OR 1=1 --"))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/shipments?q=%25')->assertOk()->assertJsonCount(0, 'data'); // a literal "%" must not match everything
        $this->getJson('/api/shipments?sort='.urlencode('id; DROP TABLE shipments'))->assertOk();
        $this->assertDatabaseCount('shipments', 2);
    }

    public function test_carrier_and_location_crud_for_admin(): void
    {
        Sanctum::actingAs($this->admin());

        $c = $this->postJson('/api/carriers', ['name' => 'Test Lines', 'code' => 'tst', 'mode' => 'SEA'])->assertCreated()->assertJsonPath('data.code', 'TST')->json('data.id');
        $this->postJson('/api/carriers', ['name' => 'Other', 'code' => 'TST', 'mode' => 'SEA'])->assertJsonValidationErrors('code');
        $this->putJson("/api/carriers/$c", ['name' => 'Test Lines 2', 'code' => 'TST', 'mode' => 'AIR'])->assertOk()->assertJsonPath('data.mode', 'AIR');
        $this->getJson('/api/carriers')->assertOk()->assertJsonCount(1, 'data');

        $l = $this->postJson('/api/locations', ['name' => 'Somewhere', 'code' => 'ZZZZZ', 'type' => 'PORT', 'country' => 'id', 'latitude' => 1.5, 'longitude' => 100.2])->assertCreated()->json('data.id');
        $this->postJson('/api/locations', ['name' => 'Bad', 'code' => 'BAD', 'type' => 'PORT', 'country' => 'ID', 'latitude' => 120, 'longitude' => 100])->assertJsonValidationErrors('latitude');

        $this->deleteJson("/api/locations/$l")->assertOk();
        $this->deleteJson("/api/carriers/$c")->assertOk();
    }

    public function test_carrier_in_use_cannot_be_deleted(): void
    {
        $s = $this->shipmentFor();
        Sanctum::actingAs($this->admin());

        $this->deleteJson("/api/carriers/{$s->carrier_id}")->assertStatus(422)->assertJsonPath('code', 'resource_in_use');
    }
}
