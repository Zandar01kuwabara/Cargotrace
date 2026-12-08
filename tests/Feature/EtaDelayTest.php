<?php

namespace Tests\Feature;

use App\Enums\Severity;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\SettingsService;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EtaDelayTest extends TestCase
{
    private function shipmentWithEta(int $delayMinutes, array $attrs = []): Shipment
    {
        $expected = Carbon::parse('2026-12-20 12:00:00');
        $s = $this->shipmentFor(null, null, array_merge([
            'expected_departure_at' => $expected->copy()->subDays(10),
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addMinutes($delayMinutes),
        ], $attrs));

        return $s;
    }

    public static function severityCases(): array
    {
        return [
            'early (negative)' => [-120, false, null, 0],
            'exactly on time' => [0, false, null, 0],
            '1 minute late' => [1, true, Severity::Low, 1],
            '6 hours exactly (LOW boundary)' => [360, true, Severity::Low, 360],
            '6 h 1 min' => [361, true, Severity::Medium, 361],
            '24 hours exactly (MEDIUM boundary)' => [1440, true, Severity::Medium, 1440],
            '24 h 1 min' => [1441, true, Severity::High, 1441],
            '3 days' => [4320, true, Severity::High, 4320],
        ];
    }

    #[DataProvider('severityCases')]
    public function test_delay_classification_with_default_thresholds(int $minutes, bool $delayed, ?Severity $severity, int $storedMinutes): void
    {
        $result = app(EtaService::class)->evaluate($this->shipmentWithEta($minutes));

        $this->assertSame($delayed, $result->delayed);
        $this->assertSame($severity, $result->severity);
        $this->assertSame($storedMinutes, $result->delayMinutes);
        $this->assertNotEmpty($result->reason);
    }

    public function test_reason_states_the_values_used(): void
    {
        $r = app(EtaService::class)->evaluate($this->shipmentWithEta(630));

        $this->assertStringContainsString('10.5 h', $r->reason);
        $this->assertStringContainsString('2026-12-20 12:00', $r->reason);
        $this->assertStringContainsString('MEDIUM', $r->reason);
        $this->assertSame('estimated arrival (ETA)', $r->details['basis']);
    }

    public function test_without_eta_the_expected_arrival_is_used_and_shipment_is_on_time(): void
    {
        $r = app(EtaService::class)->evaluate($this->shipmentWithEta(0, ['estimated_arrival_at' => null]));

        $this->assertFalse($r->delayed);
        $this->assertSame('expected arrival', $r->details['basis']);
    }

    public function test_actual_arrival_takes_precedence_over_eta(): void
    {
        $s = $this->shipmentWithEta(0, ['status' => 'DELIVERED', 'actual_arrival_at' => Carbon::parse('2026-12-21 18:00:00')]);
        $r = app(EtaService::class)->evaluate($s);

        $this->assertTrue($r->delayed);
        $this->assertSame(1800, $r->delayMinutes);
        $this->assertSame(Severity::High, $r->severity); // 30 h late
        $this->assertSame('actual arrival', $r->details['basis']);
    }

    public function test_cancelled_shipments_are_never_delayed(): void
    {
        $r = app(EtaService::class)->evaluate($this->shipmentWithEta(5000, ['status' => 'CANCELLED']));

        $this->assertFalse($r->delayed);
    }

    public function test_thresholds_are_configurable_through_settings(): void
    {
        $settings = app(SettingsService::class);
        $settings->set('delay.low_max_hours', 12);
        $settings->set('delay.medium_max_hours', 18);
        $eta = app(EtaService::class);

        $this->assertSame(Severity::Low, $eta->evaluate($this->shipmentWithEta(10 * 60))->severity);
        $this->assertSame(Severity::Medium, $eta->evaluate($this->shipmentWithEta(15 * 60))->severity);
        $this->assertSame(Severity::High, $eta->evaluate($this->shipmentWithEta(19 * 60))->severity);
    }

    public function test_refresh_persists_fields_and_notifies_only_on_new_or_escalated_delay(): void
    {
        $customer = $this->customer();
        $s = $this->shipmentWithEta(0, ['customer_id' => $customer->id]);
        $eta = app(EtaService::class);

        $eta->refresh($s);
        $this->assertFalse($s->fresh()->is_delayed);
        $this->assertCount(0, $customer->notifications);

        $s->estimated_arrival_at = $s->expected_arrival_at->copy()->addHours(2);
        $eta->refresh($s);
        $this->assertTrue($s->fresh()->is_delayed);
        $this->assertSame(Severity::Low, $s->fresh()->delay_severity);
        $this->assertCount(1, $customer->fresh()->notifications);

        $eta->refresh($s); // same state: no duplicate notification
        $this->assertCount(1, $customer->fresh()->notifications);

        $s->estimated_arrival_at = $s->expected_arrival_at->copy()->addHours(30);
        $eta->refresh($s); // escalated to HIGH
        $this->assertCount(2, $customer->fresh()->notifications);
        $this->assertTrue($customer->fresh()->notifications->contains(fn ($n) => str_contains($n->data['title'], 'HIGH')));
    }

    public function test_tracking_event_with_new_eta_flags_the_shipment_as_delayed(): void
    {
        $op = $this->operator();
        $s = $this->shipmentFor(null, $op, ['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($op);

        $eta = $s->expected_arrival_at->copy()->addHours(30)->toIso8601String();
        $this->postJson("/api/shipments/{$s->id}/tracking", [
            'event_type' => 'CHECKPOINT', 'occurred_at' => now()->subMinute()->toIso8601String(), 'estimated_arrival_at' => $eta,
        ])->assertCreated();

        $this->getJson("/api/shipments/{$s->id}")->assertJsonPath('data.delay.severity', 'HIGH')->assertJsonPath('data.delay.is_delayed', true);
    }

    public function test_admin_settings_page_updates_thresholds_and_reevaluates_active_shipments(): void
    {
        $s = $this->shipmentWithEta(10 * 60, ['status' => 'IN_TRANSIT']);
        app(EtaService::class)->refresh($s);
        $this->assertSame(Severity::Medium, $s->fresh()->delay_severity); // 10 h with the default 6/24 rule

        $this->actingAs($this->admin())->put('/admin/settings', ['low_max_hours' => 12, 'medium_max_hours' => 24])->assertSessionHas('success');

        $this->assertSame(Severity::Low, $s->fresh()->delay_severity);
        $this->actingAs($this->admin())->put('/admin/settings', ['low_max_hours' => 24, 'medium_max_hours' => 12])->assertSessionHasErrors('medium_max_hours');
    }
}
