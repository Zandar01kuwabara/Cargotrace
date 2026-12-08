<?php

namespace App\Http\Requests;

use App\Enums\LocationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('location')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:12', 'alpha_dash', Rule::unique('locations', 'code')->ignore($id)],
            'type' => ['required', Rule::enum(LocationType::class)],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper((string) $this->input('code')),
            'country' => strtoupper((string) $this->input('country')),
        ]);
    }
}
