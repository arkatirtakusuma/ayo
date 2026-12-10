@props(['dark' => false])

{{-- 
  Komponen Navbar Publik
  - Jika halaman menggunakan Dark Hero, pastikan memanggil <x-publik-navbar :dark="true" />
  - Jika halaman menggunakan Light Hero, panggil <x-publik-navbar />
--}}

@php
    $appName = pengaturan_umum()?->nama_aplikasi ?? 'AYO';
    $tagline = pengaturan_umum()?->tagline_aplikasi ?? 'Aspirasi Yang Otentik';
    $logoPath = pengaturan_umum()?->logo_aplikasi_path;
    $firstLetter = strtoupper(substr($appName, 0, 1));
@endphp

<header x-data="{ mobileMenuOpen: false }" class="w-full absolute inset-x-0 top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
        
        {{-- Kiri: Logo & Tenant --}}
        <a href="{{ route('beranda') }}" class="flex items-center gap-3">
            {{-- Menghapus bg-white dan p-1 agar logo transparan menyatu dengan background --}}
            <div class="w-10 h-10 rounded-xl flex items-center justify-center overflow-hidden">
                @if($logoPath)
                    <img src="{{ Storage::url($logoPath) }}" alt="{{ $appName }}" class="w-full h-full object-contain">
                @else
                    <span class="{{ $dark ? 'text-white' : 'text-primary-600' }} font-extrabold text-lg">{{ $firstLetter }}</span>
                @endif
            </div>
            <div class="hidden sm:block">
                <div class="font-extrabold text-lg tracking-tight leading-none {{ $dark ? 'text-white' : 'text-slate-900' }}">{{ $appName }}</div>
                <div class="text-[9px] uppercase tracking-widest font-semibold mt-1 {{ $dark ? 'text-white/70' : 'text-slate-500' }}">
                    {{ $tagline }}
                </div>
            </div>
        </a>

        {{-- Menu Navigasi (Desktop) --}}
        <nav class="hidden lg:flex items-center gap-1">
            @php
                $linkClass = $dark ? 'text-white/80 hover:text-white' : 'text-slate-600 hover:text-primary-600';
                $activeClass = $dark ? 'text-white border-b-2 border-white pb-1' : 'text-primary-600';
            @endphp

            <a href="{{ route('beranda') }}" class="px-3 py-2 text-sm font-semibold transition {{ request()->is('/') ? $activeClass : $linkClass }}">Beranda</a>

            {{-- MENU KONSEP WILAYAH (KHUSUS WARGA) --}}
            @auth
                @if(auth()->user()->role === \App\Enums\Role::WARGA)
                    <a href="{{ route('warga.konsep') }}" class="px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('warga.konsep') ? $activeClass : $linkClass }}">Konsep Wilayah</a>
                @endif
            @endauth

            <a href="{{ route('kamus.publik.index') }}" class="px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('kamus.publik.*') ? $activeClass : $linkClass }}">Kamus</a>
            <a href="{{ route('cek-status.form') }}" class="px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('cek-status.*') ? $activeClass : $linkClass }}">Cek Status</a>
            <a href="{{ route('publik.peta-usulan') }}" class="px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('publik.peta-usulan*') ? $activeClass : $linkClass }}">Peta Usulan</a>
            <a href="{{ url('/jadwal-musrenbang') }}" class="px-3 py-2 text-sm font-semibold transition {{ request()->is('jadwal-musrenbang') ? $activeClass : $linkClass }}">Jadwal</a>
        </nav>

        {{-- Kanan: Aksi --}}
        <div class="flex items-center gap-3">
            
            {{-- Toggle Theme --}}
            <button type="button" id="theme-toggle" class="p-2 rounded-xl transition {{ $dark ? 'hover:bg-white/10 text-white/80' : 'hover:bg-slate-100 text-slate-600' }}">
                <i data-lucide="sun" class="w-5 h-5 dark:hidden"></i>
                <i data-lucide="moon" class="w-5 h-5 hidden dark:block"></i>
            </button>

            @auth
                {{-- Lonceng Notifikasi --}}
                @php
                    $initialUnreadCount = \App\Models\Notifikasi::where('id_user', auth()->id())->whereNull('dibaca_pada')->count();
                @endphp
                <div x-data="notifikasiBell({{ $initialUnreadCount }})" class="relative mr-1" @click.outside="open = false">
                    <button type="button" x-on:click="toggle()" class="relative p-2 rounded-xl transition {{ $dark ? 'hover:bg-white/10 text-white/80' : 'hover:bg-slate-100 text-slate-600' }}">
                        <i data-lucide="bell" class="w-5 h-5"></i>
                        <span x-show="unreadCount > 0" x-text="unreadCount > 99 ? '99+' : unreadCount" class="absolute top-0 right-0 min-w-[16px] h-[16px] flex items-center justify-center bg-red-500 text-white text-[9px] font-bold rounded-full px-1 border border-[#0A0F1E]"></span>
                    </button>

                    {{-- Dropdown Notifikasi --}}
                    <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl shadow-xl overflow-hidden z-50">
                        <div class="px-4 py-3 border-b border-slate-200 dark:border-white/10 flex items-center justify-between bg-slate-50 dark:bg-white/5">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Notifikasi</h3>
                            <button type="button" x-on:click="markAllRead()" x-show="unreadCount > 0" class="text-[10px] font-medium text-primary-600 hover:text-primary-700 transition">Tandai semua dibaca</button>
                        </div>
                        <div class="max-h-80 overflow-y-auto">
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
                                <div class="border-b border-slate-100 dark:border-white/5 last:border-0">
                                    <button type="button" x-on:click="markRead(n.id)" class="w-full text-left px-4 py-3 hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                                        <div class="flex items-start gap-2">
                                            <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5" :class="n.dibaca ? 'bg-slate-100 dark:bg-white/5' : 'bg-primary-100 dark:bg-primary-500/20'">
                                                <i data-lucide="bell" class="w-3.5 h-3.5" :class="n.dibaca ? 'text-slate-400' : 'text-primary-600'"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs leading-relaxed line-clamp-3" :class="n.dibaca ? 'text-slate-700' : 'text-slate-900 font-medium'" x-text="n.pesan"></p>
                                                <p class="text-[10px] text-slate-500 mt-1" x-text="n.terkirim_pada"></p>
                                            </div>
                                        </div>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Tombol Buat Usulan --}}
                <a href="{{ route('warga.usulan.input') }}" class="hidden sm:inline-flex items-center gap-1.5 bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i> Buat Usulan
                </a>

                {{-- Profil Dropdown --}}
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center gap-1.5 p-1 rounded-lg transition {{ $dark ? 'hover:bg-white/10' : 'hover:bg-slate-100' }}">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary-500 to-indigo-600 flex items-center justify-center text-white text-xs font-bold shadow-sm">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                        <i data-lucide="chevron-down" class="w-3 h-3 {{ $dark ? 'text-white/70' : 'text-slate-500' }}"></i>
                    </button>
                    <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-2 w-56 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl shadow-xl z-50 py-1">
                        <div class="px-4 py-3 border-b border-slate-100 dark:border-white/5">
                            <div class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] text-slate-500">
                                @if(auth()->user()->role === \App\Enums\Role::WARGA)
                                    Warga {{ label_kelurahan() }} {{ auth()->user()->wilayah->nama ?? '-' }}
                                @else
                                    {{ auth()->user()->role?->label() ?? 'Pengguna' }}
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('warga.beranda') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard
                        </a>
                        <a href="{{ route('profil.index') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5">
                            <i data-lucide="user" class="w-4 h-4"></i> Profil Saya
                        </a>
                        <div class="border-t border-slate-100 dark:border-white/5 mt-1 pt-1">
                            <form method="POST" action="{{ route('keluar') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm font-semibold text-red-600 hover:text-red-800 dark:hover:text-red-300 transition-colors">
                                    <i data-lucide="log-out" class="w-4 h-4"></i> Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                {{-- Tombol Masuk & Daftar (Guest) --}}
                <a href="{{ route('warga.masuk') }}" class="text-sm font-bold mr-2 transition {{ $dark ? 'text-white/80 hover:text-white' : 'text-slate-600 hover:text-primary-600' }}">
                    Masuk
                </a>
                <a href="{{ route('warga.daftar') }}" class="text-sm font-bold px-5 py-2.5 rounded-lg shadow-sm transition {{ $dark ? 'bg-white text-primary-700 hover:bg-slate-100' : 'bg-slate-900 text-white hover:bg-slate-800' }}">
                    Daftar
                </a>
            @endauth

            {{-- Hamburger Mobile --}}
            <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" class="lg:hidden p-2 rounded-xl transition {{ $dark ? 'hover:bg-white/10 text-white/80' : 'hover:bg-slate-100 text-slate-600' }}">
                <i data-lucide="menu" class="w-5 h-5" x-show="!mobileMenuOpen"></i>
                <i data-lucide="x" class="w-5 h-5" x-show="mobileMenuOpen" style="display: none;"></i>
            </button>
        </div>
    </div>

    {{-- Menu Mobile --}}
    <div x-show="mobileMenuOpen" x-cloak class="lg:hidden bg-white dark:bg-[#16171C] border-b border-slate-200 dark:border-white/10 shadow-xl absolute w-full">
        <div class="max-w-7xl mx-auto px-4 py-2 flex flex-col">
            <a href="{{ route('beranda') }}" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Beranda</a>
            
            {{-- MENU KONSEP WILAYAH MOBILE (KHUSUS WARGA) --}}
            @auth
                @if(auth()->user()->role === \App\Enums\Role::WARGA)
                    <a href="{{ route('warga.konsep') }}" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Konsep Wilayah</a>
                @endif
            @endauth

            <a href="{{ route('kamus.publik.index') }}" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Kamus</a>
            @guest
                <a href="{{ route('cek-status.form') }}" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Cek Status</a>
            @endguest
            <a href="{{ route('publik.peta-usulan') }}" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Peta Usulan</a>
            <a href="{{ url('/jadwal-musrenbang') }}" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600">Jadwal</a>
            
            @auth
                <div class="border-t border-slate-200 dark:border-white/10 mt-2 pt-2">
                    <a href="{{ route('warga.usulan.input') }}" class="px-3 py-2 text-sm font-bold text-primary-600 flex items-center gap-2">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i> Buat Usulan Baru
                    </a>
                    <a href="{{ route('warga.beranda') }}" class="px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-400">Dashboard Saya</a>
                </div>
            @endauth
        </div>
    </div>
