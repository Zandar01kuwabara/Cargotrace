<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Support\DelayResult;

/**
 * Deterministic ETA / delay rule (no AI/ML):
 *
 *   arrival  = actual arrival  (if delivered)
 *              else estimated arrival (ETA) (if set)
 *              else expected arrival
 *   delayed  = arrival > expected arrival
 *   delay    = arrival - expected arrival
 *   severity = LOW    if delay <= low_max_hours      (default 6 h)
 *              MEDIUM if delay <= medium_max_hours   (default 24 h)
 *              HIGH   otherwise
 *
 * The thresholds are configurable (config/cargotrace.php or the admin Settings page).
 */
class EtaService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly ShipmentNotifier $notifier,
    ) {}

    public function classify(int $delayMinutes): ?Severity
    {
        if ($delayMinutes <= 0) {
            return null;
        }

        $t = $this->settings->delayThresholds();
        $hours = $delayMinutes / 60;

        return match (true) {
            $hours <= $t['low_max_hours'] => Severity::Low,
            $hours <= $t['medium_max_hours'] => Severity::Medium,
            default => Severity::High,
        };
    }

    public function evaluate(Shipment $shipment): DelayResult
    {
        $thresholds = $this->settings->delayThresholds();

        if ($shipment->status === ShipmentStatus::Cancelled) {
            return new DelayResult(false, 0, null, 'Shipment is cancelled; delay is not evaluated.', ['thresholds' => $thresholds]);
        }

        [$arrival, $basis] = match (true) {
            $shipment->actual_arrival_at !== null => [$shipment->actual_arrival_at, 'actual arrival'],
            $shipment->estimated_arrival_at !== null => [$shipment->estimated_arrival_at, 'estimated arrival (ETA)'],
            default => [$shipment->expected_arrival_at, 'expected arrival'],
        };

        $expected = $shipment->expected_arrival_at;
        $details = [
            'basis' => $basis,
            'compared_arrival' => $arrival->toIso8601String(),
            'expected_arrival' => $expected->toIso8601String(),
            'thresholds' => $thresholds,
        ];

        if ($arrival->lessThanOrEqualTo($expected)) {
            return new DelayResult(false, 0, null,
                sprintf('On time: %s (%s) is not later than the expected arrival (%s).',
                    $basis, $arrival->format('Y-m-d H:i'), $expected->format('Y-m-d H:i')),
                $details);
        }

        $minutes = (int) $expected->diffInMinutes($arrival, true);
        $severity = $this->classify($minutes);
        $hours = round($minutes / 60, 2);

        $reason = sprintf(
            'Delayed by %s h: %s %s is later than expected arrival %s. Rule: <= %s h LOW, <= %s h MEDIUM, otherwise HIGH => %s.',
            $hours, $basis, $arrival->format('Y-m-d H:i'), $expected->format('Y-m-d H:i'),
            $thresholds['low_max_hours'], $thresholds['medium_max_hours'], $severity->value
        );

        return new DelayResult(true, $minutes, $severity, $reason, $details);
    }

    /**
     * Recompute and persist the delay fields; notify when a shipment becomes
     * delayed or the severity escalates.
     */
    public function refresh(Shipment $shipment): DelayResult
    {
        $wasDelayed = (bool) $shipment->is_delayed;
        $oldSeverity = $shipment->delay_severity;

        $result = $this->evaluate($shipment);

        $shipment->forceFill([
            'is_delayed' => $result->delayed,
            'delay_minutes' => $result->delayMinutes,
            'delay_severity' => $result->severity,
        ])->save();

        $escalated = $result->delayed && (! $wasDelayed || $this->rank($result->severity) > $this->rank($oldSeverity));
        if ($escalated) {
            $this->notifier->delayDetected($shipment, $result);
        }

        return $result;
    }

    private function rank(?Severity $s): int
    {
        return match ($s) {
            Severity::Low => 1,
            Severity::Medium => 2,
            Severity::High => 3,
            default => 0,
        };
    }
}
