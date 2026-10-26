@props([
    'title' => 'Dashboard Operator — AYO',
    'activeMenu' => 'antrean',
])

<!DOCTYPE html>
<html lang="id" class="dark scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

    <script>
        // Set theme awal SEBELUM render, agar tidak flash
        (function() {
            const stored = localStorage.getItem('ayo-theme');
            if (stored === 'light') {
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
            }

            // Set sidebar state
            if (localStorage.getItem('ayo-sidebar-collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed-early');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 dark:bg-[#0F1014] text-slate-900 dark:text-slate-200 antialiased min-h-screen {{ request()->cookie('sidebar_collapsed') == '1' ? 'sidebar-collapsed' : '' }}">

<div class="flex min-h-screen">

    {{-- ========== SIDEBAR ========== --}}
    <aside id="sidebar"
           class="w-64 border-r border-white/10 dark:border-white/5 flex flex-col fixed h-screen z-30 transition-[width] duration-300 ease-out
                  bg-[#0A0F1E] bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A]
                  dark:bg-none dark:bg-[#16171C]">

        {{-- Logo --}}
        <div class="px-3 py-5 border-b border-white/10 dark:border-white/5">
            <a href="{{ route('operator.beranda') }}" class="sidebar-logo-link flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-primary-600 flex items-center justify-center shadow-lg shadow-primary-600/30 flex-shrink-0">
                    <span class="text-white font-extrabold text-sm">A</span>
                </div>
                <div class="sidebar-label min-w-0">
                    <div class="font-bold text-sm tracking-tight text-white">AYO</div>
                    <div class="text-[9px] uppercase tracking-widest text-white/60 dark:text-slate-500 -mt-0.5">Operator Panel</div>
                </div>
            </a>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto overflow-x-hidden">

            @if (auth()->user()->role === \App\Enums\Role::OP_KELURAHAN)
                {{-- MENU KELURAHAN --}}
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mb-2">Utama</div>

                <a href="{{ route('operator.kelurahan.antrean') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'antrean' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="inbox" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Antrean</span>
                    <span class="sidebar-label ml-auto bg-primary-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">
                        {{ \App\Models\Usulan::where('id_wilayah', auth()->user()->id_wilayah)->whereIn('status', ['USULAN_BARU', 'DIVERIFIKASI'])->count() }}
                    </span>
                </a>

                <a href="{{ route('operator.kelurahan.semua') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'semua' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="file-text" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Semua Usulan</span>
                </a>

                <a href="{{ route('operator.kelurahan.konsep') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'konsep' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="book-open" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Konsep {{ label_kelurahan() }}</span>
                    @php
                        // Badge untuk kelurahan: hitung permintaan perbaikan dari kecamatan yang belum diselesaikan
                        $cntPermintaanDariKec = \App\Models\KonsepPermintaanPerbaikan::whereHas('konsepKelurahan', function ($q) {
                            $q->where('id_wilayah', auth()->user()->id_wilayah);
                        })->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI'])->count();
                    @endphp
                    @if ($cntPermintaanDariKec > 0)
                        <span class="sidebar-label ml-auto bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $cntPermintaanDariKec }}</span>
                    @endif
                </a>

                <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Statistik</span>
                </a>

                <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="map" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Peta Usulan</span>
                </a>
            @elseif (auth()->user()->role === \App\Enums\Role::OP_KECAMATAN)
                {{-- MENU KECAMATAN --}}
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mb-2">Utama</div>

                <a href="{{ route('operator.kecamatan.antrean') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'antrean' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="inbox" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Antrean</span>
                    @php
                        $idKel = \App\Models\Wilayah::where('level','KELURAHAN')->where('id_induk', auth()->user()->id_wilayah)->pluck('id');
                        $cntAntrean = \App\Models\Usulan::whereIn('id_wilayah', $idKel)->where('status', 'DITERUSKAN_KE_KECAMATAN')->count();
                    @endphp
                    <span class="sidebar-label ml-auto bg-primary-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $cntAntrean }}</span>
                </a>

                <a href="{{ route('operator.kecamatan.semua') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'semua' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="file-text" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Semua Usulan</span>
                </a>

                <a href="{{ route('operator.kecamatan.konsep') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'konsep' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="book-open" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Konsep {{ label_kelurahan() }}</span>
                    @php
                        $idKelKonsep = \App\Models\Wilayah::where('level', 'KELURAHAN')
                            ->where('id_induk', auth()->user()->id_wilayah)
                            ->pluck('id');

                        // 1. Konsep baru DISEPAKATI_FORUM yang perlu di-cek
                        $cntKonsepBaru = \App\Models\KonsepKelurahan::whereIn('id_wilayah', $idKelKonsep)
                            ->where('tahun_siklus', 2027)
                            ->where('status', \App\Enums\StatusKonsep::DISEPAKATI_FORUM->value)
                            ->whereDoesntHave('permintaanPerbaikan', function ($q) {
                                $q->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI', 'DIPERBAIKI']);
                            })
                            ->count();

                        // 2. Permintaan perbaikan DIPERBAIKI menunggu verifikasi kecamatan
                        $cntPermintaanPerluVerif = \App\Models\KonsepPermintaanPerbaikan::whereHas('konsepKelurahan', function ($q) use ($idKelKonsep) {
                            $q->whereIn('id_wilayah', $idKelKonsep);
                        })->where('status', \App\Enums\StatusPermintaanKonsep::DIPERBAIKI->value)->count();

                        $cntTotal = $cntKonsepBaru + $cntPermintaanPerluVerif;
                    @endphp
                    @if ($cntTotal > 0)
                        <span class="sidebar-label ml-auto bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $cntTotal }}</span>
                    @endif
                </a>

                <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Musrenbang {{ label_wilayah() }}</span>
                </a>

                <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Statistik</span>
                </a>

                <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="map" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Peta Usulan</span>
                </a>
            @elseif (auth()->user()->role === \App\Enums\Role::BAPPEDA)
                {{-- MENU BAPPEDA --}}
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mb-2">Utama</div>

                <a href="{{ route('operator.bappeda.konsep') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'konsep' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="book-open" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Verifikasi Konsep</span>
                    @php
                        $cntPerluVerifBappeda = \App\Models\KonsepKelurahan::where('tahun_siklus', 2027)
                            ->where('status', \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN->value)
                            ->count();
                    @endphp
                    @if ($cntPerluVerifBappeda > 0)
                        <span class="sidebar-label ml-auto bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $cntPerluVerifBappeda }}</span>
                    @endif
                </a>

                <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Rekap Kota</span>
                </a>

                <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="trending-up" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Statistik</span>
                </a>
            @endif

            <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mt-6 mb-2">Pengaturan</div>

            <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                <i data-lucide="settings" class="w-4 h-4 flex-shrink-0"></i>
                <span class="sidebar-label">Preferensi</span>
            </a>

            <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                <i data-lucide="help-circle" class="w-4 h-4 flex-shrink-0"></i>
                <span class="sidebar-label">Bantuan</span>
            </a>
        </nav>

        {{-- User menu --}}
        <div class="border-t border-white/10 dark:border-white/5 p-3">
            <div class="flex items-center gap-2.5 px-2 py-1.5">
                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary-500 to-indigo-600 flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                </div>
                <div class="sidebar-label flex-1 min-w-0">
                    <div class="text-xs font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[10px] text-white/60 dark:text-slate-500 truncate">{{ auth()->user()->role?->label() }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('operator.keluar') }}" class="mt-2">
                @csrf
                <button type="submit"
                        class="sidebar-nav-link w-full flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition
                               text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="log-out" class="w-3.5 h-3.5 flex-shrink-0"></i>
                    <span class="sidebar-label">Keluar</span>
                </button>
            </form>
        </div>

        {{-- Toggle button — floating di kanan sidebar --}}
        <button type="button" id="sidebar-toggle"
                title="Sembunyikan sidebar"
                class="absolute top-1/2 -translate-y-1/2 -right-3 z-40 w-6 h-6 rounded-full
                       bg-white dark:bg-[#16171C] border-2 border-slate-200 dark:border-white/10 shadow-md
                       flex items-center justify-center hover:scale-110 transition">
            <i data-lucide="chevron-left" class="w-3 h-3 text-slate-600 dark:text-slate-400 sidebar-icon-expanded"></i>
            <i data-lucide="chevron-right" class="w-3 h-3 text-slate-600 dark:text-slate-400 sidebar-icon-collapsed hidden"></i>
        </button>
    </aside>

    {{-- ========== MAIN AREA ========== --}}
    <div id="main-area" class="flex-1 ml-64 transition-[margin] duration-300 ease-out">

        {{-- Header --}}
        <header class="bg-white/80 dark:bg-[#0F1014]/80 backdrop-blur border-b border-slate-200 dark:border-white/5 sticky top-0 z-20">
            <div class="flex items-center justify-between px-6 py-3">
                <div class="flex-1 max-w-lg">
                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 dark:text-slate-500 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input type="text" placeholder="Cari kode usulan, NIK, atau kata kunci..."
                               class="w-full bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-lg pl-9 pr-16 py-2 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none focus:border-primary-500 dark:focus:border-primary-500/50 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20 transition">
                        <kbd class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] text-slate-400 dark:text-slate-500 bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded px-1.5 py-0.5">⌘K</kbd>
                    </div>
                </div>
                <div class="flex items-center gap-2 ml-4">
                    <button type="button" id="theme-toggle" title="Toggle theme"
                            class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">
                        <i data-lucide="sun" class="w-4 h-4 dark:hidden"></i>
                        <i data-lucide="moon" class="w-4 h-4 hidden dark:block"></i>
                    </button>
                    <button type="button" class="relative p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                        @php
                            $unreadCount = \App\Models\Notifikasi::where('id_user', auth()->id())
                                ->whereNull('dibaca_pada')
                                ->count();
                        @endphp
                        @if ($unreadCount > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-[16px] flex items-center justify-center bg-red-500 text-white text-[9px] font-bold rounded-full px-1">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        @endif
                    </button>
                </div>
            </div>
        </header>

        {{-- Content --}}
        <main class="p-6">
            {{ $slot }}
        </main>
    </div>

</div>

<script>
    // ===== Theme toggle =====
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

    // ===== Sidebar toggle =====
    (function() {
        const body = document.body;
        const toggleBtn = document.getElementById('sidebar-toggle');
        const saved = localStorage.getItem('ayo-sidebar-collapsed');

        function updateIconButtons(collapsed) {
            document.querySelectorAll('.sidebar-icon-expanded').forEach(el => el.classList.toggle('hidden', collapsed));
            document.querySelectorAll('.sidebar-icon-collapsed').forEach(el => el.classList.toggle('hidden', !collapsed));
            if (toggleBtn) {
                toggleBtn.title = collapsed ? 'Tampilkan sidebar' : 'Sembunyikan sidebar';
            }
        }

        function setCollapsed(collapsed) {
            body.classList.toggle('sidebar-collapsed', collapsed);
            localStorage.setItem('ayo-sidebar-collapsed', collapsed ? '1' : '0');
            updateIconButtons(collapsed);
        }

        // Terapkan state tersimpan
        if (saved === '1') setCollapsed(true);

        toggleBtn?.addEventListener('click', function() {
            setCollapsed(!body.classList.contains('sidebar-collapsed'));
        });
    })();
</script>

@stack('scripts')

</body>
</html>