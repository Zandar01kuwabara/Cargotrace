<?php

namespace App\Services;

use App\Enums\EventType;
use App\Enums\ExceptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(
        private readonly TrackingService $tracking,
        private readonly AuditLogger $audit,
        private readonly ShipmentNotifier $notifier,
    ) {}

    /**
     * Report an exception (customs hold, damage, ...). The detection time is stored
     * and an exception tracking event is appended to the timeline.
     *
     * @param  array<string, mixed>  $data  type, severity, description, detected_at?
     */
    public function report(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $detectedAt = isset($data['detected_at']) ? Carbon::parse($data['detected_at']) : now();

            // Throws if the shipment is cancelled or the time is out of order.
            $this->tracking->addEvent($shipment, [
                'event_type' => EventType::Exception,
                'occurred_at' => $detectedAt,
                'description' => sprintf('[%s] %s', $data['type'] instanceof \BackedEnum ? $data['type']->value : $data['type'], $data['description']),
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'location_id' => $data['location_id'] ?? null,
            ], $actor);

            $exception = new ShipmentException(\Illuminate\Support\Arr::only($data, ['type', 'severity', 'description']));
            $exception->shipment_id = $shipment->id;
            $exception->status = ExceptionStatus::Open;
            $exception->detected_at = $detectedAt;
            $exception->reported_by = $actor->id;
            $exception->save();

            $this->audit->log('exception.reported', $exception, null, [
                'shipment_id' => $shipment->id,
                'type' => $exception->type->value,
                'severity' => $exception->severity->value,
            ], $actor);
            $this->notifier->exceptionChanged($exception->load('shipment'), 'reported', $actor);

            return $exception;
        });
    }

    /**
     * @param  array<string, mixed>  $data  status?, severity?, description?, resolution_notes?
     */
    public function update(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $old = ['status' => $exception->status->value, 'severity' => $exception->severity->value];

            if (isset($data['status'])) {
                $next = $data['status'] instanceof ExceptionStatus ? $data['status'] : ExceptionStatus::from($data['status']);

                if ($next !== $exception->status) {
                    if (! $exception->status->canTransitionTo($next)) {
                        throw new BusinessRuleException(
                            "Invalid exception status transition: {$exception->status->value} -> {$next->value}.", 'invalid_status_transition');
                    }
                    if ($next === ExceptionStatus::Resolved) {
                        if (blank($data['resolution_notes'] ?? $exception->resolution_notes)) {
                            throw new BusinessRuleException('Resolution notes are required to resolve an exception.', 'resolution_notes_required');
                        }
                        $exception->resolved_at = now();
                        $exception->resolved_by = $actor->id;
                        $exception->resolution_minutes = max(0, (int) $exception->detected_at->diffInMinutes($exception->resolved_at, true));
                    }
                    $exception->status = $next;
                }
            } elseif ($exception->isResolved()) {
                throw new BusinessRuleException('A resolved exception can no longer be modified.', 'exception_resolved');
            }

            $exception->fill(array_intersect_key($data, array_flip(['severity', 'description'])));
            if (array_key_exists('resolution_notes', $data)) {
                $exception->resolution_notes = $data['resolution_notes'];
            }
            $exception->save();

            $new = ['status' => $exception->status->value, 'severity' => $exception->severity->value];
            $this->audit->log('exception.updated', $exception, $old, $new, $actor);
            if ($old['status'] !== $new['status']) {
                $this->notifier->exceptionChanged($exception->load('shipment'), strtolower($exception->status->value), $actor);
            }

            return $exception;
        });
    }
}
