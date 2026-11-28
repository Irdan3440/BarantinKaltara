<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Stiker QR Code Akuarium — Barantin</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-barantin.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-heading { font-family: 'Plus Jakarta Sans', sans-serif; }
        .qr-svg svg { width: 100%; height: 100%; display: block; }
        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            body { background: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .sticker-card { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">

    {{-- Toolbar Atas (Disembunyikan saat print) --}}
    <div class="no-print sticky top-0 z-30 bg-[#0B3954] text-white px-6 py-4 shadow-md flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-heading font-bold text-lg">Lembar Cetak Stiker QR Code Akuarium</h1>
            <p class="text-xs text-slate-300">Total {{ $speciesList->count() }} label siap cetak pada kertas stiker A4.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.species.index') }}"
               class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold transition">
                &larr; Kembali
            </a>
            <button type="button" onclick="window.print()"
                    class="px-5 py-2 rounded-xl bg-[#F4A261] hover:bg-amber-500 text-[#0B3954] text-xs sm:text-sm font-heading font-bold transition shadow">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    {{-- Grid Stiker QR Siap Tempel --}}
    <main class="max-w-5xl mx-auto p-6">
        @if ($speciesList->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500">
                Tidak ada spesies untuk dicetak.
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @foreach ($speciesList as $species)
                    <div class="sticker-card bg-white rounded-2xl border-2 border-[#0B3954] overflow-hidden shadow-sm flex flex-col">
                        {{-- Header Institusional Stiker --}}
                        <div class="bg-[#0B3954] text-white px-4 py-2.5 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <img src="{{ asset('images/logo-barantin.png') }}"
                                     alt="Logo Barantin"
                                     class="w-7 h-7 rounded-full object-contain shrink-0">
                                <div class="leading-tight">
                                    <span class="block font-heading font-extrabold text-xs tracking-wider text-[#F4A261]">
                                        BARANTIN AQUARIUM
                                    </span>
                                    <span class="block text-[10px] text-slate-200">Badan Karantina Indonesia</span>
                                </div>
                            </div>
                            @if ($species->tank)
                                <span class="px-2.5 py-1 rounded-lg bg-[#087E8B] text-white font-heading font-bold text-xs tracking-wide">
                                    #{{ $species->tank->tank_code }}
                                </span>
                            @endif
                        </div>

                        {{-- Isi Stiker: QR Code + Identitas --}}
                        <div class="p-4 flex items-center gap-4 flex-1">
                            <div class="qr-svg w-32 h-32 shrink-0 border border-slate-200 rounded-xl p-1.5 bg-white">
                                {!! $species->inline_qr_svg !!}
                            </div>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <h2 class="font-heading font-extrabold text-base text-[#0B3954] leading-snug">
                                    {{ $species->local_name }}
                                </h2>
                                <p class="text-xs italic text-[#087E8B] font-semibold">
                                    {{ $species->scientific_name }}
                                </p>

                                <div class="pt-1.5 flex flex-wrap gap-1.5">
                                    @if ($species->tank)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold">
                                            {{ $species->tank->water_type_label }}
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-semibold">
                                        {{ $species->conservation_status_label }}
                                    </span>
                                </div>

                                <p class="text-[10px] text-slate-500 pt-1 leading-relaxed">
                                    Pindai QR Code untuk informasi taksonomi, status karantina &amp; kualitas air terkini.
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </main>

</body>
</html>
