<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && in_array($this->user()->role, ['superadmin', 'petugas'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tank_code'       => ['required', 'string', 'max:30', 'unique:tanks,tank_code'],
            'location'        => ['required', 'string', 'max:255'],
            'water_type'      => ['required', Rule::in(['freshwater', 'marine', 'brackish'])],
            'capacity_liters' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'is_active'       => ['boolean'],
        ];
    }
}
