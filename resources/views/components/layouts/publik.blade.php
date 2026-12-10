{{--
@props([
    'title' => 'AYO — Aspirasi Yang Otentik',
])
--}}

@php
    // Menghapus kata "Pemerintah " dari nama pemda untuk tampilan
    $namaPemda = app()->bound('tenant') ? str_replace('Pemerintah ', '', app('tenant')->nama_pemda) : 'Aspirasi Yang Otentik';
    
    // AMBIL DATA DARI PENGATURAN UMUM
    $appName = pengaturan_umum()?->nama_aplikasi ?? 'AYO';
    $tagline = pengaturan_umum()?->tagline_aplikasi ?? 'Aspirasi Yang Otentik';
    $logoPath = pengaturan_umum()?->logo_aplikasi_path;
    $firstLetter = strtoupper(substr($appName, 0, 1));
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $appName }}</title>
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

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body x-data="{ mobileMenuOpen: false }" class="bg-slate-50 text-slate-900 antialiased min-h-screen flex flex-col font-sans">

    {{-- ========== NAVBAR TRANSPARAN ========== --}}
    <header class="absolute inset-x-0 top-0 z-50 bg-transparent">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            
            {{-- Kiri: Logo & Tenant --}}
            <a href="{{ route('beranda') }}" class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center overflow-hidden">
                    @if($logoPath)
                        <img src="{{ Storage::url($logoPath) }}" alt="{{ $appName }}" class="w-full h-full object-contain p-1">
                    @else
                        <span class="text-primary-600 font-extrabold text-lg">{{ $firstLetter }}</span>
                    @endif
                </div>
                <div class="hidden sm:block">
                    <div class="font-extrabold text-lg tracking-tight text-white leading-none">{{ $appName }} {{ app()->bound('tenant') ? app('tenant')->label_induk : '' }}</div>
                    <div class="text-[9px] uppercase tracking-widest text-white/60 font-semibold mt-1">
                        {{ $tagline }}
                    </div>
                </div>
            </a>

            {{-- Menu Navigasi (Desktop) --}}
            <nav class="hidden lg:flex items-center gap-1">
                @php
                    $linkClass = 'px-3 py-2 text-sm font-medium text-white/80 hover:text-white transition';
                    $activeClass = 'px-3 py-2 text-sm font-bold text-white border-b-2 border-white pb-1';
                @endphp

                @if(request()->routeIs('beranda'))
                    <a href="#cara-kerja" class="{{ $linkClass }}">Cara Kerja</a>
                    <a href="#fitur" class="{{ $linkClass }}">Fitur</a>
                    <a href="#statistik" class="{{ $linkClass }}">Statistik</a>
                @else
                    <a href="{{ route('beranda') }}" class="{{ $linkClass }}">Beranda</a>
                @endif

                {{-- MENU KONSEP WILAYAH (KHUSUS WARGA) --}}
                @auth
                    @if(auth()->user()->role === \App\Enums\Role::WARGA)
                        <a href="{{ route('warga.konsep') }}" class="px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('warga.konsep') ? $activeClass : $linkClass }}">Konsep Wilayah</a>
                    @endif
                @endauth

                <a href="{{ route('kamus.publik.index') }}" class="{{ request()->routeIs('kamus.publik.*') ? $activeClass : $linkClass }}">Kamus</a>
                
                @guest
                    <a href="{{ route('cek-status.form') }}" class="{{ request()->routeIs('cek-status.*') ? $activeClass : $linkClass }}">Cek Status</a>
                @endguest

                <a href="{{ route('publik.peta-usulan') }}" class="{{ request()->routeIs('publik.peta-usulan*') ? $activeClass : $linkClass }}">Peta Usulan</a>
                <a href="{{ url('/jadwal-musrenbang') }}" class="{{ request()->is('jadwal-musrenbang') ? $activeClass : $linkClass }}">Jadwal</a>
            </nav>

            {{-- Kanan: Aksi --}}
            <div class="flex items-center gap-3">
                @auth
                    {{-- Lonceng Notifikasi --}}
                    @php
                        $initialUnreadCount = \App\Models\Notifikasi::where('id_user', auth()->id())->whereNull('dibaca_pada')->count();
                    @endphp
                    <div x-data="notifikasiBell({{ $initialUnreadCount }})" class="relative mr-1" @click.outside="open = false">
                        <button type="button" x-on:click="toggle()" class="relative p-2 rounded-xl hover:bg-white/10 text-white/80 transition">
                            <i data-lucide="bell" class="w-5 h-5"></i>
                            <span x-show="unreadCount > 0" x-text="unreadCount > 99 ? '99+' : unreadCount" class="absolute top-0 right-0 min-w-[16px] h-[16px] flex items-center justify-center bg-red-500 text-white text-[9px] font-bold rounded-full px-1 border border-[#0A0F1E]"></span>
                        </button>

                        <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden z-50">
                            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                                <h3 class="text-sm font-bold text-slate-900">Notifikasi</h3>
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
                                    <div class="border-b border-slate-100 last:border-0">
                                        <button type="button" x-on:click="markRead(n.id)" class="w-full text-left px-4 py-3 hover:bg-slate-50 transition">
                                            <div class="flex items-start gap-2">
                                                <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5" :class="n.dibaca ? 'bg-slate-100' : 'bg-primary-100'">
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

                    {{-- Profil Dropdown --}}
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="flex items-center gap-1.5 p-1 rounded-lg hover:bg-white/10 transition">
                            <div class="w-8 h-8 rounded-full bg-primary-600 flex items-center justify-center text-white text-xs font-bold shadow-sm border border-white/20">
                                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            </div>
                            <i data-lucide="chevron-down" class="w-3 h-3 text-white/70"></i>
                        </button>
                        <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-xl shadow-xl z-50 py-1">
                            <div class="px-4 py-3 border-b border-slate-100">
                                <div class="text-sm font-bold text-slate-900 truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[10px] text-slate-500">
                                    @if(auth()->user()->role === \App\Enums\Role::WARGA)
                                        Warga {{ label_kelurahan() }} {{ auth()->user()->wilayah->nama ?? '-' }}
                                    @else
                                        {{ auth()->user()->role?->label() ?? 'Pengguna' }}
                                    @endif
                                </div>
                            </div>
                            <a href="{{ auth()->user()->isWarga() ? route('warga.beranda') : route('operator.beranda') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard
                            </a>
                            <a href="{{ route('profil.index') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <i data-lucide="user" class="w-4 h-4"></i> Profil Saya
                            </a>
                            <div class="border-t border-slate-100 mt-1 pt-1">
                                <form method="POST" action="{{ route('keluar') }}">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm font-semibold text-red-600 hover:text-red-800 transition-colors">
                                        <i data-lucide="log-out" class="w-4 h-4"></i> Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('warga.masuk') }}" class="text-sm font-bold text-white/80 hover:text-white transition mr-2">
                        Masuk
                    </a>
                    <a href="{{ route('warga.daftar') }}" class="text-sm font-bold text-primary-700 bg-white hover:bg-slate-100 px-5 py-2.5 rounded-lg shadow-lg transition">
                        Daftar
                    </a>
                @endauth

                {{-- Hamburger Mobile --}}
                <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" class="lg:hidden p-2 rounded-xl hover:bg-white/10 text-white/80">
                    <i data-lucide="menu" class="w-5 h-5" x-show="!mobileMenuOpen"></i>
                    <i data-lucide="x" class="w-5 h-5" x-show="mobileMenuOpen" style="display: none;"></i>
                </button>
            </div>
        </div>
    </header>

    {{-- Menu Mobile --}}
    <div x-show="mobileMenuOpen" x-cloak class="lg:hidden absolute top-20 inset-x-0 z-40 bg-[#0A0F1E] border-b border-white/10 shadow-2xl">
        <div class="max-w-7xl mx-auto px-4 py-4 flex flex-col gap-1">
            @if(request()->routeIs('beranda'))
                <a href="#cara-kerja" class="px-3 py-2 text-sm font-semibold text-white/80 hover:text-white">Cara Kerja</a>
                <a href="#fitur" class="px-3 py-2 text-sm font-semibold text-white/80 hover:text-white">Fitur</a>
                <a href="#statistik" class="px-3 py-2 text-sm font-semibold text-white/80 hover:text-white">Statistik</a>
            @else
                <a href="{{ route('beranda') }}" class="px-3 py-2 text-sm font-semibold text-white/80 hover:text-white">Beranda</a>
            @endif

            <a href="{{ route('kamus.publik.index') }}" class="px-3 py-2 text-sm font-semibold text-white/80 hover:text-white">Kamus</a>
            @guest
                <a href="{{ route('cek-status.form') }}" class="px-3 py-2 text-sm font-semibold text-white/80 hover:text-white">Cek Status</a>
            @endguest
            <a href="{{ route('publik.peta-usulan') }}" class="px-3 py-2 text-sm font-semibold text-white/80 hover:text-white">Peta Usulan</a>
            <a href="{{ url('/jadwal-musrenbang') }}" class="px-3 py-2 text-sm font-semibold text-white/80 hover:text-white">Jadwal</a>
            
            @auth
                <div class="border-t border-white/10 mt-2 pt-3">
                    <a href="{{ auth()->user()->isWarga() ? route('warga.beranda') : route('operator.beranda') }}" class="px-3 py-2 text-sm font-semibold text-white/80 hover:text-white">Dashboard Saya</a>
                </div>
            @endauth
        </div>
    </div>

    {{-- Konten Utama --}}
    <main class="flex-1 w-full">
        {{ $slot }}
    </main>

    {{-- ========== FOOTER ========== --}}
    <footer class="bg-slate-50 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-6 py-12">
            <div class="grid md:grid-cols-4 gap-8">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-12 h-12 rounded-xl flex items-center justify-center overflow-hidden">
                            @if($logoPath)
                                <img src="{{ Storage::url($logoPath) }}" alt="{{ $appName }}" class="w-full h-full object-contain p-1">
                            @else
                                <span class="text-primary-600 font-extrabold text-lg">{{ $firstLetter }}</span>
                            @endif
                        </div>
                        <div>
                            <div class="font-extrabold text-lg text-slate-900">{{ $appName }} {{ app()->bound('tenant') ? app('tenant')->label_induk : '' }}</div>
                            <div class="text-[10px] uppercase tracking-widest text-slate-500">{{ $tagline }}</div>
                        </div>
                    </div>
                    <p class="text-sm text-slate-500 max-w-md">
                        Sistem Musrenbang kewilayahan {{ $namaPemda }}. Suarakan usulanmu untuk {{ $namaPemda }} yang lebih baik.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-slate-900 mb-3 text-sm">Layanan</h4>
                    <ul class="space-y-2 text-sm text-slate-600">
                        <li><a href="{{ route('warga.masuk') }}" class="hover:text-primary-600 transition">Buat Usulan</a></li>
                        <li><a href="{{ route('kamus.publik.index') }}" class="hover:text-primary-600 transition">Kamus Usulan</a></li>
                        @guest
                        <li><a href="{{ route('cek-status.form') }}" class="hover:text-primary-600 transition">Cek Status</a></li>
                        @endguest
                        <li><a href="{{ route('publik.peta-usulan') }}" class="hover:text-primary-600 transition">Peta Usulan</a></li>
                        <li><a href="{{ route('jadwal.musrenbang') }}" class="hover:text-primary-600 transition">Jadwal</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-slate-900 mb-3 text-sm">Bantuan</h4>
                    <ul class="space-y-2 text-sm text-slate-600">
                        <li><a href="#" class="hover:text-primary-600 transition">Panduan</a></li>
                        <li><a href="#" class="hover:text-primary-600 transition">FAQ</a></li>
                        <li><a href="#" class="hover:text-primary-600 transition">Hubungi Kami</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-slate-200 mt-12 pt-6 text-center text-xs text-slate-500">
                © {{ date('Y') }} {{ $namaPemda }}. {{ $appName }} — {{ $tagline }}.
            </div>
        </div>
    </footer>

    {{-- ========== BACK TO TOP ========== --}}
    <button type="button" id="back-to-top" aria-label="Kembali ke atas"
            class="fixed bottom-6 right-6 z-40 w-11 h-11 rounded-full bg-slate-900 text-white shadow-lg shadow-slate-900/30 hover:bg-slate-800 hover:-translate-y-0.5 transition-all duration-200 opacity-0 translate-y-4 pointer-events-none flex items-center justify-center">
        <i data-lucide="arrow-up" class="w-5 h-5"></i>
    </button>

    {{-- ========== SCRIPT GLOBAL ========== --}}
    <script>
        // 1. Back to Top Logic
        (function() {
            var btn = document.getElementById('back-to-top');
            if (!btn) return;
            function toggle() {
                if (window.scrollY > 600) {
                    btn.classList.remove('opacity-0', 'translate-y-4', 'pointer-events-none');
                    btn.classList.add('opacity-100', 'translate-y-0');
                } else {
                    btn.classList.add('opacity-0', 'translate-y-4', 'pointer-events-none');
                    btn.classList.remove('opacity-100', 'translate-y-0');
                }
            }
            window.addEventListener('scroll', toggle, { passive: true });
            toggle();
            btn.addEventListener('click', function() {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        })();

        // 2. Notifikasi Bell (Alpine.js)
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

    @stack('scripts')
</body>
</html>