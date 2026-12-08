<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    public function test_customer_only_sees_own_shipments_in_list(): void
    {
        $me = $this->customer();
        $other = $this->customer();
        $mine = $this->shipmentFor($me);
        $this->shipmentFor($other);
        Sanctum::actingAs($me);

        $ids = collect($this->getJson('/api/shipments')->assertOk()->json('data'))->pluck('id');
        $this->assertSame([$mine->id], $ids->all());
    }

    public function test_customer_cannot_view_another_customers_shipment(): void
    {
        $theirs = $this->shipmentFor($this->customer());
        Sanctum::actingAs($this->customer());

        $this->getJson("/api/shipments/{$theirs->id}")->assertStatus(403)->assertJsonPath('code', 'forbidden');
        $this->getJson("/api/shipments/{$theirs->id}/tracking")->assertStatus(403);
        $this->getJson("/api/shipments/{$theirs->id}/exceptions")->assertStatus(403);
        $this->getJson("/api/shipments/{$theirs->id}/weather")->assertStatus(403);
    }

    public function test_customer_web_pages_are_protected_too(): void
    {
        $theirs = $this->shipmentFor($this->customer());
        $this->actingAs($this->customer());

        $this->get("/shipments/{$theirs->id}")->assertForbidden();
        $this->get('/shipments/create')->assertForbidden();
        $this->get('/carriers')->assertForbidden();
        $this->get('/locations')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/audit-logs')->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
    }

    public function test_customer_cannot_create_update_or_delete(): void
    {
        $me = $this->customer();
        $s = $this->shipmentFor($me);
        Sanctum::actingAs($me);

        $this->postJson('/api/shipments', $this->shipmentPayload($me))->assertStatus(403);
        $this->patchJson("/api/shipments/{$s->id}", ['notes' => 'x'])->assertStatus(403);
        $this->deleteJson("/api/shipments/{$s->id}")->assertStatus(403);
        $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'STATUS_CHANGE', 'status' => 'BOOKED', 'occurred_at' => now()->toIso8601String()])->assertStatus(403);
        $this->postJson("/api/shipments/{$s->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW', 'description' => 'x'])->assertStatus(403);
        $this->getJson('/api/carriers')->assertStatus(403);
        $this->getJson('/api/locations')->assertStatus(403);
        $this->getJson('/api/geocode?q=jakarta')->assertStatus(403);
    }

    public function test_operator_cannot_modify_shipments_of_another_operator(): void
    {
        $opA = $this->operator();
        $opB = $this->operator();
        $s = $this->shipmentFor(null, $opA);
        Sanctum::actingAs($opB);

        $this->getJson("/api/shipments/{$s->id}")->assertOk(); // can view operational data
        $this->patchJson("/api/shipments/{$s->id}", ['notes' => 'x'])->assertStatus(403);
        $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'STATUS_CHANGE', 'status' => 'BOOKED', 'occurred_at' => now()->toIso8601String()])->assertStatus(403);
        $this->postJson("/api/shipments/{$s->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW', 'description' => 'x'])->assertStatus(403);
    }

    public function test_operator_cannot_delete_or_reopen_or_manage_master_data(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op);
        Sanctum::actingAs($op);

        $this->deleteJson("/api/shipments/{$s->id}")->assertStatus(403);
        $this->postJson("/api/shipments/{$s->id}/reopen", ['reason' => 'because'])->assertStatus(403);
        $this->postJson('/api/carriers', ['name' => 'X', 'code' => 'X', 'mode' => 'SEA'])->assertStatus(403);
        $this->postJson('/api/locations', ['name' => 'X', 'code' => 'X', 'type' => 'PORT', 'country' => 'ID', 'latitude' => 1, 'longitude' => 1])->assertStatus(403);
        $this->getJson('/api/audit-logs')->assertStatus(403);
        $this->getJson('/api/carriers')->assertOk(); // read-only for operators
    }

    public function test_operator_cannot_reassign_operator(): void
    {
        $op = $this->operator();
        $other = $this->operator();
        $s = $this->shipmentFor(null, $op);
        Sanctum::actingAs($op);

        $this->patchJson("/api/shipments/{$s->id}", ['operator_id' => $other->id, 'notes' => 'n'])->assertOk();
        $this->assertSame($op->id, $s->fresh()->operator_id);
    }

    public function test_admin_can_do_everything_on_any_shipment(): void
    {
        $s = $this->shipmentFor();
        Sanctum::actingAs($this->admin());

        $this->patchJson("/api/shipments/{$s->id}", ['notes' => 'admin edit'])->assertOk();
        $this->getJson('/api/audit-logs')->assertOk();
    }

    public function test_admin_pages_are_not_available_to_operators(): void
    {
        $this->actingAs($this->operator());
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/carriers')->assertOk();
    }

    public function test_customer_cannot_see_other_customers_exceptions_or_notifications(): void
    {
        $me = $this->customer();
        $other = $this->shipmentFor($this->customer());
        $other->exceptions()->forceCreate(['type' => 'DAMAGED', 'severity' => 'LOW', 'status' => 'OPEN', 'description' => 'secret', 'detected_at' => now()]);

        $this->actingAs($me)->get('/exceptions')->assertOk()->assertDontSee('secret');
    }

    public function test_deactivated_token_user_is_rejected(): void
    {
        $user = User::factory()->inactive()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/shipments')->assertStatus(403);
    }

    public function test_user_management_cannot_escalate_via_mass_assignment(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Op', 'email' => 'op@example.com', 'role' => 'operator', 'password' => 'secret-pass-1', 'is_active' => 1,
        ])->assertRedirect('/admin/users');

        $this->assertTrue(User::where('email', 'op@example.com')->firstOrFail()->isOperator());

        // An admin cannot demote or lock out themselves.
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'customer'])->assertRedirect();
        $this->assertTrue($admin->fresh()->isAdmin());
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_user_cannot_delete_own_account_or_users_with_shipments(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $this->shipmentFor($customer);

        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertSessionHasErrors('user');
        $this->actingAs($admin)->delete("/admin/users/{$customer->id}")->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $customer->id]);
    }
}
