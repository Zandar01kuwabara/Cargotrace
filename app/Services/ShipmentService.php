<?php

namespace App\Services;

use App\Enums\EventType;
use App\Enums\ShipmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $eta,
        private readonly AuditLogger $audit,
        private readonly ShipmentNotifier $notifier,
        private readonly TrackingService $tracking,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, ?string $shipmentNumber = null, ?\Illuminate\Support\Carbon $at = null): Shipment
    {
        return DB::transaction(function () use ($data, $actor, $shipmentNumber, $at) {
            $at ??= now();
            $items = $data['items'] ?? [];
            unset($data['items']);

            $shipment = new Shipment(\Illuminate\Support\Arr::only($data, (new Shipment)->getFillable()));
            $shipment->shipment_number = $shipmentNumber ?? $this->generateNumber();
            $shipment->status = ShipmentStatus::Created;
            $shipment->created_by = $actor->id;
            $shipment->created_at = $at; // $at is only different from now() when seeding demo data
            // Operators own the shipments they create; admins may assign an operator.
            if ($actor->isOperator()) {
                $shipment->operator_id = $actor->id;
            }
            $shipment->save();

            $this->syncItems($shipment, $items);

            $origin = Location::find($shipment->origin_id);
            $event = $shipment->trackingEvents()->create([
                'event_type' => EventType::StatusChange,
                'status' => ShipmentStatus::Created,
                'is_exception' => false,
                'occurred_at' => $at,
                'location_id' => $origin?->id,
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'description' => 'Shipment created.',
                'created_by' => $actor->id,
            ]);

            $this->eta->refresh($shipment);
            $this->audit->log('shipment.created', $shipment, null, [
                'shipment_number' => $shipment->shipment_number,
                'customer_id' => $shipment->customer_id,
                'carrier_id' => $shipment->carrier_id,
            ], $actor);
            $this->notifier->statusChanged($shipment, $event, $actor);

            return $shipment;
        });
    }

    /**
     * Update shipment master data. Status can NOT be changed here; it only
     * changes through tracking events (TrackingService) so business rules apply.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        if ($shipment->status->isTerminal()) {
            throw new BusinessRuleException(
                "Shipment is {$shipment->status->value} and can no longer be modified.", 'shipment_finalised');
        }

        return DB::transaction(function () use ($shipment, $data, $actor) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            // Only admins may reassign the operator.
            if (! $actor->isAdmin()) {
                unset($data['operator_id']);
            }

            $data = \Illuminate\Support\Arr::only($data, $shipment->getFillable());
            $before = $shipment->only(array_keys($data));
            $shipment->fill($data)->save();

            if ($items !== null) {
                $this->syncItems($shipment, $items);
            }

            $this->eta->refresh($shipment);

            [$old, $new] = AuditLogger::diff(
                array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i:s') : (is_object($v) && isset($v->value) ? $v->value : $v), $before),
                array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i:s') : (is_object($v) && isset($v->value) ? $v->value : $v), $shipment->only(array_keys($data))),
            );
            if ($new) {
                $this->audit->log('shipment.updated', $shipment, $old, $new, $actor);
            }

            return $shipment->refresh();
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        if (! in_array($shipment->status, [ShipmentStatus::Created, ShipmentStatus::Cancelled], true)) {
            throw new BusinessRuleException(
                'Only shipments in CREATED or CANCELLED status can be deleted. Cancel the shipment instead.', 'shipment_not_deletable');
        }

        $this->audit->log('shipment.deleted', $shipment, ['shipment_number' => $shipment->shipment_number], null, $actor);
        $shipment->delete(); // soft delete keeps history and audit references intact
    }

    public function reopen(Shipment $shipment, User $actor, string $reason)
    {
        return $this->tracking->reopen($shipment, $actor, $reason);
    }

    /** @param  array<int, array<string, mixed>>  $items */
    private function syncItems(Shipment $shipment, array $items): void
    {
        $shipment->items()->delete();
        foreach ($items as $item) {
            if (! empty($item['description'])) {
                $shipment->items()->create($item);
            }
        }
    }

    private function generateNumber(): string
    {
        do {
            $number = 'CT-'.now()->format('Ymd').'-'.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
        } while (Shipment::withTrashed()->where('shipment_number', $number)->exists());

        return $number;
    }
}
