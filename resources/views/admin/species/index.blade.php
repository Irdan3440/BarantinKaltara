@extends('layouts.admin')

@section('page_title', 'Manajemen Katalog Spesies')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <form method="GET" action="{{ route('admin.species.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Cari nama lokal / ilmiah..."
               class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm w-full sm:w-64 focus:border-aquatic-teal outline-none">

        <select name="quarantine_status" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
            <option value="">Semua Status Karantina</option>
            <option value="sehat" @selected(request('quarantine_status') === 'sehat')>Sehat / Koleksi Pamer</option>
            <option value="observasi" @selected(request('quarantine_status') === 'observasi')>Dalam Observasi</option>
            <option value="karantina_ketat" @selected(request('quarantine_status') === 'karantina_ketat')>Karantina Ketat</option>
        </select>

        <select name="tank_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
            <option value="">Semua Tangki</option>
            @foreach ($tanks as $tank)
                <option value="{{ $tank->id }}" @selected(request('tank_id') == $tank->id)>#{{ $tank->tank_code }}</option>
            @endforeach
        </select>

        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold hover:bg-slate-700 transition">
            Filter
        </button>
    </form>

    <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('admin.species.qr-print') }}" target="_blank"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-300 hover:border-aquatic-teal text-deep-sea text-sm font-semibold transition shadow-sm">
            <span>Cetak Stiker QR</span>
        </a>
        <a href="{{ route('admin.species.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-deep-sea hover:bg-aquatic-teal text-white text-sm font-semibold transition shadow-sm">
            <span>+ Tambah Spesies</span>
        </a>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Spesies</th>
                    <th class="px-5 py-3.5">Tangki</th>
                    <th class="px-5 py-3.5">Status Karantina</th>
                    <th class="px-5 py-3.5">Regulasi</th>
                    <th class="px-5 py-3.5">QR Code</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($species as $item)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-deep-sea">{{ $item->local_name }}</p>
                            <p class="text-xs italic text-slate-500">{{ $item->scientific_name }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $item->specimen_count }} individu</p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @if ($item->tank)
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-deep-sea font-semibold text-xs">
                                    #{{ $item->tank->tank_code }}
                                </span>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold
                                {{ $item->quarantine_status === 'sehat' ? 'bg-emerald-100 text-emerald-800' : ($item->quarantine_status === 'observasi' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                {{ $item->quarantine_status_label }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-600">
                            {{ $item->conservation_status_label }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <a href="{{ route('admin.species.qr-download', $item) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-teal-50 text-aquatic-teal hover:bg-aquatic-teal hover:text-white text-xs font-semibold transition">
                                Unduh SVG
                            </a>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('public.species.show', $item->slug) }}" target="_blank"
                               class="text-xs font-semibold text-slate-500 hover:text-deep-sea">Publik</a>
                            <a href="{{ route('admin.species.edit', $item) }}"
                               class="text-xs font-semibold text-aquatic-teal hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.species.destroy', $item) }}" class="inline"
                                  onsubmit="return confirm('Arsipkan spesies {{ $item->local_name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Arsipkan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada data spesies.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($species->hasPages())
        <div class="px-5 py-4 border-t border-slate-200">
            {{ $species->links() }}
        </div>
    @endif
</div>
@endsection
