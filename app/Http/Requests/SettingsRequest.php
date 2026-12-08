<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'low_max_hours' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'medium_max_hours' => ['required', 'numeric', 'gt:low_max_hours', 'max:10000'],
        ];
    }
}
