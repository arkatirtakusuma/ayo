@props([
    'title' => 'AYO — Aspirasi Yang Otentik',
    'transparentNav' => false,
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

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-slate-900 antialiased">

    {{-- NAVBAR --}}
    <nav class="{{ $transparentNav ? 'absolute inset-x-0 top-0 z-50' : 'sticky top-0 z-50 bg-white/80 backdrop-blur border-b border-slate-200/60' }}">
        <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl {{ $transparentNav ? 'bg-white shadow-lg shadow-white/10' : 'bg-primary-600 shadow-sm shadow-primary-600/30' }} flex items-center justify-center">
                    <span class="{{ $transparentNav ? 'text-primary-600' : 'text-white' }} font-extrabold text-lg">A</span>
                </div>
                <div>
                    <div class="font-extrabold text-lg tracking-tight {{ $transparentNav ? 'text-white' : 'text-slate-900' }}">AYO</div>
                    <div class="text-[10px] uppercase tracking-widest {{ $transparentNav ? 'text-white/60' : 'text-slate-500' }} -mt-0.5">Aspirasi Yang Otentik</div>
                </div>
            </a>

            @if ($transparentNav)
                <div class="hidden md:flex items-center gap-8 text-sm font-medium text-white/80">
                    <a href="#cara-kerja" class="hover:text-white transition">Cara Kerja</a>
                    <a href="#fitur" class="hover:text-white transition">Fitur</a>
                    <a href="#statistik" class="hover:text-white transition">Statistik</a>
                </div>
            @endif

            <div class="flex items-center gap-2">
                <a href="{{ route('cek-status.form') }}" class="hidden sm:inline-flex items-center gap-1.5 text-sm font-medium {{ $transparentNav ? 'text-white/80 hover:text-white hover:bg-white/10' : 'text-slate-700 hover:text-primary-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    Cek Status
                </a>
                @auth
                    <a href="{{ auth()->user()->isWarga() ? route('warga.beranda') : route('operator.beranda') }}" class="{{ $transparentNav ? 'bg-white text-primary-600 hover:bg-slate-100 shadow-lg shadow-black/30' : 'bg-primary-600 hover:bg-primary-700 text-white shadow-sm shadow-primary-600/20' }} inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                        Beranda
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                @else
                    <a href="{{ route('warga.masuk') }}" class="{{ $transparentNav ? 'bg-white text-primary-600 hover:bg-slate-100 shadow-lg shadow-black/30' : 'bg-primary-600 hover:bg-primary-700 text-white shadow-sm shadow-primary-600/20' }} inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                        Masuk
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <main>
        {{ $slot }}
    </main>

    {{-- FOOTER --}}
    <footer class="bg-slate-50 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-6 py-12">
            <div class="grid md:grid-cols-4 gap-8">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-xl bg-primary-600 flex items-center justify-center">
                            <span class="text-white font-extrabold text-lg">A</span>
                        </div>
                        <div>
                            <div class="font-extrabold text-lg">AYO</div>
                            <div class="text-[10px] uppercase tracking-widest text-slate-500">Aspirasi Yang Otentik</div>
                        </div>
                    </div>
                    <p class="text-sm text-slate-500 max-w-md">
                        Sistem Musrenbang kewilayahan Pemerintah Kota Yogyakarta. Suarakan usulanmu untuk kota yang lebih baik.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-slate-900 mb-3 text-sm">Layanan</h4>
                    <ul class="space-y-2 text-sm text-slate-600">
                        <li><a href="{{ route('warga.masuk') }}" class="hover:text-primary-600 transition">Buat Usulan</a></li>
                        <li><a href="{{ route('cek-status.form') }}" class="hover:text-primary-600 transition">Cek Status</a></li>
                        <li><a href="{{ route('operator.masuk') }}" class="hover:text-primary-600 transition">Login Operator</a></li>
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
                © 2026 Pemerintah Kota Yogyakarta. AYO — Aspirasi Yang Otentik.
            </div>
        </div>
    </footer>

    {{-- Back to Top --}}
    <button type="button" id="back-to-top" aria-label="Kembali ke atas"
            class="fixed bottom-6 right-6 z-40 w-11 h-11 rounded-full bg-slate-900 text-white shadow-lg shadow-slate-900/30 hover:bg-slate-800 hover:-translate-y-0.5 transition-all duration-200 opacity-0 translate-y-4 pointer-events-none flex items-center justify-center">
        <i data-lucide="arrow-up" class="w-5 h-5"></i>
    </button>

    <script>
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
    </script>

    {{-- Tambahkan baris ini --}}
    @stack('scripts')

</body>
</html>