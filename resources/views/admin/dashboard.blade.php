@extends('layouts.admin')

@section('page_title', 'Dashboard Operasional')

@section('content')
{{-- 4 Kartu Statistik --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Spesies</p>
        <p class="font-heading text-3xl font-extrabold text-deep-sea mt-2">{{ $stats['total_species'] }}</p>
        <p class="text-xs text-slate-500 mt-1">Spesies aktif terdaftar</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Individu Biota</p>
        <p class="font-heading text-3xl font-extrabold text-aquatic-teal mt-2">{{ $stats['total_specimens'] }}</p>
        <p class="text-xs text-slate-500 mt-1">Total spesimen di akuarium</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Observasi &amp; Karantina</p>
        <p class="font-heading text-3xl font-extrabold text-inst-gold mt-2">{{ $stats['in_observation'] }}</p>
        <p class="text-xs text-slate-500 mt-1">Memerlukan pemantauan aktif</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tangki Aktif</p>
        <p class="font-heading text-3xl font-extrabold text-deep-sea mt-2">{{ $stats['active_tanks'] }}</p>
        <p class="text-xs text-slate-500 mt-1">Unit tangki beroperasi</p>
    </div>
</div>

{{-- Panel Peringatan Karantina Otomatis --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm mb-6 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
        <div class="flex items-center gap-2.5">
            <span class="w-2.5 h-2.5 rounded-full {{ $alerts['total_alerts'] > 0 ? 'bg-red-500 animate-pulse' : 'bg-emerald-500' }}"></span>
            <h2 class="font-heading font-bold text-base text-deep-sea">Peringatan Karantina &amp; Pemantauan Harian</h2>
        </div>
        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $alerts['total_alerts'] > 0 ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }}">
            {{ $alerts['total_alerts'] }} Peringatan
        </span>
    </div>

    <div class="p-5 grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Masa Karantina >= 14 Hari --}}
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-amber-700 mb-3">
                Masa Karantina &ge; 14 Hari (Evaluasi Release)
            </h3>
            @if ($alerts['completed_quarantine']->isEmpty())
                <p class="text-sm text-slate-500 bg-slate-50 rounded-xl p-4">Tidak ada spesies yang melewati batas 14 hari.</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($alerts['completed_quarantine'] as $item)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/70 p-3.5">
                            <div>
                                <p class="font-semibold text-sm text-deep-sea">{{ $item->local_name }}</p>
                                <p class="text-xs text-slate-600">
                                    Tangki #{{ $item->tank?->tank_code ?? '-' }} • Hari ke-{{ $item->quarantine_days }}
                                </p>
                            </div>
                            <a href="{{ route('admin.species.edit', $item) }}"
                               class="px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition">
                                Tinjau
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Belum Dicek Dalam 24 Jam --}}
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-red-700 mb-3">
                Belum Diperiksa dalam 24 Jam Terakhir
            </h3>
            @if ($alerts['overdue_monitoring']->isEmpty())
                <p class="text-sm text-slate-500 bg-slate-50 rounded-xl p-4">Semua spesies karantina sudah diperiksa hari ini.</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($alerts['overdue_monitoring'] as $item)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50/70 p-3.5">
                            <div>
                                <p class="font-semibold text-sm text-deep-sea">{{ $item->local_name }}</p>
                                <p class="text-xs text-slate-600">
                                    Tangki #{{ $item->tank?->tank_code ?? '-' }} •
                                    {{ $item->latestLog ? 'Terakhir ' . $item->latestLog->checked_at->diffForHumans() : 'Belum pernah dicek' }}
                                </p>
                            </div>
                            <a href="{{ route('admin.monitoring.create', ['species_id' => $item->id]) }}"
                               class="px-3 py-1.5 rounded-lg bg-aquatic-teal text-white text-xs font-semibold hover:bg-teal-700 transition">
                                Input Log
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Log Pemantauan Terbaru --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="font-heading font-bold text-base text-deep-sea">Log Pemeriksaan Air Terbaru</h2>
        <a href="{{ route('admin.monitoring.index') }}" class="text-xs font-semibold text-aquatic-teal hover:underline">
            Lihat Semua &rarr;
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Spesies / Tangki</th>
                    <th class="px-5 py-3">Suhu &amp; pH</th>
                    <th class="px-5 py-3">Kondisi</th>
                    <th class="px-5 py-3">Petugas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($recentLogs as $log)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">
                            {{ $log->checked_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-5 py-3">
                            <p class="font-semibold text-deep-sea">{{ $log->species?->local_name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">#{{ $log->species?->tank?->tank_code ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <span class="font-semibold">{{ $log->temperature }}°C</span> /
                            <span class="font-semibold">pH {{ $log->ph_level }}</span>
                        </td>
                        <td class="px-5 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                {{ $log->condition_label }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-xs text-slate-600">{{ $log->user?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada log pemantauan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
