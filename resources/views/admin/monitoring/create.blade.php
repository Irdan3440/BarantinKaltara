@extends('layouts.admin')

@section('page_title', 'Input Log Pemantauan Cepat')

@section('content')
<div class="max-w-lg mx-auto">
    <div class="mb-4">
        <a href="{{ route('admin.monitoring.index') }}" class="text-xs font-semibold text-aquatic-teal hover:underline">&larr; Kembali ke Riwayat Log</a>
    </div>

    <form method="POST" action="{{ route('admin.monitoring.store') }}"
          x-data="{ condition: '{{ old('condition', 'sehat') }}' }"
          class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-5">
        @csrf

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Spesies &amp; Tangki *</label>
            <select name="species_id" required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm bg-white focus:border-aquatic-teal outline-none">
                <option value="">-- Pilih Spesies --</option>
                @foreach ($speciesList as $sp)
                    <option value="{{ $sp->id }}" @selected(old('species_id', $selectedSpeciesId) == $sp->id)>
                        {{ $sp->local_name }} (#{{ $sp->tank?->tank_code ?? '-' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Suhu Air (°C) *</label>
                <input type="number" step="0.1" min="0" max="50" name="temperature"
                       value="{{ old('temperature', '26.5') }}" required inputmode="decimal"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-base font-bold text-deep-sea focus:border-aquatic-teal outline-none">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tingkat pH *</label>
                <input type="number" step="0.1" min="0" max="14" name="ph_level"
                       value="{{ old('ph_level', '7.2') }}" required inputmode="decimal"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-base font-bold text-deep-sea focus:border-aquatic-teal outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-2">Kondisi Spesimen *</label>
            <input type="hidden" name="condition" :value="condition">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                @foreach (['sehat' => 'Sehat', 'lemas' => 'Lemas', 'sakit' => 'Sakit', 'mati' => 'Mati'] as $val => $label)
                    <button type="button" @click="condition = '{{ $val }}'"
                            :class="condition === '{{ $val }}' ? 'bg-deep-sea text-white border-deep-sea shadow-sm' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                            class="py-3 px-3 rounded-xl border text-sm font-bold transition text-center">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Catatan Harian (Opsional)</label>
            <textarea name="notes" rows="3" placeholder="Nafsu makan, perilaku berenang, atau temuan klinis..."
                      class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-aquatic-teal outline-none">{{ old('notes') }}</textarea>
        </div>

        <button type="submit"
                class="w-full py-3.5 px-5 rounded-xl bg-aquatic-teal hover:bg-teal-700 text-white font-heading font-bold text-base transition shadow-md">
            Simpan Log Pemeriksaan
        </button>
    </form>
</div>
@endsection
