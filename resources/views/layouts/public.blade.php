<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Katalog Akuarium Karantina — Barantin')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-barantin.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'deep-sea': '#0B3954',
                        'aquatic-teal': '#087E8B',
                        'inst-gold': '#F4A261',
                        'surface': '#F8FAFC',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        heading: ['Plus Jakarta Sans', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Inter', sans-serif; background-color: #F8FAFC; }
        h1, h2, h3, h4, .font-heading { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col text-slate-800 antialiased">

    {{-- Header Ringkas Mobile-First --}}
    <header class="sticky top-0 z-40 bg-deep-sea/95 backdrop-blur border-b border-white/10 text-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('public.catalog.index') }}" class="flex items-center gap-3 group">
                <img src="{{ asset('images/logo-barantin.png') }}"
                     alt="Logo Badan Karantina Indonesia"
                     class="w-10 h-10 rounded-full object-contain bg-white/5 p-0.5 shrink-0">
                <div class="leading-tight">
                    <span class="block font-heading font-bold text-sm sm:text-base tracking-tight group-hover:text-inst-gold transition">
                        BARANTIN AQUARIUM
                    </span>
                    <span class="block text-[11px] text-slate-300">Badan Karantina Indonesia</span>
                </div>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                @auth
                    <a href="{{ route('admin.dashboard') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold bg-aquatic-teal hover:bg-teal-600 text-white transition shadow-sm">
                        <span>Panel Petugas</span>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs sm:text-sm font-medium bg-white/10 hover:bg-white/20 text-white border border-white/15 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                        <span>Login Petugas</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer Institusional --}}
    <footer class="bg-deep-sea text-slate-300 border-t border-white/10 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs sm:text-sm">
            <div>
                <p class="font-heading font-semibold text-white">Sistem Informasi &amp; Katalog Spesies Akuarium Karantina</p>
                <p class="text-slate-400 mt-0.5">Badan Karantina Indonesia (Barantin) — Literasi Biosekuriti Perikanan</p>
            </div>
            <p class="text-slate-400">&copy; {{ date('Y') }} Barantin. Seluruh hak cipta dilindungi.</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
