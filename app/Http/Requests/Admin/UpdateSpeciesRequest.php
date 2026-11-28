<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpeciesRequest extends FormRequest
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
            'tank_id'               => ['nullable', 'integer', 'exists:tanks,id'],
            'local_name'            => ['required', 'string', 'max:255'],
            'scientific_name'       => ['required', 'string', 'max:255'],
            'taxonomy'              => ['nullable', 'array'],
            'taxonomy.kingdom'      => ['nullable', 'string', 'max:100'],
            'taxonomy.phylum'       => ['nullable', 'string', 'max:100'],
            'taxonomy.class'        => ['nullable', 'string', 'max:100'],
            'taxonomy.order'        => ['nullable', 'string', 'max:100'],
            'taxonomy.family'       => ['nullable', 'string', 'max:100'],
            'taxonomy.genus'        => ['nullable', 'string', 'max:100'],
            'taxonomy.species'      => ['nullable', 'string', 'max:150'],
            'conservation_status'   => [
                'required',
                Rule::in(['dilindungi', 'tidak_dilindungi', 'invasif', 'cites_appendix_1', 'cites_appendix_2']),
            ],
            'quarantine_status'     => [
                'required',
                Rule::in(['sehat', 'observasi', 'karantina_ketat']),
            ],
            'ideal_water_params'          => ['nullable', 'array'],
            'ideal_water_params.min_temp' => ['nullable', 'numeric', 'between:0,50'],
            'ideal_water_params.max_temp' => ['nullable', 'numeric', 'between:0,50', 'gte:ideal_water_params.min_temp'],
            'ideal_water_params.min_ph'   => ['nullable', 'numeric', 'between:0,14'],
            'ideal_water_params.max_ph'   => ['nullable', 'numeric', 'between:0,14', 'gte:ideal_water_params.min_ph'],
            'ideal_water_params.salinity' => ['nullable', Rule::in(['freshwater', 'marine', 'brackish'])],
            'description'           => ['nullable', 'string', 'max:10000'],
            'biosecurity_notes'     => ['nullable', 'string', 'max:10000'],
            'specimen_count'        => ['required', 'integer', 'min:1', 'max:10000'],
            'quarantine_start_date' => ['nullable', 'date'],
            'images'                => ['nullable', 'array', 'max:10'],
            'images.*'              => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'delete_images'         => ['nullable', 'array'],
            'delete_images.*'       => ['integer', 'exists:species_images,id'],
            'primary_image_id'      => ['nullable', 'integer', 'exists:species_images,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'local_name.required'      => 'Nama lokal spesies wajib diisi.',
            'scientific_name.required' => 'Nama ilmiah spesies wajib diisi.',
            'specimen_count.min'       => 'Jumlah individu minimal 1 spesimen.',
            'images.*.image'           => 'Setiap berkas yang diunggah harus berupa gambar.',
            'images.*.mimes'           => 'Format gambar hanya mendukung JPEG, JPG, PNG, atau WebP.',
            'images.*.max'             => 'Ukuran maksimal setiap foto adalah 5 MB.',
        ];
    }
}
