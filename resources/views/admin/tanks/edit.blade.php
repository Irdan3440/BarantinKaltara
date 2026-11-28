@extends('layouts.admin')

@section('page_title', 'Edit Tangki #' . $tank->tank_code)

@section('content')
<div class="max-w-xl">
    <div class="mb-4">
        <a href="{{ route('admin.tanks.index') }}" class="text-xs font-semibold text-aquatic-teal hover:underline">&larr; Kembali ke Daftar Tangki</a>
    </div>

    <form method="POST" action="{{ route('admin.tanks.update', $tank) }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Tangki *</label>
            <input type="text" name="tank_code" value="{{ old('tank_code', $tank->tank_code) }}" required
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Zona *</label>
            <input type="text" name="location" value="{{ old('location', $tank->location) }}" required
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Air *</label>
                <select name="water_type" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-aquatic-teal outline-none">
                    <option value="freshwater" @selected(old('water_type', $tank->water_type) === 'freshwater')>Air Tawar</option>
                    <option value="marine" @selected(old('water_type', $tank->water_type) === 'marine')>Air Laut</option>
                    <option value="brackish" @selected(old('water_type', $tank->water_type) === 'brackish')>Air Payau</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kapasitas (Liter)</label>
                <input type="number" min="1" name="capacity_liters" value="{{ old('capacity_liters', $tank->capacity_liters) }}"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $tank->is_active))>
            <span>Tangki aktif beroperasi</span>
        </label>

        <div class="pt-2">
            <button type="submit" class="w-full py-3 rounded-xl bg-deep-sea hover:bg-aquatic-teal text-white font-heading font-bold text-sm transition">
                Perbarui Tangki
            </button>
        </div>
    </form>
</div>
@endsection
