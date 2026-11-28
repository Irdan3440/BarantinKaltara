@extends('layouts.admin')

@section('page_title', 'Log Pemantauan Kualitas Air')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <form method="GET" action="{{ route('admin.monitoring.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
        <select name="species_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
            <option value="">Semua Spesies</option>
            @foreach ($speciesList as $sp)
                <option value="{{ $sp->id }}" @selected(request('species_id') == $sp->id)>
                    {{ $sp->local_name }} (#{{ $sp->tank?->tank_code ?? '-' }})
                </option>
            @endforeach
        </select>

        <select name="condition" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
            <option value="">Semua Kondisi</option>
            <option value="sehat" @selected(request('condition') === 'sehat')>Sehat</option>
            <option value="lemas" @selected(request('condition') === 'lemas')>Lemas</option>
            <option value="sakit" @selected(request('condition') === 'sakit')>Sakit</option>
            <option value="mati" @selected(request('condition') === 'mati')>Mati</option>
        </select>

        <input type="date" name="date" value="{{ request('date') }}"
               class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-aquatic-teal outline-none">

        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold hover:bg-slate-700 transition">
            Filter
        </button>
    </form>

    <a href="{{ route('admin.monitoring.create') }}"
       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-aquatic-teal hover:bg-teal-700 text-white text-sm font-semibold transition shadow-sm shrink-0">
        <span>+ Input Log Cepat</span>
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Waktu Cek</th>
                    <th class="px-5 py-3.5">Spesies &amp; Tangki</th>
                    <th class="px-5 py-3.5">Suhu</th>
                    <th class="px-5 py-3.5">pH</th>
                    <th class="px-5 py-3.5">Kondisi</th>
                    <th class="px-5 py-3.5">Catatan</th>
                    <th class="px-5 py-3.5">Petugas</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                            {{ $log->checked_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-deep-sea">{{ $log->species?->local_name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">#{{ $log->species?->tank?->tank_code ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-3.5 font-semibold">{{ $log->temperature }}°C</td>
                        <td class="px-5 py-3.5 font-semibold">{{ $log->ph_level }}</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                {{ $log->condition === 'sehat' ? 'bg-emerald-100 text-emerald-800' : ($log->condition === 'lemas' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                {{ $log->condition_label }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-600 max-w-xs truncate">{{ $log->notes ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-xs text-slate-600">{{ $log->user?->name ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-right">
                            @if (auth()->user()->isSuperAdmin() || $log->user_id === auth()->id())
                                <form method="POST" action="{{ route('admin.monitoring.destroy', $log) }}" class="inline"
                                      onsubmit="return confirm('Hapus log pemantauan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada catatan log pemantauan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())
        <div class="px-5 py-4 border-t border-slate-200">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
