@props([
    'title' => 'AYO — Aspirasi Yang Otentik',
    'alternateLink' => null,
    'alternateLinkLabel' => null,
])

<!DOCTYPE html>
<html lang="id" class="dark">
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
<body class="min-h-screen bg-[#0A0F1E] text-white antialiased">

    {{-- Background decorations --}}
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A]"></div>
        <div class="absolute -top-40 -right-32 w-[700px] h-[700px] bg-blue-500/40 rounded-full blur-[120px]"></div>
        <div class="absolute -bottom-52 -left-32 w-[600px] h-[600px] bg-indigo-600/30 rounded-full blur-[100px]"></div>
        <div class="absolute top-1/3 left-1/2 -translate-x-1/2 w-[800px] h-[400px] bg-blue-400/15 rounded-full blur-[120px]"></div>
        <div class="absolute inset-0 opacity-[0.03]"
             style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px);
                    background-size: 60px 60px;"></div>
    </div>

    <div class="relative min-h-screen flex flex-col">

        <main class="flex-1 flex items-center justify-center px-6 py-12">
            <div class="w-full max-w-md">

                {{-- Glass Card --}}
                <div class="bg-white/[0.05] backdrop-blur-xl border border-white/10 rounded-2xl p-8 shadow-2xl shadow-black/50">

                    {{-- Logo di dalam card, posisi center --}}
                    <div class="flex flex-col items-center mb-8">
                        <div class="w-14 h-14 rounded-2xl bg-white flex items-center justify-center shadow-lg shadow-white/10 mb-3">
                            <span class="text-primary-600 font-extrabold text-2xl">A</span>
                        </div>
                        <div class="font-extrabold text-2xl tracking-tight text-white">AYO</div>
                        <div class="text-[10px] uppercase tracking-widest text-white/50 mt-1">Aspirasi Yang Otentik</div>
                    </div>

                    {{-- Slot konten --}}
                    {{ $slot }}

                </div>

                {{-- Link alternate (opsional) — misal "Masuk sebagai operator" --}}
                @if ($alternateLink && $alternateLinkLabel)
                    <div class="mt-6 text-center">
                        <a href="{{ $alternateLink }}"
                           class="inline-flex items-center gap-1.5 text-sm text-white/60 hover:text-white transition">
                            {{ $alternateLinkLabel }}
                        </a>
                    </div>
                @endif

                {{-- Link kembali ke beranda — SELALU ada, di bawah link alternate --}}
                <div class="mt-4 text-center">
                    <a href="{{ route('beranda') }}"
                       class="inline-flex items-center gap-1.5 text-xs text-white/40 hover:text-white/70 transition">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        Kembali ke Beranda
                    </a>
                </div>

            </div>
        </main>

        <footer class="relative py-6 text-center text-xs text-white/30">
            © 2026 Pemerintah Kota Yogyakarta · AYO
        </footer>

    </div>
</body>
</html>