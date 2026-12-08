<?php

namespace Database\Factories;

use App\Enums\CargoType;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shipment> */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        $departure = now()->addDays(2)->startOfHour();

        return [
            'customer_id' => User::factory()->customer(),
            'carrier_id' => Carrier::factory(),
            'origin_id' => Location::factory(),
            'destination_id' => Location::factory(),
            'cargo_type' => CargoType::Container,
            'weight_kg' => fake()->randomFloat(2, 500, 20000),
            'volume_cbm' => fake()->randomFloat(2, 5, 60),
            'expected_departure_at' => $departure,
            'expected_arrival_at' => $departure->copy()->addDays(10),
        ];
    }

    /** Fill the fields that are not mass assignable. */
    public function configure(): static
    {
        return $this->afterMaking(function (Shipment $s) {
            $s->shipment_number ??= 'CT-TEST-'.strtoupper(fake()->unique()->bothify('#####'));
            $s->status ??= ShipmentStatus::Created;
        });
    }

    public function status(ShipmentStatus $status): static
    {
        return $this->afterMaking(fn (Shipment $s) => $s->status = $status);
    }

    public function operatedBy(User $operator): static
    {
        return $this->state(fn () => ['operator_id' => $operator->id])
            ->afterMaking(fn (Shipment $s) => $s->created_by = $operator->id);
    }
}
