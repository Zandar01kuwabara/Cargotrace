<?php

namespace App\Http\Requests;

use App\Enums\ExceptionType;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ExceptionType::class)],
            'severity' => ['required', Rule::enum(Severity::class)],
            'description' => ['required', 'string', 'max:1000'],
            'detected_at' => ['nullable', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
        ];
    }
}
