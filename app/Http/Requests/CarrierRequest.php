<?php

namespace App\Http\Requests;

use App\Enums\CarrierMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('carrier')?->id;

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('carriers', 'name')->ignore($id)],
            'code' => ['required', 'string', 'max:12', 'alpha_dash', Rule::unique('carriers', 'code')->ignore($id)],
            'mode' => ['required', Rule::enum(CarrierMode::class)],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper((string) $this->input('code'))]);
        }
    }
}
