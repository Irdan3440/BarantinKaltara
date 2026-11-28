<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMonitoringLogRequest extends FormRequest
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
            'species_id'  => ['required', 'integer', 'exists:species,id'],
            'temperature' => ['required', 'numeric', 'between:0,50'],
            'ph_level'    => ['required', 'numeric', 'between:0,14'],
            'condition'   => ['required', Rule::in(['sehat', 'lemas', 'sakit', 'mati'])],
            'notes'       => ['nullable', 'string', 'max:1000'],
            'checked_at'  => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'species_id.required'  => 'Pilih spesies yang diperiksa.',
            'temperature.required' => 'Suhu air (°C) wajib diisi.',
            'temperature.between'  => 'Suhu air harus berada di antara 0°C hingga 50°C.',
            'ph_level.required'    => 'Tingkat pH air wajib diisi.',
            'ph_level.between'     => 'Tingkat pH harus berada di antara 0 hingga 14.',
            'condition.required'   => 'Kondisi kesehatan spesimen wajib dipilih.',
        ];
    }
}
