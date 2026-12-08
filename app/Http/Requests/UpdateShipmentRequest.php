<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends StoreShipmentRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('shipment'));
    }

    public function rules(): array
    {
        $rules = parent::rules();

        // PATCH: only validate the fields that were sent.
        if ($this->isMethod('PATCH')) {
            foreach ($rules as $field => $r) {
                if (! str_contains($field, '.') && $field !== 'items') {
                    $rules[$field] = array_merge(['sometimes'], $r);
                }
            }
        }

        // `after:` must also work when only one of the dates is sent.
        if ($this->isMethod('PATCH') && ! $this->has('expected_departure_at') && $this->has('expected_arrival_at')) {
            $rules['expected_arrival_at'] = ['sometimes', 'date', 'after:'.$this->route('shipment')->expected_departure_at->toDateTimeString()];
        }

        return $rules;
    }
}
