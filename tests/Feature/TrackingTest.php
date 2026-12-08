<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    private function post_event($s, array $data)
    {
        return $this->postJson("/api/shipments/{$s->id}/tracking", $data + ['occurred_at' => now()->subMinute()->toIso8601String()]);
    }

    public function test_full_lifecycle_updates_status_and_timestamps(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op);
        Sanctum::actingAs($op);

        $t0 = now()->subHours(5)->startOfSecond();
        $this->post_event($s, ['event_type' => 'STATUS_CHANGE', 'status' => 'BOOKED', 'occurred_at' => $t0->toIso8601String()])->assertCreated()->assertJsonPath('data.status', 'BOOKED');
        $this->post_event($s, ['event_type' => 'STATUS_CHANGE', 'status' => 'PICKED_UP', 'occurred_at' => $t0->copy()->addHour()->toIso8601String()])->assertCreated();
        $this->post_event($s, ['event_type' => 'STATUS_CHANGE', 'status' => 'IN_TRANSIT', 'occurred_at' => $t0->copy()->addHours(2)->toIso8601String()])->assertCreated();
        $this->post_event($s, ['event_type' => 'STATUS_CHANGE', 'status' => 'DELIVERED', 'occurred_at' => $t0->copy()->addHours(4)->toIso8601String()])->assertCreated();

        $s->refresh();
        $this->assertSame('DELIVERED', $s->status->value);
        $this->assertTrue($s->actual_departure_at->equalTo($t0->copy()->addHour()));
        $this->assertTrue($s->actual_arrival_at->equalTo($t0->copy()->addHours(4)));
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.status_changed', 'entity_id' => $s->id]);
    }

    public function test_invalid_transition_is_rejected_and_nothing_changes(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op);
        Sanctum::actingAs($op);

        $this->post_event($s, ['event_type' => 'STATUS_CHANGE', 'status' => 'DELIVERED'])
            ->assertStatus(422)->assertJsonPath('code', 'invalid_status_transition');
        $this->post_event($s, ['event_type' => 'STATUS_CHANGE', 'status' => 'IN_TRANSIT'])->assertStatus(422);

        $this->assertSame('CREATED', $s->fresh()->status->value);
        $this->assertCount(0, TrackingEvent::where('shipment_id', $s->id)->get());
    }

    public function test_terminal_shipment_rejects_new_events(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'DELIVERED']);
        Sanctum::actingAs($op);

        $this->post_event($s, ['event_type' => 'STATUS_CHANGE', 'status' => 'CREATED'])->assertStatus(422);
        $this->post_event($s, ['event_type' => 'CHECKPOINT'])->assertStatus(422);
    }

    public function test_cancel_only_before_pickup(): void
    {
        $op = $this->operator();
        $booked = $this->shipmentFor(null, $op, ['status' => 'BOOKED']);
        $picked = $this->shipmentFor(null, $op, ['status' => 'PICKED_UP']);
        Sanctum::actingAs($op);

        $this->post_event($booked, ['event_type' => 'STATUS_CHANGE', 'status' => 'CANCELLED'])->assertCreated();
        $this->post_event($picked, ['event_type' => 'STATUS_CHANGE', 'status' => 'CANCELLED'])->assertStatus(422);
    }

    public function test_checkpoint_only_when_picked_up_or_in_transit(): void
    {
        $op = $this->operator();
        $created = $this->shipmentFor(null, $op);
        $transit = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($op);

        $this->post_event($created, ['event_type' => 'CHECKPOINT'])->assertStatus(422)->assertJsonPath('code', 'invalid_event_for_status');
        $this->post_event($transit, ['event_type' => 'CHECKPOINT', 'description' => 'Passed canal'])->assertCreated()->assertJsonPath('data.status', 'IN_TRANSIT');
    }

    public function test_event_time_must_not_precede_latest_event_or_be_in_the_future(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($op);

        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'occurred_at' => now()->subHour()->toIso8601String()])->assertCreated();
        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'occurred_at' => now()->subHours(2)->toIso8601String()])
            ->assertStatus(422)->assertJsonPath('code', 'invalid_event_time');
        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'occurred_at' => now()->addHours(3)->toIso8601String()])
            ->assertStatus(422)->assertJsonPath('code', 'invalid_event_time');
    }

    public function test_validation_of_event_payload(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op);
        Sanctum::actingAs($op);

        $this->postJson("/api/shipments/{$s->id}/tracking", [])->assertStatus(422)->assertJsonValidationErrors(['event_type', 'occurred_at']);
        $this->post_event($s, ['event_type' => 'STATUS_CHANGE'])->assertJsonValidationErrors('status');
        $this->post_event($s, ['event_type' => 'STATUS_CHANGE', 'status' => 'FLYING'])->assertJsonValidationErrors('status');
        $this->post_event($s, ['event_type' => 'EXCEPTION'])->assertJsonValidationErrors('event_type');
        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'latitude' => 95, 'longitude' => 10])->assertJsonValidationErrors('latitude');
        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'latitude' => 10])->assertJsonValidationErrors('longitude');
        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'location_id' => 99999])->assertJsonValidationErrors('location_id');
    }

    public function test_tracking_endpoint_returns_chronological_timeline_and_current_location(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        $a = Location::factory()->create(['latitude' => 1.0, 'longitude' => 100.0]);
        $b = Location::factory()->create(['latitude' => 5.0, 'longitude' => 90.0]);
        Sanctum::actingAs($op);

        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'location_id' => $a->id, 'occurred_at' => now()->subHours(3)->toIso8601String()])->assertCreated();
        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'description' => 'no coords', 'occurred_at' => now()->subHours(2)->toIso8601String()])->assertCreated();
        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'location_id' => $b->id, 'occurred_at' => now()->subHour()->toIso8601String()])->assertCreated();

        $res = $this->getJson("/api/shipments/{$s->id}/tracking")->assertOk();
        $times = collect($res->json('data'))->pluck('occurred_at');
        $this->assertSame($times->sort()->values()->all(), $times->all());
        $this->assertEquals(5.0, $res->json('meta.current_location.latitude'));  // latest event WITH coordinates
        $this->assertSame($b->id, $res->json('meta.current_location.location.id'));
        $this->assertNotNull($res->json('meta.shipment.origin.latitude'));
        $this->assertSame($b->id, $s->currentLocationEvent()->location_id);
    }

    public function test_coordinates_default_from_location_and_can_be_overridden(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        $loc = Location::factory()->create(['latitude' => 10.5, 'longitude' => 20.5]);
        Sanctum::actingAs($op);

        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'location_id' => $loc->id, 'occurred_at' => now()->subHours(2)->toIso8601String()])
            ->assertJsonPath('data.latitude', 10.5);
        $this->post_event($s, ['event_type' => 'CHECKPOINT', 'latitude' => 11.1, 'longitude' => 21.1])->assertJsonPath('data.longitude', 21.1);
    }

    public function test_tracking_events_are_immutable(): void
    {
        $s = $this->shipmentFor(null, null, ['status' => 'IN_TRANSIT']);
        $event = $s->trackingEvents()->create(['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'occurred_at' => now()->subHour(), 'description' => 'x']);

        $this->expectException(\LogicException::class);
        $event->update(['description' => 'tampered']);
    }

    public function test_status_change_notifies_customer_operator_and_admins_but_not_the_actor(): void
    {
        $admin = $this->admin();
        $op = $this->operator();
        $customer = $this->customer();
        $s = $this->shipmentFor($customer, $op);
        Sanctum::actingAs($op);

        $this->post_event($s, ['event_type' => 'STATUS_CHANGE', 'status' => 'BOOKED'])->assertCreated();

        $this->assertCount(1, $customer->notifications);
        $this->assertCount(1, $admin->notifications);
        $this->assertCount(0, $op->notifications);
        $this->assertStringContainsString('Booked', $customer->notifications->first()->data['title']);
    }

    public function test_admin_can_reopen_delivered_shipment_with_reason(): void
    {
        $admin = $this->admin();
        $s = $this->shipmentFor(null, null, ['status' => 'DELIVERED', 'actual_arrival_at' => now()->subDay()]);
        Sanctum::actingAs($admin);

        $this->postJson("/api/shipments/{$s->id}/reopen", [])->assertStatus(422)->assertJsonValidationErrors('reason');
        $this->postJson("/api/shipments/{$s->id}/reopen", ['reason' => 'Delivered to wrong consignee'])->assertOk()->assertJsonPath('data.status', 'IN_TRANSIT');

        $this->assertNull($s->fresh()->actual_arrival_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.reopened', 'entity_id' => $s->id]);

        $notDelivered = $this->shipmentFor(null, null, ['status' => 'IN_TRANSIT']);
        $this->postJson("/api/shipments/{$notDelivered->id}/reopen", ['reason' => 'something'])->assertStatus(422);
    }

    public function test_web_form_adds_event_and_shows_business_error(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op);
        $this->actingAs($op);

        $this->post("/shipments/{$s->id}/tracking", ['event_type' => 'STATUS_CHANGE', 'status' => 'BOOKED', 'occurred_at' => now()->subMinute()->format('Y-m-d\TH:i')])
            ->assertSessionHas('success');
        $this->assertSame('BOOKED', $s->fresh()->status->value);

        $this->post("/shipments/{$s->id}/tracking", ['event_type' => 'STATUS_CHANGE', 'status' => 'DELIVERED', 'occurred_at' => now()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('tracking');
    }
}
