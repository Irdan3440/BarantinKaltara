@if ($species->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
        <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
        </svg>
        <h3 class="font-heading font-bold text-slate-700 text-lg">Spesies tidak ditemukan</h3>
        <p class="text-sm text-slate-500 mt-1">Coba ubah kata kunci pencarian atau atur ulang filter di atas.</p>
    </div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($species as $item)
            @php
                $imageExists = $item->primaryImage && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->primaryImage->image_path);
                $qBadge = match($item->quarantine_status) {
                    'sehat' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    'observasi' => 'bg-amber-100 text-amber-800 border-amber-200',
                    'karantina_ketat' => 'bg-red-100 text-red-800 border-red-200',
                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                };
                $cBadge = match($item->conservation_status) {
                    'dilindungi', 'cites_appendix_1' => 'bg-red-50 text-red-700 border-red-200',
                    'invasif' => 'bg-orange-50 text-orange-700 border-orange-200',
                    'cites_appendix_2' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    default => 'bg-slate-50 text-slate-600 border-slate-200',
                };
            @endphp

            <a href="{{ route('public.species.show', $item->slug) }}"
               class="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md hover:border-aquatic-teal/50 transition flex flex-col">
                {{-- Foto 4:3 --}}
                <div class="relative aspect-[4/3] bg-gradient-to-br from-deep-sea to-aquatic-teal overflow-hidden">
                    @if ($imageExists)
                        <img src="{{ $item->primaryImage->image_url }}"
                             alt="{{ $item->local_name }}"
                             loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-white/80 p-4 text-center">
                            <svg class="w-12 h-12 mb-2 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                            </svg>
                            <span class="text-xs font-medium">{{ $item->scientific_name }}</span>
                        </div>
                    @endif

                    @if ($item->tank)
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-deep-sea/90 backdrop-blur text-white text-xs font-bold tracking-wide shadow">
                            #{{ $item->tank->tank_code }}
                        </span>
                    @endif

                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-lg border text-[11px] font-semibold {{ $qBadge }}">
                        {{ $item->quarantine_status_label }}
                    </span>
                </div>

                <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-3">
                    <div>
                        <h3 class="font-heading font-bold text-base sm:text-lg text-deep-sea group-hover:text-aquatic-teal transition line-clamp-1">
                            {{ $item->local_name }}
                        </h3>
                        <p class="text-xs sm:text-sm italic text-slate-500 mt-0.5 line-clamp-1">{{ $item->scientific_name }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                        <span class="px-2 py-0.5 rounded-md border text-[11px] font-medium {{ $cBadge }}">
                            {{ $item->conservation_status_label }}
                        </span>

                        @if ($item->tank)
                            <span class="px-2 py-0.5 rounded-md bg-teal-50 text-aquatic-teal text-[11px] font-medium">
                                {{ $item->tank->water_type_label }}
                            </span>
                        @endif
                    </div>

                    @if ($item->latestLog)
                        <div class="flex items-center justify-between text-xs text-slate-500 bg-slate-50 rounded-lg px-3 py-2">
                            <span>Suhu: <strong class="text-slate-700">{{ $item->latestLog->temperature }}°C</strong></span>
                            <span>pH: <strong class="text-slate-700">{{ $item->latestLog->ph_level }}</strong></span>
                            <span class="text-[11px] text-slate-400">{{ $item->latestLog->checked_at->diffForHumans() }}</span>
                        </div>
                    @endif
                </div>
            </a>
        @endforeach
    </div>

    @if ($species->hasPages())
        <div class="mt-8">
            {{ $species->links() }}
        </div>
    @endif
@endif