</header>

{{-- 
  SCRIPT UNTUK NAVBAR
  (Diletakkan di dalam komponen agar mandiri, tidak perlu mengubah layout)
--}}
<script>
    // 1. Script Theme Toggle
    document.addEventListener('DOMContentLoaded', function() {
        const themeToggleBtn = document.getElementById('theme-toggle');
        if (themeToggleBtn) {
            // Hapus event listener lama jika ada (mencegah dobel klik)
            const newBtn = themeToggleBtn.cloneNode(true);
            themeToggleBtn.parentNode.replaceChild(newBtn, themeToggleBtn);
            
            newBtn.addEventListener('click', function() {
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
        }
    });

    // 2. Script Notifikasi Bell (Alpine.js)
    document.addEventListener('alpine:init', () => {
        Alpine.data('notifikasiBell', (initialCount = 0) => ({
            open: false, loading: false, items: [], unreadCount: initialCount, loaded: false,
            init() {
                this.fetchSilent();
                this.$watch('items', () => setTimeout(() => window.lucide && lucide.createIcons(), 100));
                this.$watch('open', (value) => { if (value) setTimeout(() => window.lucide && lucide.createIcons(), 100); });
            },
            async fetchSilent() {
                try {
                    const res = await fetch('{{ route("notifikasi.list") }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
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
                if (this.open && !this.loaded) this.fetch();
                else if (this.open) setTimeout(() => window.lucide && lucide.createIcons(), 100);
            },
            async fetch() {
                this.loading = true;
                try {
                    const res = await fetch('{{ route("notifikasi.list") }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                    const data = await res.json();
                    this.items = data.notifikasi; this.unreadCount = data.unread_count; this.loaded = true;
                    setTimeout(() => window.lucide && lucide.createIcons(), 50);
                } catch (e) { console.error(e); } finally { this.loading = false; }
            },
            async markRead(id) {
                try {
                    const res = await fetch(`{{ url('/notifikasi') }}/${id}/read`, {
                        method: 'POST', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin',
                    });
                    const data = await res.json();
                    this.unreadCount = data.unread_count;
                    const item = this.items.find(i => i.id === id);
                    if (item) { item.dibaca = true; item.link_aktif = false; }
                    if (data.url) window.location.href = data.url;
                } catch (e) { console.error(e); }
            },
            async markAllRead() {
                try {
                    const res = await fetch('{{ route("notifikasi.mark-all-read") }}', { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                    await res.json();
                    this.unreadCount = 0; this.items.forEach(i => i.dibaca = true);
                } catch (e) { console.error(e); }
            }
        }));
    });
</script>