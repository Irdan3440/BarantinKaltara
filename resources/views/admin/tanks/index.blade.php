@extends('layouts.admin')

@section('page_title', 'Manajemen Tangki Akuarium')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <form method="GET" action="{{ route('admin.tanks.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Cari kode tangki / lokasi..."
               class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm w-full sm:w-64 focus:border-aquatic-teal outline-none">

        <select name="water_type" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
            <option value="">Semua Jenis Air</option>
            <option value="freshwater" @selected(request('water_type') === 'freshwater')>Air Tawar</option>
            <option value="marine" @selected(request('water_type') === 'marine')>Air Laut</option>
            <option value="brackish" @selected(request('water_type') === 'brackish')>Air Payau</option>
        </select>

        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold hover:bg-slate-700 transition">
            Filter
        </button>
    </form>

    <a href="{{ route('admin.tanks.create') }}"
       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-deep-sea hover:bg-aquatic-teal text-white text-sm font-semibold transition shadow-sm shrink-0">
        <span>+ Tambah Tangki</span>
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Kode Tangki</th>
                    <th class="px-5 py-3.5">Lokasi Zona</th>
                    <th class="px-5 py-3.5">Jenis Air</th>
                    <th class="px-5 py-3.5">Kapasitas</th>
                    <th class="px-5 py-3.5">Penghuni</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($tanks as $tank)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3.5 font-heading font-bold text-deep-sea">#{{ $tank->tank_code }}</td>
                        <td class="px-5 py-3.5 text-slate-700">{{ $tank->location }}</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-1 rounded-md bg-teal-50 text-aquatic-teal text-xs font-semibold">
                                {{ $tank->water_type_label }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">
                            {{ $tank->capacity_liters ? number_format($tank->capacity_liters) . ' L' : '-' }}
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $tank->species_count }} spesies</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $tank->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                {{ $tank->is_active ? 'Aktif' : 'Non-Aktif' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.tanks.edit', $tank) }}" class="text-xs font-semibold text-aquatic-teal hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.tanks.destroy', $tank) }}" class="inline"
                                  onsubmit="return confirm('Hapus tangki #{{ $tank->tank_code }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada data tangki.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tanks->hasPages())
        <div class="px-5 py-4 border-t border-slate-200">{{ $tanks->links() }}</div>
    @endif
</div>
@endsection
