<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class WebPagesTest extends TestCase
{
    public function test_every_page_renders_for_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = \App\Models\User::where('email', 'admin@cargotrace.test')->first();
        $s = Shipment::first();
        $this->actingAs($admin);

        foreach (['/dashboard', '/shipments', '/shipments/create', "/shipments/{$s->id}", "/shipments/{$s->id}/edit", '/exceptions', '/notifications',
            '/carriers', '/carriers/create', '/locations', '/locations/create', '/admin/users', '/admin/users/create', '/admin/audit-logs', '/admin/settings'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/carriers/'.Carrier::first()->id.'/edit')->assertOk();
        $this->get('/locations/'.Location::first()->id.'/edit')->assertOk();
    }

    public function test_pages_render_for_operator_and_customer(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = \App\Models\User::where('email', 'customer1@cargotrace.test')->first();
        $mine = $customer->shipments()->first();

        $this->actingAs($customer);
        foreach (['/dashboard', '/shipments', "/shipments/{$mine->id}", '/exceptions', '/notifications'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs(\App\Models\User::where('email', 'operator1@cargotrace.test')->first());
        foreach (['/dashboard', '/shipments', '/shipments/create', '/carriers', '/locations'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_demo_data_is_consistent_with_the_business_rules(): void
    {
        $this->seed(DatabaseSeeder::class);
        $eta = app(\App\Services\EtaService::class);

        foreach (Shipment::with('trackingEvents')->get() as $s) {
            $result = $eta->evaluate($s);
            $this->assertSame($result->delayed, $s->is_delayed, "{$s->shipment_number} delay flag");
            $this->assertSame($result->delayMinutes, $s->delay_minutes, "{$s->shipment_number} delay minutes");

            $times = $s->trackingEvents->pluck('occurred_at');
            $this->assertEquals($times->sort()->values()->all(), $times->values()->all(), "{$s->shipment_number} events are chronological");
        }
        $this->assertGreaterThanOrEqual(10, Shipment::count());
        $this->assertTrue(Shipment::pluck('status')->map->value->unique()->count() >= 5, 'demo data covers most statuses');
    }

    public function test_user_generated_text_is_escaped_in_html(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT', 'notes' => '<script>alert("n")</script>']);
        $s->trackingEvents()->create(['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'occurred_at' => now()->subHour(), 'description' => '<img src=x onerror=alert(1)>']);

        $html = $this->actingAs($op)->get("/shipments/{$s->id}")->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert("n")</script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;img src=x', $html);
    }

    public function test_web_shipment_crud_flow(): void
    {
        $op = $this->operator();
        $customer = $this->customer();
        $this->actingAs($op);

        $this->post('/shipments', ['customer_id' => ''])->assertSessionHasErrors('customer_id');

        $res = $this->post('/shipments', $this->shipmentPayload($customer));
        $s = Shipment::firstOrFail();
        $res->assertRedirect("/shipments/{$s->id}");

        $payload = $this->shipmentPayload($customer, ['carrier_id' => $s->carrier_id, 'origin_id' => $s->origin_id, 'destination_id' => $s->destination_id, 'notes' => 'edited']);
        $this->put("/shipments/{$s->id}", $payload)->assertRedirect("/shipments/{$s->id}");
        $this->assertSame('edited', $s->fresh()->notes);

        $this->actingAs($this->admin())->delete("/shipments/{$s->id}")->assertRedirect('/shipments');
        $this->assertSoftDeleted($s);
    }

    public function test_notifications_can_be_read(): void
    {
        $customer = $this->customer();
        $op = $this->operator();
        $s = $this->shipmentFor($customer, $op);
        $this->actingAs($op)->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'STATUS_CHANGE', 'status' => 'BOOKED', 'occurred_at' => now()->subMinute()->toIso8601String()])->assertCreated();

        $this->actingAs($customer);
        $this->assertSame(1, $customer->unreadNotifications()->count());
        $this->get('/notifications')->assertOk()->assertSee('Booked');
        $this->postJson('/api/notifications/read-all')->assertOk();
        $this->assertSame(0, $customer->fresh()->unreadNotifications()->count());
    }

    public function test_forms_carry_a_csrf_token(): void
    {
        $this->get('/login')->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($this->operator())->get('/shipments/create')->assertSee('name="_token"', false)->assertSee('csrf-token', false);
    }
}
