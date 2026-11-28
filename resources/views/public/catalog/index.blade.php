@extends('layouts.public')

@section('title', 'Katalog Spesies Akuarium Karantina — Barantin')

@section('content')
<div x-data="catalogFilter()" class="pb-8">
    {{-- Hero Section dengan Search Bar Besar --}}
    <section class="bg-gradient-to-br from-deep-sea via-deep-sea to-aquatic-teal text-white py-10 sm:py-14 px-4">
        <div class="max-w-5xl mx-auto text-center">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-inst-gold mb-4">
                Pusat Literasi Biosekuriti Perikanan
            </span>
            <h1 class="font-heading text-2xl sm:text-4xl font-extrabold tracking-tight">
                Katalog Biota Akuarium Karantina
            </h1>
            <p class="mt-2.5 text-sm sm:text-base text-slate-200 max-w-2xl mx-auto">
                Pindai QR Code pada kaca akuarium atau telusuri koleksi biota air, status konservasi, dan pemantauan kualitas air secara langsung.
            </p>

            {{-- Search Bar Real-Time --}}
            <div class="mt-6 max-w-2xl mx-auto relative">
                <div class="relative flex items-center">
                    <svg class="w-5 h-5 text-slate-400 absolute left-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="text"
                           x-model="search"
                           @input.debounce.300ms="fetchCatalog()"
                           placeholder="Cari nama lokal atau nama ilmiah (contoh: Arwana, Scleropages)..."
                           class="w-full pl-12 pr-12 py-3.5 sm:py-4 rounded-2xl bg-white text-slate-800 placeholder-slate-400 text-sm sm:text-base shadow-lg focus:outline-none focus:ring-4 focus:ring-inst-gold/40">
                    <button x-show="search.length > 0" x-cloak @click="search = ''; fetchCatalog()"
                            class="absolute right-4 text-slate-400 hover:text-slate-600 text-sm font-semibold">
                        Reset
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Filter Bar --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-5">
        <div class="bg-white rounded-2xl shadow-md border border-slate-200 p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                <select x-model="waterType" @change="fetchCatalog()"
                        class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-aquatic-teal focus:ring-2 focus:ring-aquatic-teal/20 outline-none">
                    <option value="">Semua Jenis Perairan</option>
                    <option value="freshwater">Air Tawar</option>
                    <option value="marine">Air Laut</option>
                    <option value="brackish">Air Payau</option>
                </select>

                <select x-model="conservationStatus" @change="fetchCatalog()"
                        class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-aquatic-teal focus:ring-2 focus:ring-aquatic-teal/20 outline-none">
                    <option value="">Semua Status Regulasi</option>
                    <option value="dilindungi">Dilindungi (Permen LHK)</option>
                    <option value="cites_appendix_1">CITES Appendix I</option>
                    <option value="cites_appendix_2">CITES Appendix II</option>
                    <option value="invasif">Jenis Asing Invasif (JAI)</option>
                    <option value="tidak_dilindungi">Tidak Dilindungi</option>
                </select>

                <select x-model="tankId" @change="fetchCatalog()"
                        class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-aquatic-teal focus:ring-2 focus:ring-aquatic-teal/20 outline-none">
                    <option value="">Semua Nomor Tangki</option>
                    @foreach ($tanks as $tank)
                        <option value="{{ $tank->id }}">#{{ $tank->tank_code }} — {{ $tank->location }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center justify-between md:justify-end gap-3 text-xs sm:text-sm text-slate-500 shrink-0">
                <span>Menampilkan <strong class="text-deep-sea" x-text="total">{{ $species->total() }}</strong> spesies</span>
                <button x-show="hasActiveFilters()" x-cloak @click="resetAll()"
                        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition">
                    Reset Filter
                </button>
            </div>
        </div>
    </section>

    {{-- Grid Katalog Spesies --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-8 relative">
        <div x-show="loading" x-cloak class="absolute inset-0 z-10 bg-surface/70 backdrop-blur-[1px] flex items-start justify-center pt-16">
            <div class="px-4 py-2 rounded-xl bg-deep-sea text-white text-sm font-semibold shadow">
                Memuat katalog...
            </div>
        </div>

        <div id="species-grid-container" x-ref="grid">
            @include('public.partials.species-grid', ['species' => $species])
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function catalogFilter() {
    return {
        search: @js(request('search', '')),
        waterType: @js(request('water_type', '')),
        conservationStatus: @js(request('conservation_status', '')),
        tankId: @js(request('tank_id', '')),
        total: {{ $species->total() }},
        loading: false,

        hasActiveFilters() {
            return this.search !== '' || this.waterType !== '' || this.conservationStatus !== '' || this.tankId !== '';
        },

        resetAll() {
            this.search = '';
            this.waterType = '';
            this.conservationStatus = '';
            this.tankId = '';
            this.fetchCatalog();
        },

        async fetchCatalog() {
            this.loading = true;
            const params = new URLSearchParams();
            if (this.search) params.set('search', this.search);
            if (this.waterType) params.set('water_type', this.waterType);
            if (this.conservationStatus) params.set('conservation_status', this.conservationStatus);
            if (this.tankId) params.set('tank_id', this.tankId);

            const url = `{{ route('public.catalog.index') }}` + (params.toString() ? `?${params.toString()}` : '');
            window.history.replaceState({}, '', url);

            try {
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const json = await res.json();
                this.$refs.grid.innerHTML = json.html;
                this.total = json.total;
            } catch (e) {
                console.error('Gagal memuat katalog:', e);
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush
