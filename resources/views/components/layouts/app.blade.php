@props([
    'title' => 'Portal Warga — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}',
    'activeMenu' => '',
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
        (function() {
            const stored = localStorage.getItem('ayo-theme');
            if (stored === 'light') {
                document.documentElement.classList.remove('dark');
            } else if (stored === 'dark') {
                document.documentElement.classList.add('dark');
            } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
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

    {{-- ========== SIDEBAR (KIRI) ========== --}}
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

        {{-- Menu Navigasi --}}
        <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto overflow-x-hidden">
            
            <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mb-2">Menu Utama</div>

            <a href="{{ route('warga.beranda') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('warga.beranda') ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0"></i>
                <span class="sidebar-label">Beranda</span>
            </a>

            <a href="{{ route('warga.usulan.input') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('warga.usulan.input') ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                <i data-lucide="plus-circle" class="w-4 h-4 flex-shrink-0"></i>
                <span class="sidebar-label">Buat Usulan</span>
            </a>

            <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mt-6 mb-2">Pengaturan</div>
            
            <a href="{{ route('profil.index') }}" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('profil.index') ? 'bg-primary-500/20 text-white dark:bg-primary-500/10 dark:text-primary-400' : 'text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                <i data-lucide="user" class="w-4 h-4 flex-shrink-0"></i>
                <span class="sidebar-label">Profil Saya</span>
            </a>

            <div class="sidebar-label text-[10px] uppercase tracking-widest text-white/50 dark:text-slate-500 font-semibold px-3 mt-6 mb-2">Bantuan</div>
            
            <a href="#" onclick="alert('Panduan akan segera hadir.'); return false;" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                <i data-lucide="book-open" class="w-4 h-4 flex-shrink-0"></i>
                <span class="sidebar-label">Panduan</span>
            </a>
            
            <a href="#" onclick="alert('FAQ akan segera hadir.'); return false;" class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition text-white/70 hover:bg-white/10 hover:text-white dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white">
                <i data-lucide="help-circle" class="w-4 h-4 flex-shrink-0"></i>
                <span class="sidebar-label">FAQ</span>
            </a>
        </nav>

        {{-- Footer Sidebar --}}
        <div class="border-t border-white/10 dark:border-white/5 p-3">
            <div class="sidebar-label px-4 py-2 text-center text-[10px] text-white/50 dark:text-slate-500 leading-relaxed">
                &copy; {{ date('Y') }} {{ app()->bound('tenant') ? app('tenant')->nama_pemda : 'Pemerintah Daerah' }}<br>
                <span class="font-bold text-white/70">AYO</span>
            </div>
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

    {{-- ========== MAIN AREA (KANAN) ========== --}}
    <div id="main-area" class="flex-1 ml-64 transition-[margin] duration-300 ease-out">

        {{-- Top Header --}}
        <header class="bg-white/80 dark:bg-[#0F1014]/80 backdrop-blur border-b border-slate-200 dark:border-white/5 sticky top-0 z-20">
            <div class="flex items-center justify-between px-6 py-3">
                
                {{-- Kiri: Kosong (atau bisa diisi breadcrumb) --}}
                <div class="flex-1"></div>

                {{-- Kanan: Aksi & Profil --}}
                <div class="flex items-center gap-2">
                    {{-- Theme Toggle --}}
                    <button type="button" id="theme-toggle" title="Toggle theme" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">
                        <i data-lucide="sun" class="w-5 h-5 dark:hidden"></i>
                        <i data-lucide="moon" class="w-5 h-5 hidden dark:block"></i>
                    </button>

                    <div class="w-px h-6 bg-slate-200 dark:bg-white/10 mx-1"></div>

                    {{-- Lonceng Notifikasi --}}
                    @php
                        $initialUnreadCount = \App\Models\Notifikasi::where('id_user', auth()->id())->whereNull('dibaca_pada')->count();
                    @endphp
                    <div x-data="notifikasiBell({{ $initialUnreadCount }})" class="relative" @click.outside="open = false">
                        <button type="button" x-on:click="toggle()"
                                class="relative p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-white/5 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">
                            <i data-lucide="bell" class="w-5 h-5"></i>
                            <span x-show="unreadCount > 0" x-text="unreadCount > 99 ? '99+' : unreadCount"
                                  class="absolute top-1 right-1 min-w-[16px] h-[16px] flex items-center justify-center bg-red-500 text-white text-[9px] font-bold rounded-full border-2 border-white dark:border-[#0F1014]"></span>
                        </button>

                        {{-- Dropdown Notifikasi --}}
                        <div x-show="open" x-cloak x-transition.opacity
                             class="absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-xl overflow-hidden z-50">
                            
                            <div class="px-4 py-3 border-b border-slate-100 dark:border-white/5 flex items-center justify-between bg-slate-50 dark:bg-white/5">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Notifikasi</h3>
                                <button type="button" x-on:click="markAllRead()" x-show="unreadCount > 0" class="text-[10px] font-bold text-primary-600 hover:text-primary-700">
                                    Tandai semua dibaca
                                </button>
                            </div>

                            <div class="max-h-80 overflow-y-auto custom-scrollbar">
                                <template x-if="loading">
                                    <div class="p-8 text-center"><div class="w-6 h-6 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div></div>
                                </template>

                                <template x-if="!loading && items.length === 0">
                                    <div class="p-8 text-center">
                                        <i data-lucide="bell-off" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                                        <p class="text-xs text-slate-500">Belum ada notifikasi</p>
                                    </div>
                                </template>

                                <template x-for="n in items" :key="n.id">
                                    <div class="border-b border-slate-50 dark:border-white/5 last:border-0">
                                        <button type="button" x-on:click="markRead(n.id)"
                                                :class="n.dibaca ? 'bg-transparent' : 'bg-primary-50/50 dark:bg-primary-500/5'"
                                                class="w-full text-left px-4 py-3 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                            <div class="flex items-start gap-3">
                                                <div :class="n.dibaca ? 'bg-slate-100 dark:bg-white/5' : 'bg-primary-100 dark:bg-primary-500/20'"
                                                     class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0">
                                                    <i data-lucide="bell" class="w-4 h-4" :class="n.dibaca ? 'text-slate-400' : 'text-primary-600'"></i>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-xs text-slate-800 dark:text-slate-200 leading-relaxed line-clamp-3" :class="n.dibaca ? 'font-normal' : 'font-bold'" x-text="n.pesan"></p>
                                                    <p class="text-[10px] text-slate-400 mt-1" x-text="n.terkirim_pada"></p>
                                                </div>
                                                <div x-show="!n.dibaca" class="w-2 h-2 rounded-full bg-primary-500 flex-shrink-0 mt-1.5"></div>
                                            </div>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Profile Dropdown / Login Button --}}
                    @auth
                        <div x-data="{ open: false }" x-on:keydown.escape.window="open = false" @click.outside="open = false" class="relative">
                            <button type="button" x-on:click="open = !open" class="flex items-center gap-2 p-1 pl-2 pr-1 rounded-xl hover:bg-slate-100 dark:hover:bg-white/5 transition border border-transparent hover:border-slate-200 dark:hover:border-white/10">
                                <div class="text-right hidden sm:block">
                                    <div class="text-xs font-bold text-slate-900 dark:text-white leading-tight">{{ auth()->user()->name }}</div>
                                    <div class="text-[10px] text-slate-500 font-medium">{{ auth()->user()->role?->label() }}</div>
                                </div>
                                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-primary-500 to-indigo-600 flex items-center justify-center text-white text-xs font-bold shadow-sm ml-1">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                                </div>
                                <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                            </button>

                            {{-- Dropdown Menu (Isi menu tetap sama) --}}
                            <div x-show="open" x-cloak x-transition.opacity
                                 class="absolute right-0 mt-2 w-56 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-xl overflow-hidden z-50">
                                <div class="p-4 border-b border-slate-100 dark:border-white/5 sm:hidden">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white">{{ auth()->user()->name }}</div>
                                    <div class="text-xs text-slate-500">{{ auth()->user()->email }}</div>
                                </div>

                                <div class="py-2">
                                    <a href="{{ route('profil.index') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                        <i data-lucide="user" class="w-4 h-4 text-slate-400"></i> Profil Saya
                                    </a>
                                    <a href="{{ route('profil.index') }}#password" class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                        <i data-lucide="key-round" class="w-4 h-4 text-slate-400"></i> Ubah Password
                                    </a>
                                </div>

                                <div class="border-t border-slate-100 dark:border-white/5 py-2">
                                    <form method="POST" action="{{ route('keluar') }}">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm font-bold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 transition">
                                            <i data-lucide="log-out" class="w-4 h-4"></i> Keluar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- Tombol Masuk jika user belum login --}}
                        <a href="{{ route('warga.masuk') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 dark:bg-primary-600 hover:bg-slate-800 dark:hover:bg-primary-700 text-white px-5 py-2.5 text-sm font-bold transition shadow-sm">
                            Masuk
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        {{-- Konten Utama --}}
        <main class="flex-1 p-6">
            {{ $slot }}
        </main>
    </div>

</div>

<script>
    // ============================================================
    // 1. THEME TOGGLE
    // ============================================================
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

    // ============================================================
    // 2. SIDEBAR TOGGLE
    // ============================================================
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

    // ============================================================
    // 3. NOTIFIKASI BELL (ALPINE.JS)
    // ============================================================
    document.addEventListener('alpine:init', () => {
        Alpine.data('notifikasiBell', (initialCount = 0) => ({
            open: false,
            loading: false,
            items: [],
            unreadCount: initialCount,
            loaded: false,

            init() {
                this.fetchSilent();

                // Auto-render icons setiap kali items berubah
                this.$watch('items', () => {
                    setTimeout(() => window.lucide && lucide.createIcons(), 100);
                });

                // Auto-render icons saat dropdown dibuka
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
                } catch (e) {
                    // silent fail
                }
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
</script>

@stack('scripts')

</body>
</html>