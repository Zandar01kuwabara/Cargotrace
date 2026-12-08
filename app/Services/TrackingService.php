<?php

namespace App\Services;

use App\Enums\EventType;
use App\Enums\ShipmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Appends tracking events and drives the shipment status.
 * Events are historical: they are never overwritten.
 */
class TrackingService
{
    public function __construct(
        private readonly EtaService $eta,
        private readonly AuditLogger $audit,
        private readonly ShipmentNotifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $data  event_type, status?, occurred_at, location_id?, latitude?, longitude?, description?, estimated_arrival_at?
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            // Lock the row so concurrent updates cannot create an invalid sequence.
            $shipment = Shipment::query()->whereKey($shipment->getKey())->lockForUpdate()->firstOrFail();

            $type = $data['event_type'] instanceof EventType ? $data['event_type'] : EventType::from($data['event_type']);
            $occurredAt = Carbon::parse($data['occurred_at'] ?? now());

            $this->assertTimeOrder($shipment, $occurredAt);

            $newStatus = $shipment->status;

            if ($type === EventType::StatusChange) {
                $newStatus = ShipmentStatus::from($data['status'] instanceof ShipmentStatus ? $data['status']->value : $data['status']);
                $this->assertTransition($shipment, $newStatus);
            } elseif ($type === EventType::Checkpoint) {
                if (! in_array($shipment->status, [ShipmentStatus::PickedUp, ShipmentStatus::InTransit], true)) {
                    throw new BusinessRuleException(
                        "Checkpoint events are only allowed while the shipment is PICKED_UP or IN_TRANSIT (current: {$shipment->status->value}).",
                        'invalid_event_for_status'
                    );
                }
            } elseif ($shipment->status === ShipmentStatus::Cancelled) {
                throw new BusinessRuleException('Exceptions cannot be recorded on a cancelled shipment.', 'shipment_cancelled');
            }

            [$lat, $lng, $locationId] = $this->resolveCoordinates($data);

            $event = $shipment->trackingEvents()->create([
                'event_type' => $type,
                'status' => $newStatus,
                'is_exception' => $type === EventType::Exception,
                'occurred_at' => $occurredAt,
                'location_id' => $locationId,
                'latitude' => $lat,
                'longitude' => $lng,
                'description' => $data['description'] ?? null,
                'created_by' => $actor->id,
            ]);

            $oldStatus = $shipment->status;

            if ($type === EventType::StatusChange) {
                $shipment->status = $newStatus;
                if ($newStatus === ShipmentStatus::PickedUp) {
                    $shipment->actual_departure_at = $occurredAt;
                }
                if ($newStatus === ShipmentStatus::Delivered) {
                    $shipment->actual_arrival_at = $occurredAt;
                }
            }

            if (! empty($data['estimated_arrival_at']) && $type !== EventType::Exception) {
                $shipment->estimated_arrival_at = Carbon::parse($data['estimated_arrival_at']);
            }

            $shipment->save();
            $this->eta->refresh($shipment);

            if ($type === EventType::StatusChange) {
                $this->audit->log('shipment.status_changed', $shipment,
                    ['status' => $oldStatus->value], ['status' => $newStatus->value], $actor);
                $this->notifier->statusChanged($shipment, $event, $actor);
            } else {
                $this->audit->log('tracking.event_added', $shipment, null,
                    ['event_type' => $type->value, 'description' => $event->description], $actor);
            }

            return $event->load('location');
        });
    }

    /**
     * Special procedure (admin only): bring a DELIVERED shipment back to IN_TRANSIT.
     * A reason is mandatory and the action is audited and visible in the timeline.
     */
    public function reopen(Shipment $shipment, User $admin, string $reason): TrackingEvent
    {
        if (! $admin->isAdmin()) {
            throw new BusinessRuleException('Only an administrator can reopen a delivered shipment.', 'forbidden_procedure');
        }

        return DB::transaction(function () use ($shipment, $admin, $reason) {
            $shipment = Shipment::query()->whereKey($shipment->getKey())->lockForUpdate()->firstOrFail();

            if ($shipment->status !== ShipmentStatus::Delivered) {
                throw new BusinessRuleException('Only DELIVERED shipments can be reopened.', 'invalid_status_transition');
            }

            $event = $shipment->trackingEvents()->create([
                'event_type' => EventType::StatusChange,
                'status' => ShipmentStatus::InTransit,
                'is_exception' => false,
                'occurred_at' => now(),
                'description' => 'Shipment reopened by administrator: '.$reason,
                'created_by' => $admin->id,
            ]);

            $shipment->status = ShipmentStatus::InTransit;
            $shipment->actual_arrival_at = null;
            $shipment->save();
            $this->eta->refresh($shipment);

            $this->audit->log('shipment.reopened', $shipment, ['status' => 'DELIVERED'], ['status' => 'IN_TRANSIT', 'reason' => $reason], $admin);
            $this->notifier->statusChanged($shipment, $event, $admin);

            return $event;
        });
    }

    private function assertTransition(Shipment $shipment, ShipmentStatus $next): void
    {
        if (! $shipment->status->canTransitionTo($next)) {
            throw InvalidStatusTransitionException::between($shipment->status, $next);
        }
    }

    private function assertTimeOrder(Shipment $shipment, Carbon $occurredAt): void
    {
        $tolerance = (int) config('cargotrace.event_future_tolerance_minutes', 5);
        if ($occurredAt->greaterThan(now()->addMinutes($tolerance))) {
            throw new BusinessRuleException('Event time cannot be in the future.', 'invalid_event_time');
        }

        $latest = $shipment->latestEvent();
        if ($latest && $occurredAt->lessThan($latest->occurred_at)) {
            throw new BusinessRuleException(
                'Event time must not be earlier than the latest tracking event ('.$latest->occurred_at->format('Y-m-d H:i').' UTC).',
                'invalid_event_time'
            );
        }
    }

    /** @return array{0: float|null, 1: float|null, 2: int|null} */
    private function resolveCoordinates(array $data): array
    {
        $lat = $data['latitude'] ?? null;
        $lng = $data['longitude'] ?? null;
        $locationId = $data['location_id'] ?? null;

        if (($lat === null || $lng === null) && $locationId) {
            $location = Location::find($locationId);
            if ($location) {
                $lat = $location->latitude;
                $lng = $location->longitude;
            }
        }

        return [$lat !== null ? (float) $lat : null, $lng !== null ? (float) $lng : null, $locationId];
    }
}
