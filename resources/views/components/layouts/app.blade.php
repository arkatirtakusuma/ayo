@props([
    'title' => 'AYO — Aspirasi Yang Otentik',
    'activeMenu' => 'beranda',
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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

    <script>
        // Set theme awal SEBELUM render, agar tidak flash (Default Light untuk Warga)
        (function() {
            const stored = localStorage.getItem('ayo-theme-warga');
            if (stored === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }

            // Set sidebar state untuk desktop
            if (localStorage.getItem('ayo-sidebar-collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed-early');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 dark:bg-[#0F1014] text-slate-900 dark:text-slate-200 antialiased min-h-screen {{ request()->cookie('sidebar_collapsed') == '1' ? 'sidebar-collapsed' : '' }}">

@auth
    {{-- ========================================================= --}}
    {{-- TAMPILAN JIKA WARGA SUDAH LOGIN (PAKAI SIDEBAR SEPERTI OPERATOR) --}}
    {{-- ========================================================= --}}
    <div class="flex min-h-screen">

        {{-- SIDEBAR --}}
        <aside id="sidebar"
               class="w-64 border-r border-white/10 dark:border-white/5 flex flex-col fixed h-screen z-30 transition-[width] duration-300 ease-out
                      bg-[#0A0F1E] bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A]
                      dark:bg-none dark:bg-[#16171C]">

            {{-- Logo --}}
            <div class="px-3 py-5 border-b border-white/10 dark:border-white/5">
                <a href="{{ route('warga.beranda') }}" class="sidebar-logo-link flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-primary-600 flex items-center justify-center shadow-lg shadow-primary-600/30 flex-shrink-0">
                        <span class="text-white font-extrabold text-sm">A</span>
                    </div>
                    <div class="sidebar-label min-w-0">
                        <div class="font-bold text-sm tracking-tight text-white">AYO Warga</div>
                        <div class="text-[9px] uppercase tracking-widest text-white/60 dark:text-slate-500 -mt-0.5">Aspirasi Yang Otentik</div>
                    </div>
                </a>
            </div>

            {{-- Nav --}}
            <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto overflow-x-hidden">
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mb-2">Menu Utama</div>

                <a href="{{ route('warga.beranda') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'beranda' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Beranda</span>
                </a>

                <a href="{{ route('warga.usulan.input') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'usulan' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="plus-circle" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Buat Usulan</span>
                </a>
                
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mt-6 mb-2">Pengaturan</div>

                <a href="{{ route('profil.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'profil' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="user" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Profil Saya</span>
                </a>

                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mt-6 mb-2">Bantuan</div>

                <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="book" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Panduan</span>
                </a>
                <a href="#" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <i data-lucide="help-circle" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">FAQ</span>
                </a>
            </nav>

            {{-- User menu --}}
            <div class="border-t border-white/10 dark:border-white/5 p-3">
                <div class="flex items-center gap-2.5 px-2 py-1.5">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary-500 to-indigo-600 flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'W', 0, 1)) }}
                    </div>
                    <div class="sidebar-label flex-1 min-w-0">
                        <a href="{{ route('profil.index') }}" class="text-xs font-semibold text-white hover:text-primary-400 transition truncate block">{{ auth()->user()?->name ?? 'Warga' }}</a>
                        <div class="text-[10px] text-white/60 dark:text-slate-500 truncate">{{ label_kelurahan() }} {{ auth()->user()?->wilayah?->nama ?? '-' }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('keluar') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="sidebar-nav-link w-full flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                        <i data-lucide="log-out" class="w-3.5 h-3.5 flex-shrink-0"></i>
                        <span class="sidebar-label">Keluar</span>
                    </button>
                </form>
            </div>

            {{-- Toggle button — floating di kanan sidebar --}}
            <button type="button" id="sidebar-toggle" title="Sembunyikan sidebar" class="absolute top-1/2 -translate-y-1/2 -right-3 z-40 w-6 h-6 rounded-full bg-white dark:bg-[#16171C] border-2 border-slate-200 dark:border-white/10 shadow-md flex items-center justify-center hover:scale-110 transition">
                <i data-lucide="chevron-left" class="w-3 h-3 text-slate-600 dark:text-slate-400 sidebar-icon-expanded"></i>
                <i data-lucide="chevron-right" class="w-3 h-3 text-slate-600 dark:text-slate-400 sidebar-icon-collapsed hidden"></i>
            </button>
        </aside>

        {{-- MAIN AREA (JIKA LOGIN) --}}
        <div id="main-area" class="flex-1 ml-64 transition-[margin] duration-300 ease-out">
            <header class="bg-white/80 dark:bg-[#0F1014]/80 backdrop-blur border-b border-slate-200 dark:border-white/5 sticky top-0 z-20">
                <div class="flex items-center justify-between px-6 py-3">
                    <div class="flex-1 max-w-lg">
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ $title }}</h2>
                    </div>
                    <div class="flex items-center gap-2 ml-4">
                        <button type="button" id="theme-toggle" title="Toggle theme" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">
                            <i data-lucide="sun" class="w-4 h-4 dark:hidden"></i>
                            <i data-lucide="moon" class="w-4 h-4 hidden dark:block"></i>
                        </button>
                        <a href="{{ route('warga.usulan.input') }}" class="hidden sm:inline-flex items-center gap-1.5 text-sm font-semibold bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg transition shadow-sm shadow-primary-600/20">
                            <i data-lucide="plus" class="w-4 h-4"></i> Buat Usulan
                        </a>
                    </div>
                </div>
            </header>
            <main class="p-6">
                {{ $slot }}
            </main>
        </div>
    </div>

@else
    {{-- ========================================================= --}}
    {{-- TAMPILAN JIKA BELUM LOGIN (PUBLIK / LACAK USULAN) --}}
    {{-- ========================================================= --}}
    <nav class="bg-white/90 dark:bg-[#16171C]/90 backdrop-blur dark:border-white/5 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-primary-600 flex items-center justify-center shadow-sm">
                    <span class="text-white font-extrabold text-lg">A</span>
                </div>
                <div>
                    <div class="font-extrabold text-lg text-slate-900 dark:text-white tracking-tight">AYO</div>
                    <div class="text-[9px] uppercase tracking-widest text-slate-500 -mt-0.5">Aspirasi Yang Otentik</div>
                </div>
            </a>

            <div class="flex items-center gap-2">
                <button type="button" id="theme-toggle" title="Ganti Tema" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400 transition">
                    <i data-lucide="sun" class="w-4 h-4 dark:hidden"></i>
                    <i data-lucide="moon" class="w-4 h-4 hidden dark:block"></i>
                </button>
                <a href="{{ route('cek-status.form') }}" class="hidden sm:inline-flex items-center gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-300 hover:text-primary-600 dark:hover:text-primary-400 px-3 py-2 transition">
                    <i data-lucide="search" class="w-4 h-4"></i> Cek Status
                </a>
                <a href="{{ route('warga.masuk') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold bg-primary-600 hover:bg-primary-700 text-white px-5 py-2.5 rounded-lg transition shadow-sm shadow-primary-600/20">
                    Masuk
                </a>
            </div>
        </div>
    </nav>

    <main class="min-h-screen">
        {{ $slot }}
    </main>
@endauth

<script>
    // ===== Theme toggle =====
    document.getElementById('theme-toggle')?.addEventListener('click', function() {
        const html = document.documentElement;
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('ayo-theme-warga', 'light');
        } else {
            html.classList.add('dark');
            localStorage.setItem('ayo-theme-warga', 'dark');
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

        if (saved === '1') setCollapsed(true);

        toggleBtn?.addEventListener('click', function() {
            setCollapsed(!body.classList.contains('sidebar-collapsed'));
        });
    })();
</script>

@stack('scripts')

</body>
</html>