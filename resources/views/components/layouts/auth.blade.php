@props([
    'title' => 'AYO — Aspirasi Yang Otentik',
    'subtitle' => null,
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
<body class="min-h-screen bg-slate-50 antialiased">

    {{-- Background dekorasi --}}
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-32 w-[600px] h-[600px] bg-blue-200/30 rounded-full blur-[120px]"></div>
        <div class="absolute -bottom-40 -left-32 w-[500px] h-[500px] bg-indigo-200/30 rounded-full blur-[120px]"></div>
        <div class="absolute inset-0 opacity-[0.02]"
             style="background-image: radial-gradient(circle, #64748b 1px, transparent 1px); background-size: 24px 24px;"></div>
    </div>

    <div class="min-h-screen flex flex-col">

        {{-- Header minimal: logo + link balik --}}
        <header class="w-full">
            <div class="max-w-6xl mx-auto px-6 py-6 flex items-center justify-between">
                <a href="{{ route('beranda') }}" class="flex items-center gap-2.5 group">
                    <div class="w-9 h-9 rounded-xl bg-primary-600 flex items-center justify-center shadow-sm shadow-primary-600/30 group-hover:scale-105 transition">
                        <span class="text-white font-extrabold text-lg">A</span>
                    </div>
                    <div>
                        <div class="font-extrabold text-lg tracking-tight text-slate-900">AYO</div>
                        <div class="text-[10px] uppercase tracking-widest text-slate-500 -mt-0.5">Aspirasi Yang Otentik</div>
                    </div>
                </a>

                <a href="{{ route('beranda') }}"
                   class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-primary-600 px-3 py-2 rounded-lg hover:bg-white transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Kembali ke Beranda
                </a>
            </div>
        </header>

        {{-- Konten utama --}}
        <main class="flex-1 flex items-center justify-center px-6 py-8">
            <div class="w-full max-w-md">

                @if ($subtitle)
                    <div class="text-center mb-6">
                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $subtitle }}</h1>
                    </div>
                @endif

                {{ $slot }}

            </div>
        </main>

        {{-- Footer minimal --}}
        <footer class="w-full">
            <div class="max-w-6xl mx-auto px-6 py-6 text-center text-xs text-slate-500">
                © 2026 Pemerintah Kota Yogyakarta · AYO — Aspirasi Yang Otentik
            </div>
        </footer>

    </div>
</body>
</html>