@props([
    'title' => 'AYO — Aspirasi Yang Otentik',
])

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        (function() {
            const stored = localStorage.getItem('ayo-theme');
            if (stored === 'light') {
                document.documentElement.classList.remove('dark');
            } else if (stored === 'dark') {
                document.documentElement.classList.add('dark');
            } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .wysiwyg-content ul { list-style-type: disc !important; padding-left: 1.5rem !important; margin: 0.5rem 0; }
        .wysiwyg-content ol { list-style-type: decimal !important; padding-left: 1.5rem !important; margin: 0.5rem 0; }
        .wysiwyg-content p { margin-bottom: 0.5rem; }
        .wysiwyg-content strong, .wysiwyg-content b { font-weight: bold !important; }
        .wysiwyg-content em, .wysiwyg-content i { font-style: italic !important; }
        .wysiwyg-content u { text-decoration: underline !important; }
    </style>

    @stack('styles')
</head>
<body class="bg-slate-50 dark:bg-[#0F1014] text-slate-900 dark:text-slate-200 antialiased min-h-screen flex flex-col font-sans">

    {{-- Navbar Atas --}}
    <header class="bg-white/80 dark:bg-[#0F1014]/80 backdrop-blur border-b border-slate-200 dark:border-white/5 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            
            {{-- Kiri: Logo & Tenant --}}
            <a href="{{ route('beranda') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary-600 flex items-center justify-center shadow-lg shadow-primary-600/30">
                    <span class="text-white font-extrabold text-lg">A</span>
                </div>
                <div>
                    <div class="font-extrabold text-base tracking-tight text-slate-900 dark:text-white leading-none">AYO</div>
                    <div class="text-[10px] uppercase tracking-widest text-slate-500 font-semibold mt-0.5">
                        {{ app()->bound('tenant') ? app('tenant')->nama_pemda : 'Aspirasi Yang Otentik' }}
                    </div>
                </div>
            </a>

            {{-- Menu Navigasi (desktop) --}}
            <nav class="hidden md:flex items-center gap-1">
                <a href="{{ route('beranda') }}"
                   class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 transition {{ request()->is('/') ? 'text-primary-600 dark:text-primary-400' : '' }}">
                    Beranda
                </a>
                <a href="{{ route('kamus.publik.index') }}"
                   class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 transition {{ request()->routeIs('kamus.publik.*') ? 'text-primary-600 dark:text-primary-400' : '' }}">
                    Kamus
                </a>
                <a href="/jadwal-musrenbang"
                   class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 transition {{ request()->is('jadwal-musrenbang') ? 'text-primary-600 dark:text-primary-400' : '' }}">
                    Jadwal
                </a>
                <a href="/cek-status"
                   class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 transition {{ request()->is('cek-status*') ? 'text-primary-600 dark:text-primary-400' : '' }}">
                    Cek Status
                </a>
                <a href="{{ route('publik.peta-usulan') }}"
                   class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 transition {{ request()->routeIs('publik.peta-usulan') ? 'text-primary-600 dark:text-primary-400' : '' }}">
                    Peta Usulan
                </a>
            </nav>

            {{-- Kanan: Aksi --}}
            <div class="flex items-center gap-3">
                {{-- Hamburger mobile --}}
                <button type="button" x-data @click="$refs.mobileNav.classList.toggle('hidden')"
                        class="md:hidden p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>

                {{-- Theme Toggle --}}
                <button type="button" id="theme-toggle" title="Toggle theme" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400 transition">
                    <i data-lucide="sun" class="w-5 h-5 dark:hidden"></i>
                    <i data-lucide="moon" class="w-5 h-5 hidden dark:block"></i>
                </button>

                @auth
                    <a href="{{ route('warga.beranda') }}" class="text-sm font-bold text-primary-600 hover:text-primary-700 bg-primary-50 dark:bg-primary-500/10 px-4 py-2 rounded-lg transition">
                        Dashboard Saya
                    </a>
                @else
                    <a href="{{ route('warga.masuk') }}" class="text-sm font-bold text-white bg-slate-500 dark:bg-primary-600 hover:bg-slate-800 dark:hover:bg-primary-700 px-5 py-2 rounded-lg shadow-sm transition">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

     {{-- Menu mobile --}}
     <div x-ref="mobileNav" class="hidden md:hidden bg-white dark:bg-[#0F1014] border-b border-slate-200 dark:border-white/5">
        <div class="max-w-7xl mx-auto px-4 py-2 flex flex-col">
            <a href="{{ route('beranda') }}" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Beranda</a>
            <a href="{{ route('kamus.publik.index') }}" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Kamus</a>
            <a href="/jadwal-musrenbang" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Jadwal</a>
            <a href="/cek-status" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Cek Status</a>
        </div>
    </div>

    {{-- Konten Utama --}}
    <main class="flex-1 w-full">
        {{ $slot }}
    </main>

    {{-- Footer Minimalis --}}
    <footer class="border-t border-slate-200 dark:border-white/5 py-6 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center sm:flex sm:justify-between sm:items-center">
            <p class="text-sm text-slate-500">
                &copy; {{ date('Y') }} {{ app()->bound('tenant') ? app('tenant')->nama_pemda : 'Pemerintah Daerah' }}. 
            </p>
            <p class="text-xs text-slate-400 mt-2 sm:mt-0 font-medium">
                AYO — Aspirasi Yang Otentik
            </p>
        </div>
    </footer>

    <script>
        // Theme Toggle Logic
        document.getElementById('theme-toggle')?.addEventListener('click', function() {
            const html = document.documentElement;
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                localStorage.setItem('ayo-theme', 'light');
            } else {
                html.classList.add('dark');
                localStorage.setItem('ayo-theme', 'dark');
            }
            if (window.lucide) lucide.createIcons();
        });
    </script>

    @stack('scripts')
</body>
</html>