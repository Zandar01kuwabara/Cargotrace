<?php

namespace App\Http\Requests;

use App\Enums\CargoType;
use App\Models\Shipment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Shipment::class);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'reference_number' => ['nullable', 'string', 'max:60'],
            'customer_id' => ['required', Rule::exists('users', 'id')->where('role', 'customer')->where('is_active', true)],
            'carrier_id' => ['required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'origin_id' => ['required', 'exists:locations,id'],
            'destination_id' => ['required', 'exists:locations,id', 'different:origin_id'],
            'operator_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'operator')],
            'cargo_type' => ['required', Rule::enum(CargoType::class)],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'volume_cbm' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'expected_departure_at' => ['required', 'date'],
            'expected_arrival_at' => ['required', 'date', 'after:expected_departure_at'],
            'estimated_arrival_at' => ['nullable', 'date', 'after:expected_departure_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.description' => ['required_with:items.*.quantity', 'nullable', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);

        if ($key === null && isset($data['items'])) {
            $data['items'] = collect($data['items'])
                ->filter(fn ($i) => filled($i['description'] ?? null))
                ->map(fn ($i) => [
                    'description' => $i['description'],
                    'quantity' => $i['quantity'] ?? 1,
                    'unit' => $i['unit'] ?? 'pcs',
                    'weight_kg' => $i['weight_kg'] ?? 0,
                ])->values()->all();
        }

        return $data;
    }
}
