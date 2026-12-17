@props([
    'title' => 'Dashboard Operator',
    'activeMenu' => 'antrean',
])

<!DOCTYPE html>
<html lang="id" class="dark scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- LOGIKA JUDUL DINAMIS --}}
    @php
        $appName = pengaturan_umum()?->nama_aplikasi ?? 'AYO';
        // Jika $title mengandung kata 'AYO', ganti dengan nama aplikasi dari DB
        $dynamicTitle = str_replace('AYO', $appName, $title);
    @endphp
    <title>{{ $dynamicTitle }}</title>
    @php
        $faviconPath = pengaturan_umum()?->logo_aplikasi_path;
    @endphp
    @if($faviconPath)
        <link rel="icon" type="image/png" href="{{ Storage::url($faviconPath) }}">
    @else
        <link rel="icon" type="image/png" href="{{ asset('favicon.ico') }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

    <style>
        .ql-toolbar.ql-snow {
            border-color: rgba(255, 255, 255, 0.1) !important;
            background-color: rgba(255, 255, 255, 0.05) !important;
            border-top-left-radius: 0.5rem;
            border-top-right-radius: 0.5rem;
            padding: 8px !important;
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }
        .ql-container.ql-snow {
            border-color: rgba(255, 255, 255, 0.1) !important;
            border-bottom-left-radius: 0.5rem;
            border-bottom-right-radius: 0.5rem;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-size: 14px !important;
            background-color: transparent !important;
            height: 160px !important;
        }
        .ql-editor {
            min-height: 120px !important;
            padding: 12px 16px !important;
        }
        .dark .ql-editor { color: #e2e8f0 !important; }
        .dark .ql-snow .ql-stroke { stroke: #cbd5e1 !important; }
        .dark .ql-snow .ql-fill, .dark .ql-snow .ql-stroke.ql-fill { fill: #cbd5e1 !important; }
        .dark .ql-snow .ql-picker { color: #cbd5e1 !important; }
        .dark .ql-snow .ql-picker-options { background-color: #16171C !important; border-color: rgba(255, 255, 255, 0.1) !important; }
        .dark .ql-snow.ql-toolbar button:hover .ql-stroke, .dark .ql-snow.ql-toolbar button.ql-active .ql-stroke { stroke: #60A5FA !important; }
        .wysiwyg-content ul {
            list-style-type: disc !important;
            padding-left: 1.5rem !important;
            margin-top: 0.5rem !important;
            margin-bottom: 0.5rem !important;
        }
        .wysiwyg-content ol {
            list-style-type: decimal !important;
            padding-left: 1.5rem !important;
            margin-top: 0.5rem !important;
            margin-bottom: 0.5rem !important;
        }
        .wysiwyg-content li {
            margin-bottom: 0.25rem !important;
            display: list-item !important;
        }
        .wysiwyg-content p {
            margin-bottom: 0.5rem !important;
        }
        .wysiwyg-content strong, .wysiwyg-content b {
            font-weight: bold !important;
        }
        .wysiwyg-content em, .wysiwyg-content i {
            font-style: italic !important;
        }
        .wysiwyg-content u {
            text-decoration: underline !important;
        }
        .ql-editor ul { list-style-type: disc !important; padding-left: 1.5rem !important; }
        .ql-editor ol { list-style-type: decimal !important; padding-left: 1.5rem !important; }
        /* Perbaikan warna teks placeholder Quill di Dark Mode */
        .dark .ql-editor.ql-blank::before {
            color: rgba(255, 255, 255, 0.4) !important;
            font-style: normal;
        }

        /* Alpine.js x-cloak — sembunyikan elemen sebelum Alpine selesai inisialisasi */
        [x-cloak] { display: none !important; }
    </style>

    @stack('styles')

    <script>
        (function() {
            const stored = localStorage.getItem('ayo-theme');
            if (stored === 'light') {
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
            }
            if (localStorage.getItem('ayo-sidebar-collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed-early');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 dark:bg-[#0F1014] text-slate-900 dark:text-slate-200 antialiased min-h-screen {{ request()->cookie('sidebar_collapsed') == '1' ? 'sidebar-collapsed' : '' }}">

@auth
    @if (auth()->user()->isSuperAdmin() && ! request()->routeIs('admin.*'))
        <div class="bg-amber-50 dark:bg-amber-500/10 border-b border-amber-200 dark:border-amber-500/30 px-6 py-2 flex items-center justify-between gap-3 sticky top-0 z-50">
            <div class="flex items-center gap-2">
                <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0"></i>
                <p class="text-xs text-amber-800 dark:text-amber-300">
                    <strong>Super Admin Mode</strong> — Anda mengakses halaman operator sebagai pemilik SaaS.
                    Semua aksi tercatat di audit log.
                </p>
            </div>
            <a href="{{ url('/admin') }}"
               class="text-[11px] font-semibold text-amber-700 dark:text-amber-400 hover:text-amber-900 dark:hover:text-amber-200 underline">
                Kembali ke Admin
            </a>
        </div>
    @endif
@endauth

@php
    try {
        $__adminTenantUrl = route('admin.tenant.index');
    } catch (\Throwable $e) {
        $__adminTenantUrl = rtrim(config('app.url'), '/') . '/admin';
    }
@endphp

<div class="flex min-h-screen">

    {{-- ========== SIDEBAR ========== --}}
    <aside id="sidebar"
           class="w-64 border-r border-white/10 dark:border-white/5 flex flex-col fixed h-screen z-30 transition-[width] duration-300 ease-out
                  bg-[#0A0F1E] bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A]
                  dark:bg-none dark:bg-[#16171C]">

        {{-- Logo --}}
        <div class="px-3 py-5 border-b border-white/10 dark:border-white/5">
            @php
                $appName = pengaturan_umum()?->nama_aplikasi ?? 'AYO';
                $logoPath = pengaturan_umum()?->logo_aplikasi_path;
                $firstLetter = strtoupper(substr($appName, 0, 1));
            @endphp
            <a href="{{ route('operator.beranda') }}" class="sidebar-logo-link flex items-center gap-2.5">
                @if($logoPath)
                    <img src="{{ Storage::url($logoPath) }}" alt="{{ $appName }}" class="w-8 h-8 rounded-lg object-contain flex-shrink-0">
                @else
                    <div class="w-8 h-8 rounded-lg bg-primary-600 flex items-center justify-center shadow-lg shadow-primary-600/30 flex-shrink-0">
                        <span class="text-white font-extrabold text-sm">{{ $firstLetter }}</span>
                    </div>
                @endif
                <div class="sidebar-label min-w-0">
                    <div class="font-bold text-sm tracking-tight text-white truncate">{{ $appName }}</div>
                    <div class="text-[9px] uppercase tracking-widest text-white/60 dark:text-slate-500 -mt-0.5">
                        @php
                            $user = auth()->user();
                            $roleText = 'Operator Panel';
                            
                            if ($user->role === \App\Enums\Role::OP_KELURAHAN) {
                                $roleText = 'Kel. ' . ($user->wilayah->nama ?? 'Wilayah');
                            } elseif ($user->role === \App\Enums\Role::OP_KECAMATAN) {
                                $roleText = 'Kec. ' . ($user->wilayah->nama ?? 'Wilayah');
                            } elseif ($user->role === \App\Enums\Role::OP_SKPD) {
                                $roleText = $user->skpd->singkatan ?? 'SKPD';
                            } elseif ($user->role === \App\Enums\Role::BAPPEDA) {
                                $roleText = 'Bappeda';
                            }
                        @endphp
                        {{ $roleText }}
                    </div>
                </div>
            </a>
        </div>

        {{-- Nav (Ditambahkan ID untuk scroll) --}}
        <nav id="sidebar-nav" class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto overflow-x-hidden custom-scrollbar">

            @if (auth()->user()->role === \App\Enums\Role::ADMIN)
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-amber-400/80 dark:text-amber-400/80 font-semibold px-3 mb-2 flex items-center gap-1.5">
                    <i data-lucide="shield" class="w-3 h-3"></i>
                    SaaS Provider
                </div>

                <a href="{{ $__adminTenantUrl }}"
                class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'tenant' ? 'bg-amber-500/20 text-white dark:bg-amber-500/10 dark:text-amber-300' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="building-2" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Manajemen Tenant</span>
                </a>

                <div class="border-t border-white/10 dark:border-white/5 mt-4 pt-3"></div>
            @endif

            @if (in_array(auth()->user()->role, [\App\Enums\Role::EKSEKUTIF, \App\Enums\Role::DPR, \App\Enums\Role::BAPPEDA]))
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mb-2 mt-2">Command Center</div>

                <a href="{{ route('eksekutif.ringkasan') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('eksekutif.ringkasan') || request()->routeIs('eksekutif.insight') || request()->routeIs('eksekutif.semua-isu') || request()->routeIs('eksekutif.detail-isu') || request()->routeIs('eksekutif.insight-sektoral') || request()->routeIs('eksekutif.analisis-tematik*') ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Eksekutif Summary</span>
                </a>

                <a href="{{ route('eksekutif.peta') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('eksekutif.peta') ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="map" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Peta Spasial</span>
                </a>
            @endif
  
            @if (auth()->user()->role === \App\Enums\Role::OP_KELURAHAN)
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mb-2">Utama</div>

                <a href="{{ route('operator.kelurahan.semua') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'semua' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="file-text" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Semua Usulan</span>
                </a>
                
                <a href="{{ route('operator.kelurahan.antrean') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'antrean' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="inbox" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Antrean</span>
                    <span class="sidebar-label ml-auto bg-primary-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">
                        {{ \App\Models\Usulan::where('id_wilayah', auth()->user()->id_wilayah)->whereIn('status', ['USULAN_BARU', 'DIVERIFIKASI', 'DIKEMBALIKAN_KE_KELURAHAN'])->count() }}
                    </span>
                </a>

                <a href="{{ route('operator.kelurahan.konsep') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'konsep' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="book-open" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Konsep {{ label_kelurahan() }}</span>
                    @php
                        $cntPermintaanDariKec = \App\Models\KonsepPermintaanPerbaikan::whereHas('konsepKelurahan', function ($q) {
                            $q->where('id_wilayah', auth()->user()->id_wilayah);
                        })
                        ->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI'])
                        // ✅ TAMBAHKAN INI: Abaikan jika masih di meja Kecamatan (BAPPEDA & MENUNGGU)
                        ->whereNot(function ($query) {
                            $query->where('asal_permintaan', 'BAPPEDA')
                                  ->where('status', 'MENUNGGU');
                        })
                        ->count();
                    @endphp
                    @if ($cntPermintaanDariKec > 0)
                        <span class="sidebar-label ml-auto bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $cntPermintaanDariKec }}</span>
                    @endif
                </a>

                <a href="{{ route('operator.kelurahan.user.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'role' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="users" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Manajemen User</span>
                </a>

                <a href="{{ route('operator.kelurahan.statistik') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'statistik' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Statistik</span>
                </a>

                <a href="{{ route('operator.peta-usulan') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'peta' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="map" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Peta Usulan</span>
                </a>
            @elseif (auth()->user()->role === \App\Enums\Role::OP_KECAMATAN)
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mb-2">Utama</div>

                <a href="{{ route('operator.kecamatan.semua') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'semua' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="file-text" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Semua Usulan</span>
                </a>

                <a href="{{ route('operator.kecamatan.antrean') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'antrean' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="inbox" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Antrean</span>
                    @php
                        $idKel = \App\Models\Wilayah::where('level', 'KELURAHAN')
                            ->where('id_induk', auth()->user()->id_wilayah)
                            ->pluck('id');
                        $cntAntrean = \App\Models\Usulan::whereIn('id_wilayah', $idKel)
                            ->whereIn('status', ['DITERUSKAN_KE_KECAMATAN', 'DIKEMBALIKAN_KE_KECAMATAN'])
                            ->count();
                    @endphp
                    <span class="sidebar-label ml-auto bg-primary-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $cntAntrean }}</span>
                </a>

                <a href="{{ route('operator.kecamatan.konsep') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'konsep' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="book-open" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Konsep {{ label_kelurahan() }}</span>
                    @php
                        $idKelKonsep = \App\Models\Wilayah::where('level', 'KELURAHAN')
                            ->where('id_induk', auth()->user()->id_wilayah)
                            ->pluck('id');

                        $cntKonsepBaru = \App\Models\KonsepKelurahan::whereIn('id_wilayah', $idKelKonsep)
                            ->where('tahun_siklus', tahun_siklus_aktif())
                            ->where('status', \App\Enums\StatusKonsep::DISEPAKATI_FORUM->value)
                            ->whereDoesntHave('permintaanPerbaikan', function ($q) {
                                $q->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI', 'DIPERBAIKI']);
                            })
                            ->count();

                        $cntPermintaanPerluVerif = \App\Models\KonsepPermintaanPerbaikan::whereHas('konsepKelurahan', function ($q) use ($idKelKonsep) {
                            $q->whereIn('id_wilayah', $idKelKonsep);
                        })->where('status', \App\Enums\StatusPermintaanKonsep::DIPERBAIKI->value)->count();

                        $cntTotal = $cntKonsepBaru + $cntPermintaanPerluVerif;
                    @endphp
                    @if ($cntTotal > 0)
                        <span class="sidebar-label ml-auto bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $cntTotal }}</span>
                    @endif
                </a>

                <a href="{{ route('operator.kecamatan.user.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'role' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="users" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Manajemen User</span>
                </a>

                <a href="{{ route('operator.kecamatan.statistik') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'statistik' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Statistik</span>
                </a>

                <a href="{{ route('operator.peta-usulan') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'peta' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="map" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Peta Usulan</span>
                </a>
            @elseif (auth()->user()->role === \App\Enums\Role::OP_SKPD)
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mb-2">Utama</div>

                <a href="{{ route('operator.skpd.semua') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'semua' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="file-text" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Semua Usulan</span>
                </a>

                <a href="{{ route('operator.skpd.antrean') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'antrean' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="inbox" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Antrean</span>
                    @php
                        $cntAntreanSkpd = \App\Models\PenerusanSkpd::where('id_skpd', auth()->user()->id_skpd)
                            ->where('status_tanggapan', \App\Enums\StatusTanggapan::MENUNGGU->value)
                            ->count();
                    @endphp
                    @if ($cntAntreanSkpd > 0)
                        <span class="sidebar-label ml-auto bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $cntAntreanSkpd }}</span>
                    @endif
                </a>

                <a href="{{ route('operator.skpd.statistik') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'statistik' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Statistik</span>
                </a>

                <a href="{{ route('operator.peta-usulan') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'peta' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="map" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Peta Usulan</span>
                </a>
                
                @elseif (in_array(auth()->user()->role, [\App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN]))
                <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mt-6 mb-2">Utama</div>

                {{-- DASHBOARD MONITORING (BAPPEDA/ADMIN) --}}
                <div x-data="{ openDashboard: {{ (request()->routeIs('dashboard*') || request()->routeIs('eksekutif.analisis') || request()->routeIs('eksekutif.analisis.perencanaan') || request()->routeIs('eksekutif.analisis.kampung') || request()->routeIs('eksekutif.cascading-alignment') || request()->routeIs('eksekutif.sasaran-khusus')) ? 'true' : 'false' }} }" class="space-y-0.5">
                    <button @click="openDashboard = !openDashboard" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition {{ (request()->routeIs('dashboard*') || request()->routeIs('eksekutif.analisis') || request()->routeIs('eksekutif.analisis.perencanaan') || request()->routeIs('eksekutif.analisis.kampung') || request()->routeIs('eksekutif.cascading-alignment') || request()->routeIs('eksekutif.sasaran-khusus')) ? 'bg-primary-500/20 text-white' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0"></i>
                                <span class="sidebar-label">Dashboard Monitoring</span>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200 sidebar-label" :class="openDashboard ? 'rotate-180' : ''"></i>
                        </button>

                    <div x-show="openDashboard" x-collapse class="pl-9 pr-3 space-y-0.5 mt-1">
                        <a href="{{ route('dashboard') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ request()->routeIs('dashboard') ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Ringkasan Anggaran
                        </a>
                        <a href="{{ route('dashboard.pergerakan-wilayah') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ request()->routeIs('dashboard.pergerakan-wilayah*') ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Pergerakan Wilayah
                        </a>
                        <a href="{{ route('eksekutif.analisis') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ request()->routeIs('eksekutif.analisis') || request()->routeIs('eksekutif.analisis.perencanaan') || request()->routeIs('eksekutif.analisis.kampung') ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Analisis AI
                        </a>
                        <a href="{{ route('eksekutif.cascading-alignment') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ request()->routeIs('eksekutif.cascading-alignment') ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Cascading Alignment
                        </a>
                        <a href="{{ route('eksekutif.sasaran-khusus') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ request()->routeIs('eksekutif.sasaran-khusus') ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Sasaran Khusus
                        </a>
                    </div>
                </div>

                <a href="{{ route('operator.bappeda.rekap-kota') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ ($activeMenu === 'rekap-kota' && !request()->routeIs('rekap-kota.arsip')) ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Rekap Kota</span>
                    
                    {{-- ✅ TAMBAHKAN BADGE INI --}}
                    @php
                        $__rekapBaru = \App\Models\RekapKota::whereHas('usulan', function($q) {
                            $q->where('tahun_siklus', tahun_siklus_aktif());
                        })->where('status', \App\Enums\StatusRekapKota::BARU->value)->count();
                    @endphp
                    @if ($__rekapBaru > 0)
                        <span class="sidebar-label ml-auto bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $__rekapBaru }}</span>
                    @endif
                </a>

                @if (auth()->user()->role === \App\Enums\Role::ADMIN)
                    <div class="sidebar-label text-[10px] uppercase tracking-widest text-amber-400/80 font-semibold px-3 mt-4 mb-2 flex items-center gap-1.5">
                        <i data-lucide="shield" class="w-3 h-3"></i>
                        Cross-Tenant View
                    </div>
                    <a href="{{ route('operator.kelurahan.semua') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                        <i data-lucide="home" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">View {{ label_kelurahan() }}</span>
                    </a>
                    <a href="{{ route('operator.kecamatan.semua') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                        <i data-lucide="building" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">View {{ label_wilayah() }}</span>
                    </a>
                    <a href="{{ route('operator.skpd.semua') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                        <i data-lucide="briefcase" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">View SKPD</span>
                    </a>
                @endif

                <a href="{{ route('operator.bappeda.evaluasi-relevansi.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'evaluasi-relevansi' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="activity" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Kualitas Perencanaan</span>
                </a>

                <a href="{{ route('operator.bappeda.konsep') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'konsep' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="book-open" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Verifikasi Konsep</span>
                    @php
                        $cntPerluVerifBappeda = \App\Models\KonsepKelurahan::where('tahun_siklus', tahun_siklus_aktif())
                            ->where('status', \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN->value)
                            ->when(auth()->user()->role === \App\Enums\Role::BAPPEDA && !auth()->user()->isKoordinatorBappeda(), function($q) {
                                $q->whereIn('id_wilayah', auth()->user()->kelurahanDiampu->pluck('id'));
                            })
                            ->count();
                    @endphp
                    @if ($cntPerluVerifBappeda > 0)
                        <span class="sidebar-label ml-auto bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $cntPerluVerifBappeda }}</span>
                    @endif
                </a>

                {{-- ============ MENU VERIFIKASI SKPD (ACCORDION) ============ --}}
                @php
                    $__cntBukti = \App\Models\BuktiDukung::where('status_verifikasi', 'MENUNGGU')
                        ->when(auth()->user()->role === \App\Enums\Role::BAPPEDA && !auth()->user()->isKoordinatorBappeda(), function($q) {
                            $q->whereHas('penerusan.usulan', fn($sub) => $sub->whereIn('id_wilayah', auth()->user()->kelurahanDiampu->pluck('id')));
                        })
                        ->count();
                    
                    $__cntPenolakan = \App\Models\Penolakan::where('level', 'SKPD')
                        ->whereHas('usulan', function ($q) {
                            $q->where('status', 'DITOLAK_SKPD');
                            if (auth()->user()->role === \App\Enums\Role::BAPPEDA && !auth()->user()->isKoordinatorBappeda()) {
                                $q->whereIn('id_wilayah', auth()->user()->kelurahanDiampu->pluck('id'));
                            }
                        })
                        ->count();
                    
                    $__cntPerpanjangan = \App\Models\PengajuanPerpanjangan::whereNull('disetujui')
                        ->when(auth()->user()->role === \App\Enums\Role::BAPPEDA && !auth()->user()->isKoordinatorBappeda(), function($q) {
                            $q->whereHas('penerusan.usulan', fn($sub) => $sub->whereIn('id_wilayah', auth()->user()->kelurahanDiampu->pluck('id')));
                        })
                        ->count();
                    
                    $__totalVerifikasi = $__cntBukti + $__cntPenolakan + $__cntPerpanjangan;
                    $__verifikasiActive = in_array($activeMenu, ['verifikasi-bukti', 'verifikasi-penolakan', 'verifikasi-perpanjangan']);
                @endphp

                <div x-data="{ openVerifikasi: {{ $__verifikasiActive ? 'true' : 'false' }} }" class="space-y-0.5">
                    <button type="button" @click="openVerifikasi = !openVerifikasi" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition {{ $__verifikasiActive ? 'text-white dark:text-primary-400 bg-white/5' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="shield-check" class="w-4 h-4 flex-shrink-0"></i>
                            <span class="sidebar-label">Verifikasi SKPD</span>
                        </div>
                        <div class="flex items-center gap-1.5 sidebar-label">
                            @if ($__totalVerifikasi > 0)
                                <span class="bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $__totalVerifikasi }}</span>
                            @endif
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" :class="openVerifikasi ? 'rotate-180' : ''"></i>
                        </div>
                    </button>

                    <div x-show="openVerifikasi" x-collapse class="pl-9 pr-3 space-y-0.5 mt-1">
                        <a href="{{ route('operator.bappeda.verifikasi-bukti') }}" class="sidebar-nav-link flex items-center justify-between gap-2 px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ $activeMenu === 'verifikasi-bukti' ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            <span>Verifikasi Bukti</span>
                            @if ($__cntBukti > 0)
                                <span class="bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $__cntBukti }}</span>
                            @endif
                        </a>
                        <a href="{{ route('operator.bappeda.verifikasi-penolakan') }}" class="sidebar-nav-link flex items-center justify-between gap-2 px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ $activeMenu === 'verifikasi-penolakan' ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            <span>Verifikasi Penolakan</span>
                            @if ($__cntPenolakan > 0)
                                <span class="bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $__cntPenolakan }}</span>
                            @endif
                        </a>
                        <a href="{{ route('operator.bappeda.verifikasi-perpanjangan') }}" class="sidebar-nav-link flex items-center justify-between gap-2 px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ $activeMenu === 'verifikasi-perpanjangan' ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            <span>Verifikasi Perpanjangan</span>
                            @if ($__cntPerpanjangan > 0)
                                <span class="bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $__cntPerpanjangan }}</span>
                            @endif
                        </a>
                    </div>
                </div>
                
                <a href="{{ route('rekap-kota.arsip') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('rekap-kota.arsip') ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                    <i data-lucide="archive" class="w-4 h-4 flex-shrink-0"></i>
                    <span class="sidebar-label">Arsip Musrenbang</span>
                </a>

                @if (auth()->user()->role === \App\Enums\Role::ADMIN || auth()->user()->isKoordinatorBappeda())
                    <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mt-6 mb-2">Pengaturan</div>

                    {{-- MENU ACCORDION PENGATURAN --}}
                    <div x-data="{ openSetting: {{ $activeMenu === 'setting' || $activeMenu === 'pagu' || $activeMenu === 'setting-email' || $activeMenu === 'umum' ||  $activeMenu === 'kredensial' || $activeMenu === 'sektoral' ? 'true' : 'false' }} }" class="space-y-0.5">
                        <button @click="openSetting = !openSetting" 
                                class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="settings" class="w-4 h-4 flex-shrink-0"></i>
                                <span class="sidebar-label">Pengaturan</span>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200 sidebar-label" :class="openSetting ? 'rotate-180' : ''"></i>
                        </button>

                        <div x-show="openSetting" x-collapse class="pl-9 pr-3 space-y-0.5 mt-1">
                            <a href="{{ route('operator.bappeda.setting') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ $activeMenu === 'setting' ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                                Siklus Musrenbang
                            </a>
                            <a href="{{ route('setting.pagu.index') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ $activeMenu === 'pagu' ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                                Pagu Kelurahan
                            </a>
                            <a href="{{ route('operator.bappeda.setting.email') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ $activeMenu === 'setting-email' ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                                Email Sistem
                            </a>
                            <a href="{{ route('setting.umum.index') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ $activeMenu === 'umum' ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                                Pengaturan Umum
                            </a>
                            <a href="{{ route('pengaturan-ai.index') }}" class="sidebar-nav-link block px-3 py-1.5 rounded-md text-[13px] font-medium transition {{ $activeMenu === 'kredensial' ? 'text-primary-400 bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                                Kredensial AI & API
                            </a>
                        </div>
                    </div>

                    <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mt-6 mb-2 mt-2">Master Data</div>

                    <a href="{{ route('operator.bappeda.wilayah.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'wilayah' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <i data-lucide="map" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">Wilayah</span>
                    </a>

                    <a href="{{ route('operator.bappeda.skpd.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'skpd' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <i data-lucide="briefcase" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">SKPD/Unit Kerja</span>
                    </a>

                    <a href="{{ route('operator.bappeda.kategori.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'kategori' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <i data-lucide="tags" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">Kategori</span>
                    </a>

                    <a href="{{ route('operator.bappeda.kamus.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'kamus' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <i data-lucide="book-open" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">Kamus Usulan</span>
                    </a>

                    <a href="{{ route('operator.bappeda.kamus-tahun.index') }}"
                       class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ ($activeMenu ?? '') === 'kamus-tahun' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <i data-lucide="calendar-cog" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">Tahun Kamus</span>
                        @php
                            $__kamusTahunDraft = \App\Models\KamusTahun::where('status', 'DRAFT')->count();
                        @endphp
                        @if ($__kamusTahunDraft > 0)
                            <span class="sidebar-label ml-auto bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $__kamusTahunDraft }}</span>
                        @endif
                    </a>

                    <a href="{{ route('operator.bappeda.visi-misi.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'visi-misi' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <i data-lucide="target" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">Visi & Misi</span>
                    </a>

                    <a href="{{ route('operator.bappeda.sektoral.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'sektoral' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <i data-lucide="database-check" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">Dataset Sektoral</span>
                    </a>

                    <a href="{{ route('operator.bappeda.user.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $activeMenu === 'role' ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <i data-lucide="users" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="sidebar-label">Manajemen User</span>
                    </a>
                @endif
            @endif

            <div class="border-t border-white/10 dark:border-white/5 mt-4 pt-3"></div>

            <a href="#" onclick="alert('Fitur Preferensi akan segera hadir.'); return false;" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                <i data-lucide="settings" class="w-4 h-4 flex-shrink-0"></i>
                <span class="sidebar-label">Preferensi</span>
            </a>

            <a href="#" onclick="alert('Fitur Bantuan akan segera hadir.'); return false;" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                <i data-lucide="help-circle" class="w-4 h-4 flex-shrink-0"></i>
                <span class="sidebar-label">Bantuan</span>
            </a>
        </nav>

        {{-- SIDEBAR FOOTER — Dinamis per Tenant --}}
        @php
            $__tenant = app()->bound('tenant') ? app('tenant') : null;
            $__namaPemda = $__tenant->nama_pemda ?? 'Daerah';
            $__labelPemda = \Illuminate\Support\Str::startsWith($__namaPemda, ['Pemerintah', 'Pemkot', 'Pemkab'])
                ? $__namaPemda
                : 'Pemerintah ' . $__namaPemda;
        @endphp
        <div class="border-t border-white/10 dark:border-white/5 p-3">
            <div class="sidebar-label px-4 py-2 text-center text-[10px] text-white/50 dark:text-slate-500 leading-relaxed">
                <span class="font-bold text-[12px]">{{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}</span><br>
                <span class="text-white/70 dark:text-slate-400">{{ $__labelPemda }}</span>
            </div>
        </div>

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
    {{-- TAMBAHKAN CLASS min-w-0 AGAR BISA MENYUSUT SAAT SIDEBAR DIBUKA --}}
    <div id="main-area" class="flex-1 min-w-0 ml-64 transition-[margin] duration-300 ease-out">

        {{-- Header --}}
        @php
            $isSuperAdminMode = auth()->check() && auth()->user()->isSuperAdmin() && ! request()->routeIs('admin.*');
        @endphp
        <header class="py-1 bg-white/80 dark:bg-[#0F1014]/80 backdrop-blur border-b border-slate-200 dark:border-white/5 sticky z-20 {{ $isSuperAdminMode ? 'top-[34px]' : 'top-0' }}">
        <div class="flex items-center justify-between px-6 py-3 no-print">
                <div class="flex-1 min-w-0">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $title }}</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                        {{ now()->translatedFormat('l, d F Y') }}
                    </p>
                </div>
                <div class="flex items-center gap-2 ml-4">
                    <button type="button" id="theme-toggle" title="Toggle theme"
                            class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">
                        <i data-lucide="sun" class="w-4 h-4 dark:hidden"></i>
                        <i data-lucide="moon" class="w-4 h-4 hidden dark:block"></i>
                    </button>
                    @php
                        $initialUnreadCount = \App\Models\Notifikasi::where('id_user', auth()->id())->whereNull('dibaca_pada')->count();
                    @endphp
                    <div x-data="notifikasiBell({{ $initialUnreadCount }})" class="relative" @click.outside="open = false">
                        <button type="button"
                                x-on:click="toggle()"
                                class="relative p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">
                            <i data-lucide="bell" class="w-4 h-4"></i>
                            <span x-show="unreadCount > 0"
                                  x-text="unreadCount > 99 ? '99+' : unreadCount"
                                  class="absolute -top-0.5 -right-0.5 min-w-[16px] h-[16px] flex items-center justify-center bg-red-500 text-white text-[9px] font-bold rounded-full px-1"></span>
                        </button>

                        <div x-show="open"
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 -translate-y-1"
                             class="absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl shadow-2xl shadow-black/20 overflow-hidden z-50"
                             style="display: none;">

                            <div class="px-4 py-3 border-b border-slate-200 dark:border-white/10 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Notifikasi</h3>
                                    <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                        <span x-text="unreadCount"></span> belum dibaca
                                    </p>
                                </div>
                                <button type="button"
                                        x-on:click="markAllRead()"
                                        x-show="unreadCount > 0"
                                        class="text-[10px] font-medium text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300 transition">
                                    Tandai semua dibaca
                                </button>
                            </div>

                            <div class="max-h-80 overflow-y-auto">
                                <template x-if="loading">
                                    <div class="p-8 text-center">
                                        <div class="w-6 h-6 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
                                    </div>
                                </template>

                                <template x-if="!loading && items.length === 0">
                                    <div class="p-8 text-center">
                                        <i data-lucide="bell-off" class="w-8 h-8 text-slate-300 dark:text-white/20 mx-auto mb-2"></i>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada notifikasi</p>
                                    </div>
                                </template>

                                <template x-for="n in items" :key="n.id">
                                    <div class="block border-b border-slate-100 dark:border-white/5 last:border-0">
                                        <button type="button"
                                                x-on:click="markRead(n.id)"
                                                :class="n.dibaca ? 'bg-white dark:bg-transparent' : 'bg-primary-50/50 dark:bg-primary-500/5'"
                                                class="w-full text-left px-4 py-3 hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                                            <div class="flex items-start gap-2">
                                                <div :class="n.dibaca ? 'bg-slate-100 dark:bg-white/5' : 'bg-primary-100 dark:bg-primary-500/20'"
                                                     class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                                                    <i data-lucide="bell" class="w-3.5 h-3.5"
                                                       :class="n.dibaca ? 'text-slate-400 dark:text-slate-500' : 'text-primary-600 dark:text-primary-400'"></i>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-xs text-slate-900 dark:text-slate-100 leading-relaxed line-clamp-3"
                                                       :class="n.dibaca ? 'font-normal' : 'font-medium'"
                                                       x-text="n.pesan"></p>
                                                    <p class="text-[10px] text-slate-500 dark:text-slate-500 mt-1" x-text="n.terkirim_pada"></p>
                                                </div>
                                                <template x-if="n.link_aktif">
                                                    <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-primary-600 dark:text-primary-400 whitespace-nowrap flex-shrink-0 mt-0.5">
                                                        Lanjut proses
                                                        <span class="transition-transform group-hover:translate-x-0.5">→</span>
                                                    </span>
                                                </template>
                                                <div x-show="!n.dibaca" class="w-1.5 h-1.5 rounded-full bg-primary-500 flex-shrink-0 mt-2"></div>
                                            </div>
                                        </button>
                                    </div>
                                </template>
                            </div>

                            <div class="px-4 py-2 border-t border-slate-200 dark:border-white/10 text-center">
                                <button type="button"
                                        x-on:click="open = false"
                                        class="text-[10px] text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white transition">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- ============ PROFILE DROPDOWN ============ --}}
                    <div x-data="{ open: false }"
                         x-on:keydown.escape.window="open = false"
                         @click.outside="open = false"
                         class="relative">

                        <button type="button"
                                x-on:click="open = !open"
                                :aria-expanded="open"
                                aria-haspopup="true"
                                title="Menu akun"
                                class="flex items-center gap-1.5 p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 transition">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary-500 to-indigo-600 flex items-center justify-center text-white text-xs font-bold shadow-sm">
                                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            </div>
                            <i data-lucide="chevron-down"
                               class="w-3 h-3 text-slate-500 dark:text-slate-400 transition-transform duration-200"
                               :class="open ? 'rotate-180' : ''"></i>
                        </button>

                        <div x-show="open"
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 -translate-y-1"
                             class="absolute right-0 mt-2 w-72 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl shadow-2xl shadow-black/20 overflow-hidden z-50">

                            <div class="px-4 py-3 border-b border-slate-200 dark:border-white/10 bg-gradient-to-br from-slate-50 to-white dark:from-white/[0.03] dark:to-transparent">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary-500 to-indigo-600 flex items-center justify-center text-white text-sm font-bold shadow-sm flex-shrink-0">
                                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ auth()->user()->email }}</div>
                                        <div class="text-[10px] text-primary-600 dark:text-primary-400 font-semibold mt-0.5 uppercase tracking-wide">
                                            {{ auth()->user()->role?->label() }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="py-1">
                                <a href="{{ route('profil.index') }}"
                                   class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <i data-lucide="user" class="w-4 h-4 text-slate-400 dark:text-slate-500"></i>
                                    <span class="flex-1">Profil Saya</span>
                                </a>
                                <a href="{{ route('profil.index') }}#password"
                                   class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <i data-lucide="key-round" class="w-4 h-4 text-slate-400 dark:text-slate-500"></i>
                                    <span class="flex-1">Ubah Password</span>
                                </a>
                                <a href="#" onclick="alert('Fitur Preferensi akan segera hadir.'); return false;"
                                   class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <i data-lucide="settings-2" class="w-4 h-4 text-slate-400 dark:text-slate-500"></i>
                                    <span class="flex-1">Preferensi Akun</span>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-white/10 text-slate-500 dark:text-slate-400 font-semibold">Segera</span>
                                </a>
                                <a href="#" onclick="alert('Fitur Pengaturan Notifikasi akan segera hadir.'); return false;"
                                   class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <i data-lucide="bell" class="w-4 h-4 text-slate-400 dark:text-slate-500"></i>
                                    <span class="flex-1">Pengaturan Notifikasi</span>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-white/10 text-slate-500 dark:text-slate-400 font-semibold">Segera</span>
                                </a>
                            </div>

                            <div class="border-t border-slate-200 dark:border-white/10"></div>

                            <div class="py-1">
                                <a href="#" onclick="alert('Panduan akan segera hadir.'); return false;"
                                   class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <i data-lucide="book-open" class="w-4 h-4 text-slate-400 dark:text-slate-500"></i>
                                    <span class="flex-1">Panduan Penggunaan</span>
                                </a>
                                <a href="#" onclick="alert('FAQ akan segera hadir.'); return false;"
                                   class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <i data-lucide="help-circle" class="w-4 h-4 text-slate-400 dark:text-slate-500"></i>
                                    <span class="flex-1">FAQ</span>
                                </a>
                                <a href="#" onclick="alert('Hubungi Support akan segera hadir.'); return false;"
                                   class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <i data-lucide="message-circle" class="w-4 h-4 text-slate-400 dark:text-slate-500"></i>
                                    <span class="flex-1">Hubungi Support</span>
                                </a>
                            </div>

                            <div class="border-t border-slate-200 dark:border-white/10">
                                <form method="POST" action="{{ route('operator.keluar') }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full flex items-center gap-2.5 px-4 py-3 text-sm font-medium text-red-600 dark:text-red-400 hover:text-red-800 dark:hover:text-red-300 transition-colors duration-150">
                                        <i data-lucide="log-out" class="w-4 h-4"></i>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- TAMBAHKAN overflow-x-hidden AGAR TABEL LEBAR TIDAK MERUSAK LAYAR --}}
        <main class="p-6 overflow-x-hidden">
            {{ $slot }}
        </main>
    </div>
</div>

<script>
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
            const isCollapsed = !body.classList.contains('sidebar-collapsed');
            setCollapsed(isCollapsed);
            
            // FIX: Paksa browser menghitung ulang lebar Chart/Table setelah transisi selesai (300ms)
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 350);
        });
    })();

    document.addEventListener('alpine:init', () => {
        Alpine.data('notifikasiBell', (initialCount = 0) => ({
            open: false,
            loading: false,
            items: [],
            unreadCount: initialCount,
            loaded: false,

            init() {
                this.fetchSilent();
                this.$watch('items', () => {
                    setTimeout(() => window.lucide && lucide.createIcons(), 100);
                });
                this.$watch('open', (value) => {
                    if (value) {
                        setTimeout(() => window.lucide && lucide.createIcons(), 100);
                    }
                });
            },

            async fetchSilent() {
                try {
                    const res = await fetch('{{ route('notifikasi.list') }}', {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.unreadCount = data.unread_count;
                    this.items = data.notifikasi;
                    this.loaded = true;
                    setTimeout(() => window.lucide && lucide.createIcons(), 100);
                } catch (e) {}
            },

            toggle() {
                this.open = !this.open;
                if (this.open) {
                    if (!this.loaded) {
                        this.fetch();
                    } else {
                        setTimeout(() => window.lucide && lucide.createIcons(), 100);
                    }
                }
            },

            async fetch() {
                this.loading = true;
                try {
                    const res = await fetch('{{ route('notifikasi.list') }}', {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    this.items = data.notifikasi;
                    this.unreadCount = data.unread_count;
                    this.loaded = true;
                    setTimeout(() => window.lucide && lucide.createIcons(), 50);
                } catch (e) {
                    console.error('Gagal fetch notifikasi:', e);
                } finally {
                    this.loading = false;
                }
            },

            async markRead(id) {
                try {
                    const res = await fetch(`{{ url('/notifikasi') }}/${id}/read`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    this.unreadCount = data.unread_count;
                    const item = this.items.find(i => i.id === id);
                    if (item) {
                        item.dibaca = true;
                        item.link_aktif = false;
                    }
                    if (data.url) {
                        window.location.href = data.url;
                    }
                } catch (e) {
                    console.error('[Notifikasi] Gagal mark read:', e);
                }
            },

            async markAllRead() {
                try {
                    const res = await fetch('{{ route('notifikasi.mark-all-read') }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    this.unreadCount = 0;
                    this.items.forEach(i => i.dibaca = true);
                } catch (e) {
                    console.error('Gagal mark all read:', e);
                }
            },
        }));
    });

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
            if (el.tomselect) return;

            let dropdownParent = 'body';
            const dialog = el.closest('dialog');
            if (dialog && dialog.id) {
                dropdownParent = dialog.id;
            }

            new TomSelect(el, {
                placeholder: el.dataset.placeholder || 'Cari...',
                allowEmptyOption: el.dataset.allowEmpty === 'false',
                dropdownParent: dropdownParent,
                maxOptions: null,
                searchField: ['text', 'optgroup'],
                sortField: [{ field: 'optgroup', direction: 'asc' }, { field: '$order' }],
                onChange: function(value) {
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                },
                render: {
                    option: function(data, escape) {
                        return '<div class="py-0.5">' + escape(data.text) + '</div>';
                    },
                    no_results: function(data, escape) {
                        return '<div class="no-results">Tidak ada hasil untuk "' + escape(data.input) + '"</div>';
                    },
                },
            });
        });
    });

    // ✅ SCRIPT UNTUK MENGINGAT POSISI SCROLL SIDEBAR
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarNav = document.getElementById('sidebar-nav');
        
        if (sidebarNav) {
            // 1. Kembalikan posisi scroll saat halaman dimuat
            const savedScrollPos = localStorage.getItem('ayo-sidebar-scroll');
            if (savedScrollPos) {
                sidebarNav.scrollTop = parseInt(savedScrollPos, 10);
            }

            // 2. Simpan posisi scroll setiap kali user menggulir sidebar
            sidebarNav.addEventListener('scroll', function() {
                localStorage.setItem('ayo-sidebar-scroll', sidebarNav.scrollTop);
            });
        }
    });

    // ✅ Helper Global: Format Rupiah untuk Form HTML Biasa
    // Cara pakai: <input type="text" data-rupiah="ID_HIDDEN" inputmode="numeric">
    //            <input type="hidden" name="..." id="ID_HIDDEN">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[data-rupiah]').forEach(function (input) {
            const targetId = input.dataset.rupiah;
            const hidden = document.getElementById(targetId);
            if (!hidden) return;

            // 1. Inisialisasi: format nilai awal dari hidden
            const initVal = parseInt(hidden.value);
            if (!isNaN(initVal) && initVal > 0) {
                input.value = initVal.toLocaleString('id-ID');
            }

            // 2. Setiap kali input, format ulang dan sinkron ke hidden
            input.addEventListener('input', function (e) {
                const digits = e.target.value.replace(/\D/g, '');
                e.target.value = digits ? parseInt(digits).toLocaleString('id-ID') : '';
                hidden.value = digits || '0';
                // Trigger event agar Alpine x-model di hidden ikut sinkron
                hidden.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    });
</script>

@stack('scripts')

</body>
</html>