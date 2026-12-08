<?php

namespace Tests\Feature;

use App\Models\ShipmentException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExceptionTest extends TestCase
{
    private function payload(array $o = []): array
    {
        return $o + ['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Held at customs'];
    }

    public function test_operator_reports_exception_and_timeline_gets_exception_event(): void
    {
        $customer = $this->customer();
        $admin = $this->admin();
        $op = $this->operator();
        $s = $this->shipmentFor($customer, $op, ['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($op);

        $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload())
            ->assertCreated()->assertJsonPath('data.status', 'OPEN')->assertJsonPath('data.type', 'CUSTOMS_HOLD');

        $event = $s->trackingEvents()->where('is_exception', true)->first();
        $this->assertNotNull($event);
        $this->assertSame('EXCEPTION', $event->event_type->value);
        $this->assertStringContainsString('CUSTOMS_HOLD', $event->description);
        $this->assertSame('IN_TRANSIT', $s->fresh()->status->value); // exceptions do not change the status
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.reported']);
        $this->assertCount(1, $customer->notifications);
        $this->assertCount(1, $admin->notifications);
    }

    public function test_exception_validation(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($op);

        $this->postJson("/api/shipments/{$s->id}/exceptions", [])->assertStatus(422)->assertJsonValidationErrors(['type', 'severity', 'description']);
        $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload(['severity' => 'EXTREME']))->assertJsonValidationErrors('severity');
        $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload(['type' => 'ALIENS']))->assertJsonValidationErrors('type');
    }

    public function test_cannot_report_exception_on_cancelled_shipment(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'CANCELLED']);
        Sanctum::actingAs($op);

        $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload())->assertStatus(422)->assertJsonPath('code', 'shipment_cancelled');
        $this->assertDatabaseCount('shipment_exceptions', 0);
    }

    public function test_status_flow_and_resolution(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($op);

        $id = $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload(['detected_at' => now()->subHours(5)->toIso8601String()]))->json('data.id');

        $this->patchJson("/api/exceptions/$id", ['status' => 'INVESTIGATING'])->assertOk()->assertJsonPath('data.status', 'INVESTIGATING');
        $this->patchJson("/api/exceptions/$id", ['status' => 'RESOLVED'])->assertStatus(422)->assertJsonValidationErrors('resolution_notes');
        $res = $this->patchJson("/api/exceptions/$id", ['status' => 'RESOLVED', 'resolution_notes' => 'Documents provided'])->assertOk();

        $res->assertJsonPath('data.status', 'RESOLVED');
        $this->assertNotNull($res->json('data.resolved_at'));
        $this->assertEqualsWithDelta(300, $res->json('data.resolution_minutes'), 1);

        // RESOLVED is final.
        $this->patchJson("/api/exceptions/$id", ['status' => 'OPEN'])->assertStatus(422)->assertJsonPath('code', 'invalid_status_transition');
        $this->patchJson("/api/exceptions/$id", ['status' => 'INVESTIGATING'])->assertStatus(422);
        $this->patchJson("/api/exceptions/$id", ['severity' => 'LOW'])->assertStatus(422)->assertJsonPath('code', 'exception_resolved');
    }

    public function test_cannot_skip_backwards_from_investigating_to_open(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($op);
        $id = $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload())->json('data.id');
        $this->patchJson("/api/exceptions/$id", ['status' => 'INVESTIGATING'])->assertOk();

        $this->patchJson("/api/exceptions/$id", ['status' => 'OPEN'])->assertStatus(422);
    }

    public function test_only_the_managing_operator_or_admin_can_update_exceptions(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor($c = $this->customer(), $op, ['status' => 'IN_TRANSIT']);
        $ex = $s->exceptions()->forceCreate(['shipment_id' => $s->id, 'type' => 'DAMAGED', 'severity' => 'LOW', 'status' => 'OPEN', 'description' => 'd', 'detected_at' => now()]);

        Sanctum::actingAs($c);
        $this->patchJson("/api/exceptions/{$ex->id}", ['status' => 'INVESTIGATING'])->assertStatus(403);
        $this->getJson("/api/shipments/{$s->id}/exceptions")->assertOk()->assertJsonCount(1, 'data'); // owner can read

        Sanctum::actingAs($this->operator());
        $this->patchJson("/api/exceptions/{$ex->id}", ['status' => 'INVESTIGATING'])->assertStatus(403);

        Sanctum::actingAs($this->admin());
        $this->patchJson("/api/exceptions/{$ex->id}", ['status' => 'INVESTIGATING'])->assertOk();
    }

    public function test_web_flow_report_and_resolve(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        $this->actingAs($op);

        $this->post("/shipments/{$s->id}/exceptions", $this->payload())->assertSessionHas('success');
        $ex = ShipmentException::firstOrFail();

        $this->patch("/exceptions/{$ex->id}", ['status' => 'RESOLVED'])->assertSessionHasErrors();
        $this->patch("/exceptions/{$ex->id}", ['status' => 'RESOLVED', 'resolution_notes' => 'ok'])->assertSessionHas('success');
        $this->assertSame('RESOLVED', $ex->fresh()->status->value);
    }
}
