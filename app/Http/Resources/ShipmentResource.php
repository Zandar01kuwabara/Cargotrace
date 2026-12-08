<?php

namespace App\Http\Resources;

use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'reference_number' => $this->reference_number,
            'status' => $this->status->value,
            'cargo_type' => $this->cargo_type->value,
            'weight_kg' => $this->weight_kg,
            'volume_cbm' => $this->volume_cbm,
            'customer' => new UserResource($this->whenLoaded('customer')),
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'origin' => new LocationResource($this->whenLoaded('origin')),
            'destination' => new LocationResource($this->whenLoaded('destination')),
            'operator' => new UserResource($this->whenLoaded('operator')),
            'expected_departure_at' => $this->expected_departure_at->toIso8601String(),
            'expected_arrival_at' => $this->expected_arrival_at->toIso8601String(),
            'estimated_arrival_at' => $this->estimated_arrival_at?->toIso8601String(),
            'actual_departure_at' => $this->actual_departure_at?->toIso8601String(),
            'actual_arrival_at' => $this->actual_arrival_at?->toIso8601String(),
            'delay' => [
                'is_delayed' => $this->is_delayed,
                'delay_minutes' => $this->delay_minutes,
                'severity' => $this->delay_severity?->value,
            ],
            'notes' => $this->notes,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'description' => $i->description, 'quantity' => $i->quantity, 'unit' => $i->unit, 'weight_kg' => $i->weight_kg,
            ])),
            'delay_evaluation' => $this->when($request->routeIs('api.shipments.show', 'api.shipments.tracking.index'),
                fn () => app(EtaService::class)->evaluate($this->resource)->toArray()),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
