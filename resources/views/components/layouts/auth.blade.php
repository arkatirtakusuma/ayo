@props([
    'title' => 'AYO — Aspirasi Yang Otentik',
])

@php
    $appName = pengaturan_umum()?->nama_aplikasi ?? 'AYO';
    $logoPath = pengaturan_umum()?->logo_aplikasi_path;
    $firstLetter = strtoupper(substr($appName, 0, 1));
@endphp

<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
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
                        @if($logoPath)
                            <img src="{{ Storage::url($logoPath) }}" alt="{{ $appName }}" class="w-14 h-14 object-contain mb-3">
                        @else
                            <div class="w-14 h-14 rounded-2xl bg-primary-600 flex items-center justify-center shadow-lg shadow-primary-600/30 mb-3">
                                <span class="text-white font-extrabold text-2xl">{{ $firstLetter }}</span>
                            </div>
                        @endif
                        <div class="font-extrabold text-2xl tracking-tight text-white">{{ $appName }}</div>
                        <div class="text-[10px] uppercase tracking-widest text-white/50 mt-1">
                            {{ pengaturan_umum()?->tagline_aplikasi ?? 'Aspirasi Yang Otentik' }}
                        </div>
                    </div>

                    {{-- Slot konten --}}
                    {{ $slot }}

                </div>

                {{-- Catatan: Tautan alternate dan "Kembali" sudah dihapus dari sini 
                     agar tidak tumpang tindih dengan yang ada di dalam view (warga-masuk). --}}

            </div>
        </main>

        {{-- Footer Dinamis Mengikuti Tenant --}}
        <footer class="relative py-6 text-center text-xs text-white/30">
            @php
                if (app()->bound('tenant')) {
                    $rawNama = app('tenant')->nama_pemda;
                    
                    // Cek apakah di awal nama sudah ada kata "Pemerintah" (tidak peka huruf besar/kecil)
                    if (stripos(ltrim($rawNama), 'Pemerintah') === 0) {
                        $namaFooter = $rawNama; 
                    } else {
                        $namaFooter = 'Pemerintah ' . $rawNama;
                    }
                } else {
                    $namaFooter = '';
                }
            @endphp
            © {{ date('Y') }} {{ $namaFooter }} · {{ $appName }}
        </footer>

    </div>
</body>
</html>