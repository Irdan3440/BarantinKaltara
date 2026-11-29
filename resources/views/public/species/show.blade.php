@extends('layouts.public')

@section('title', "{$species['local_name']} ({$species['scientific_name']}) — Barantin Aquarium")

@section('content')
@php
    $validImages = collect($species['images'] ?? []);
    $primaryImg = $validImages->firstWhere('is_primary', true) ?? $validImages->first();
    $initialImageUrl = $primaryImg['image_url'] ?? null;

    $qBadge = match($species['quarantine_status']) {
        'sehat' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'observasi' => 'bg-amber-100 text-amber-800 border-amber-200',
        'karantina_ketat' => 'bg-red-100 text-red-800 border-red-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };

    $cBadge = match($species['conservation_status']) {
        'dilindungi', 'cites_appendix_1' => 'bg-red-100 text-red-800 border-red-200',
        'invasif' => 'bg-orange-100 text-orange-800 border-orange-200',
        'cites_appendix_2' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
        default => 'bg-emerald-100 text-emerald-800 border-emerald-200',
    };

    $taxonomy = $species['taxonomy'] ?? [];
    $ideal = $species['ideal_water_params'] ?? [];
    $latest = $species['latest_log'] ?? null;
    $tank = $species['tank'] ?? null;
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8"
     x-data="{
        activeTab: 'taksonomi',
        activeImage: @js($initialImageUrl),
        lightboxOpen: false
     }">

    {{-- Breadcrumb --}}
    <div class="mb-4 flex items-center justify-between gap-2 text-xs sm:text-sm">
        <a href="{{ route('public.catalog.index') }}" class="inline-flex items-center gap-1.5 text-aquatic-teal hover:text-deep-sea font-semibold">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Katalog</span>
        </a>
        @if ($tank)
            <span class="px-3 py-1 rounded-full bg-deep-sea text-white text-xs font-bold">
                Tangki #{{ $tank['tank_code'] }}
            </span>
        @endif
    </div>

    {{-- Hero Card: Galeri 4:3 + Identitas Utama --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-12">
            {{-- Galeri Foto 4:3 --}}
            <div class="lg:col-span-6 bg-slate-900 relative">
                <div class="aspect-[4/3] relative overflow-hidden">
                    @if ($validImages->isNotEmpty())
                        <img :src="activeImage"
                             alt="{{ $species['local_name'] }}"
                             class="w-full h-full object-cover">
                        <button @click="lightboxOpen = true"
                                type="button"
                                class="absolute bottom-3 right-3 px-3 py-1.5 rounded-xl bg-black/65 hover:bg-black/85 text-white text-xs font-semibold backdrop-blur flex items-center gap-1.5 transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                            </svg>
                            <span>Perbesar Foto</span>
                        </button>
                    @else
                        <div class="w-full h-full bg-gradient-to-br from-deep-sea to-aquatic-teal flex flex-col items-center justify-center text-white/85 p-6 text-center">
                            <svg class="w-16 h-16 mb-3 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z" />
                            </svg>
                            <p class="font-heading font-bold text-lg">{{ $species['local_name'] }}</p>
                            <p class="text-xs italic text-slate-200 mt-1">{{ $species['scientific_name'] }}</p>
                        </div>
                    @endif
                </div>

                @if ($validImages->count() > 1)
                    <div class="p-3 bg-slate-950/90 flex items-center gap-2 overflow-x-auto">
                        @foreach ($validImages as $img)
                            <button type="button"
                                    @click="activeImage = @js($img['image_url'])"
                                    :class="activeImage === @js($img['image_url']) ? 'ring-2 ring-inst-gold opacity-100' : 'opacity-60 hover:opacity-100'"
                                    class="w-16 h-12 rounded-lg overflow-hidden shrink-0 transition">
                                <img src="{{ $img['image_url'] }}" alt="Thumbnail" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Identitas & Status Utama --}}
            <div class="lg:col-span-6 p-5 sm:p-7 flex flex-col justify-between gap-5">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="px-3 py-1 rounded-full border text-xs font-semibold {{ $qBadge }}">
                            {{ $species['quarantine_status_label'] }}
                        </span>
                        <span class="px-3 py-1 rounded-full border text-xs font-semibold {{ $cBadge }}">
                            {{ $species['conservation_status_label'] }}
                        </span>
                    </div>

                    <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-deep-sea leading-tight">
                        {{ $species['local_name'] }}
                    </h1>
                    <p class="text-base sm:text-lg italic text-aquatic-teal font-medium mt-1">
                        {{ $species['scientific_name'] }}
                    </p>

                    <div class="mt-5 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-xs text-slate-500">Lokasi Tangki</p>
                            <p class="font-semibold text-deep-sea mt-0.5">
                                {{ $tank ? "#{$tank['tank_code']} ({$tank['water_type_label']})" : 'Belum ditetapkan' }}
                            </p>
                            @if ($tank)
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $tank['location'] }}</p>
                            @endif
                        </div>

                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-xs text-slate-500">Jumlah Spesimen</p>
                            <p class="font-semibold text-deep-sea mt-0.5">{{ $species['specimen_count'] }} Individu</p>
                            @if ($species['quarantine_days'] !== null)
                                <p class="text-[11px] text-slate-500 mt-0.5">Hari ke-{{ $species['quarantine_days'] }} karantina</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Ringkasan Kondisi Air Terkini --}}
                <div class="rounded-xl bg-deep-sea text-white p-4 flex items-center justify-between gap-4">
                    @if ($latest)
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-inst-gold font-semibold">Pemantauan Terakhir</p>
                            <p class="text-xs text-slate-300 mt-0.5">{{ $latest['checked_at_formatted'] }} WIB</p>
                        </div>
                        <div class="flex items-center gap-4 text-right">
                            <div>
                                <span class="block text-[11px] text-slate-300">Suhu</span>
                                <span class="font-heading font-bold text-lg">{{ $latest['temperature'] }}°C</span>
                            </div>
                            <div>
                                <span class="block text-[11px] text-slate-300">pH</span>
                                <span class="font-heading font-bold text-lg">{{ $latest['ph_level'] }}</span>
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-slate-300">Belum ada log pemeriksaan kualitas air terbaru.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Tab Informasi Detail --}}
    <div class="mt-6 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 flex overflow-x-auto">
            <button type="button" @click="activeTab = 'taksonomi'"
                    :class="activeTab === 'taksonomi' ? 'border-aquatic-teal text-deep-sea bg-teal-50/40' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="px-5 py-3.5 text-sm font-heading font-bold border-b-2 whitespace-nowrap transition">
                Taksonomi &amp; Deskripsi
            </button>
            <button type="button" @click="activeTab = 'kualitas_air'"
                    :class="activeTab === 'kualitas_air' ? 'border-aquatic-teal text-deep-sea bg-teal-50/40' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="px-5 py-3.5 text-sm font-heading font-bold border-b-2 whitespace-nowrap transition">
                Kualitas Air &amp; Karantina
            </button>
            <button type="button" @click="activeTab = 'biosekuriti'"
                    :class="activeTab === 'biosekuriti' ? 'border-aquatic-teal text-deep-sea bg-teal-50/40' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="px-5 py-3.5 text-sm font-heading font-bold border-b-2 whitespace-nowrap transition">
                Biosekuriti &amp; Regulasi
            </button>
        </div>

        <div class="p-5 sm:p-7">
            {{-- Tab 1: Taksonomi & Deskripsi --}}
            <div x-show="activeTab === 'taksonomi'" class="space-y-6">
                <div>
                    <h2 class="font-heading font-bold text-base text-deep-sea mb-2">Deskripsi Morfologi &amp; Habitat</h2>
                    <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
                        {{ $species['description'] ?: 'Belum ada deskripsi tertulis untuk spesies ini.' }}
                    </p>
                </div>

                <div>
                    <h2 class="font-heading font-bold text-base text-deep-sea mb-3">Klasifikasi Taksonomi</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5">
                        @foreach (['kingdom' => 'Kingdom', 'phylum' => 'Phylum', 'class' => 'Class', 'order' => 'Order', 'family' => 'Family', 'genus' => 'Genus', 'species' => 'Species'] as $key => $label)
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                                <span class="block text-[11px] uppercase tracking-wider text-slate-400 font-semibold">{{ $label }}</span>
                                <span class="block text-sm font-semibold text-deep-sea mt-1 {{ in_array($key, ['genus', 'species']) ? 'italic' : '' }}">
                                    {{ $taxonomy[$key] ?? '-' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Tab 2: Kualitas Air & Karantina --}}
            <div x-show="activeTab === 'kualitas_air'" x-cloak class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="rounded-2xl border border-slate-200 p-5 bg-slate-50">
                        <h3 class="font-heading font-bold text-sm uppercase tracking-wider text-slate-500 mb-3">Parameter Air Ideal</h3>
                        <dl class="space-y-2.5 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-slate-600">Rentang Suhu Ideal</dt>
                                <dd class="font-bold text-deep-sea">
                                    {{ $ideal['min_temp'] ?? '-' }}°C – {{ $ideal['max_temp'] ?? '-' }}°C
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-600">Rentang pH Ideal</dt>
                                <dd class="font-bold text-deep-sea">
                                    {{ $ideal['min_ph'] ?? '-' }} – {{ $ideal['max_ph'] ?? '-' }}
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-600">Salinitas / Perairan</dt>
                                <dd class="font-bold text-deep-sea capitalize">
                                    {{ match($ideal['salinity'] ?? '') { 'freshwater' => 'Air Tawar', 'marine' => 'Air Laut', 'brackish' => 'Air Payau', default => '-' } }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl border border-aquatic-teal/30 p-5 bg-teal-50/40">
                        <h3 class="font-heading font-bold text-sm uppercase tracking-wider text-aquatic-teal mb-3">Kondisi Aktual Terbaru</h3>
                        @if ($latest)
                            <dl class="space-y-2.5 text-sm">
                                <div class="flex justify-between">
                                    <dt class="text-slate-600">Suhu Air Terukur</dt>
                                    <dd class="font-bold text-deep-sea">{{ $latest['temperature'] }}°C</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-slate-600">Tingkat pH Terukur</dt>
                                    <dd class="font-bold text-deep-sea">{{ $latest['ph_level'] }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-slate-600">Kondisi Spesimen</dt>
                                    <dd class="font-bold text-deep-sea">{{ $latest['condition_label'] }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-slate-600">Petugas Pemeriksa</dt>
                                    <dd class="font-medium text-slate-700">{{ $latest['user_name'] }}</dd>
                                </div>
                            </dl>
                            @if ($latest['notes'])
                                <p class="mt-3 pt-3 border-t border-teal-200/60 text-xs text-slate-600 italic">
                                    "{{ $latest['notes'] }}"
                                </p>
                            @endif
                        @else
                            <p class="text-sm text-slate-500">Belum ada data pemeriksaan terbaru.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tab 3: Biosekuriti & Regulasi --}}
            <div x-show="activeTab === 'biosekuriti'" x-cloak class="space-y-4">
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Status Regulasi &amp; Konservasi</p>
                    <p class="font-heading font-bold text-lg text-amber-950 mt-1">{{ $species['conservation_status_label'] }}</p>
                </div>

                <div>
                    <h2 class="font-heading font-bold text-base text-deep-sea mb-2">Catatan Biosekuriti, HPIK &amp; Syarat Lalu Lintas</h2>
                    <p class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line">
                        {{ $species['biosecurity_notes'] ?: 'Belum ada catatan biosekuriti khusus untuk spesies ini.' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Lightbox Modal --}}
    <div x-show="lightboxOpen" x-cloak
         @keydown.escape.window="lightboxOpen = false"
         @click.self="lightboxOpen = false"
         class="fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-4">
        <button @click="lightboxOpen = false"
                class="absolute top-4 right-4 text-white/80 hover:text-white p-2 rounded-full bg-white/10">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <img :src="activeImage" alt="{{ $species['local_name'] }}" class="max-h-[85vh] max-w-full rounded-xl shadow-2xl">
    </div>
</div>
@endsection
