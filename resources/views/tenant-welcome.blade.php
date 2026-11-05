<!DOCTYPE html>
@php
    // Menghapus kata "Pemerintah " dari nama pemda
    $namaPemda = str_replace('Pemerintah ', '', $tenant->nama_pemda);
@endphp

<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AYO {{ $namaPemda }} — Aspirasi Yang Otentik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased font-sans">

    {{-- ========== NAVBAR ATAS ========== --}}
    <nav class="absolute inset-x-0 top-0 z-50">
        <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white shadow-lg shadow-white/10 flex items-center justify-center">
                    <span class="text-primary-600 font-extrabold text-lg">A</span>
                </div>
                <div>
                    <div class="font-extrabold text-lg tracking-tight text-white">AYO {{ $tenant->label_induk }}</div>
                    <div class="text-[9px] uppercase tracking-widest text-white/60 -mt-0.5">{{ $namaPemda }}</div>
                </div>
            </a>

            {{-- Menu Tengah (Desktop) --}}
            <div class="hidden md:flex items-center gap-8 text-sm font-medium text-white/80">
                <a href="#cara-kerja" class="hover:text-white transition">Cara Kerja</a>
                <a href="#fitur" class="hover:text-white transition">Fitur</a>
                <a href="#statistik" class="hover:text-white transition">Statistik</a>
                <a href="{{ route('kamus.publik.index') }}" class="hover:text-white transition">Kamus</a>
                <a href="{{ route('jadwal.musrenbang') }}" class="hover:text-white transition">Tatakala</a>
                <a href="{{ route('publik.peta-usulan') }}" class="hover:text-white transition">Peta Usulan</a>
            </div>

            {{-- Menu Kanan --}}
            <div class="flex items-center gap-2">
                <a href="{{ route('cek-status.form') }}" class="hidden sm:inline-flex items-center gap-1.5 text-sm font-medium text-white/80 hover:text-white hover:bg-white/10 px-3 py-2 rounded-lg transition">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    Cek Status
                </a>
                @auth
                    <a href="{{ auth()->user()->isWarga() ? route('warga.beranda') : route('operator.beranda') }}" class="bg-white text-primary-600 hover:bg-slate-100 shadow-lg shadow-black/30 inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                        Beranda
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                @else
                    <a href="{{ route('warga.masuk') }}" class="bg-white text-primary-600 hover:bg-slate-100 shadow-lg shadow-black/30 inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                        Masuk
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <main>
        {{-- HERO --}}
        <section class="relative overflow-hidden bg-[#0A0F1E] text-white">
            {{-- Background dinamis: Jika tenant punya warna_primer, gunakan, jika tidak pakai gradient bawaan --}}
            <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[{{ $tenant->warna_primer ?? '#1E3A8A' }}]"></div>
            <div class="absolute -top-40 -right-32 w-[700px] h-[700px] bg-blue-500/40 rounded-full blur-[120px]"></div>
            <div class="absolute -bottom-52 -left-32 w-[600px] h-[600px] bg-indigo-600/30 rounded-full blur-[100px]"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 60px 60px;"></div>
            <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-blue-400/50 to-transparent"></div>

            <div class="relative max-w-7xl mx-auto px-6 pt-32 pb-24 lg:pt-38 lg:pb-32">
                <div class="grid lg:grid-cols-2 gap-12 items-center">
                    <div>
                        <div class="inline-flex items-center gap-2 bg-white/10 backdrop-blur border border-white/20 rounded-full pl-1.5 pr-3 py-1 mb-6">
                            <span class="bg-accent-400 text-accent-700 text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-full">Baru</span>
                            <span class="text-xs font-bold text-white/90">
                                Musrenbang {{ $namaPemda }} sudah dibuka.
                            </span>
                            <span class="text-xs font-medium text-white/70">
                                <a href="{{ route('jadwal.musrenbang') }}" class="hover:text-white transition">Lihat Tatakala &rarr;</a>
                            </span>
                        </div>
                        <h1 class="text-4xl md:text-5xl lg:text-5xl font-extrabold tracking-tight leading-[1.05]">
                            @if($tenant->welcome_title)
                                {{ $tenant->welcome_title }}
                            @else
                                Suarakan usulanmu<br>
                                untuk <span class="bg-gradient-to-r from-blue-300 via-blue-400 to-indigo-300 bg-clip-text text-transparent">{{ $namaPemda }}</span> yang lebih baik.
                            @endif
                        </h1>
                        <p class="mt-6 text-lg text-white/70 leading-relaxed max-w-lg">
                            {{ $tenant->welcome_desc ?? 'AYO membantu warga menyampaikan aspirasi dan usulannya dalam pembangunan wilayahnya dengan bahasa sehari-hari. AI akan memandu, prosesnya transparan.' }}
                        </p>
                        <div class="mt-8 flex flex-col sm:flex-row gap-3">
                            <a href="{{ route('warga.masuk') }}" class="inline-flex items-center justify-center gap-2 bg-white text-primary-600 hover:bg-slate-100 font-semibold px-6 py-3.5 rounded-xl shadow-xl shadow-black/40 transition">
                                Mulai Buat Usulan
                                <i data-lucide="arrow-right" class="w-5 h-5"></i>
                            </a>
                            <a href="{{ route('cek-status.form') }}" class="inline-flex items-center justify-center gap-2 bg-white/10 backdrop-blur border border-white/20 text-white hover:bg-white/20 font-semibold px-6 py-3.5 rounded-xl transition">
                                <i data-lucide="search" class="w-5 h-5 text-white/70"></i>
                                Cek Status Usulan
                            </a>
                        </div>
                    </div>

                    {{-- Hero visual: dark glass card --}}
                    <div class="relative">
                        <div class="absolute -inset-4 bg-gradient-to-tr from-blue-500/40 via-indigo-500/20 to-purple-500/30 rounded-3xl blur-3xl"></div>
                        <div class="relative bg-white/[0.07] backdrop-blur-xl rounded-2xl border border-white/10 p-5 space-y-4 shadow-2xl shadow-black/60">
                            <div class="flex items-center justify-between border-b border-white/10 pb-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-blue-500/20 border border-blue-400/30 flex items-center justify-center">
                                        <i data-lucide="message-square" class="w-4 h-4 text-blue-300"></i>
                                    </div>
                                    <div>
                                        <div class="text-xs text-white/50">Usulan Anda</div>
                                        <div class="text-sm font-semibold text-white">AYO-{{ $tenant->kode_tenant }}-{{ tahun_siklus_aktif() }}-001234</div>
                                    </div>
                                </div>
                                <span class="bg-blue-500/20 text-blue-300 border border-blue-400/30 text-xs font-semibold px-2.5 py-1 rounded-full">Diproses</span>
                            </div>
                            <div>
                                <p class="text-sm text-white/80 leading-relaxed">
                                    "trotoar depan pasar rusak, sering bikin orang jatuh"
                                </p>
                            </div>
                            <div class="bg-white/5 border border-white/10 rounded-lg p-3 flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-amber-400/20 border border-amber-400/30 flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="sparkles" class="w-4 h-4 text-amber-300"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-xs text-white/50">AI mencocokkan ke</div>
                                    <div class="text-sm font-semibold text-white truncate">Perbaikan Trotoar</div>
                                </div>
                                <span class="text-xs font-bold text-emerald-400">92%</span>
                            </div>
                            <div class="space-y-2 pt-2">
                                <div class="flex items-center gap-2 text-xs">
                                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-400"></i>
                                    <span class="font-medium text-white/80">Diverifikasi {{ label_kelurahan() }}</span>
                                    <span class="ml-auto text-white/40">15 Jan</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-400"></i>
                                    <span class="font-medium text-white/80">Dibahas {{ label_wilayah() }}</span>
                                    <span class="ml-auto text-white/40">20 Jan</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <div class="w-4 h-4 rounded-full border-2 border-blue-400 flex items-center justify-center">
                                        <div class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></div>
                                    </div>
                                    <span class="font-medium text-white/80">Menunggu SKPD</span>
                                    <span class="ml-auto text-xs font-semibold text-blue-300">Sisa 9 hari</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ========== CARA KERJA ========== --}}
        <section id="cara-kerja" class="py-24 bg-slate-50 relative overflow-hidden">
            <div class="absolute top-1/2 left-1/4 w-96 h-96 bg-blue-200/20 rounded-full blur-3xl -translate-y-1/2 -z-0"></div>
            <div class="absolute top-1/2 right-1/4 w-96 h-96 bg-indigo-200/20 rounded-full blur-3xl -translate-y-1/2 -z-0"></div>

            <div class="relative max-w-7xl mx-auto px-6 z-10">
                <div class="text-center max-w-2xl mx-auto mb-16">
                    <div class="text-sm font-bold text-primary-600 uppercase tracking-wider mb-3">Cara Kerja</div>
                    <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight text-slate-900">
                        Tiga langkah. Sesederhana itu.
                    </h2>
                    <p class="mt-4 text-slate-600">Dari cerita sehari-hari sampai jadi program nyata.</p>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    {{-- CARD 1 --}}
                    <div class="group relative rounded-2xl p-6 overflow-hidden border border-white/10 hover:border-blue-400/40 transition duration-300 hover:-translate-y-1 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A]">
                        <div class="absolute -top-20 -right-20 w-56 h-56 bg-blue-500/30 rounded-full blur-3xl group-hover:bg-blue-500/50 transition"></div>
                        <div class="absolute top-4 right-4 text-7xl font-black text-white/5 group-hover:text-blue-400/10 transition select-none pointer-events-none">01</div>
                        <div class="relative">
                            <div class="w-12 h-12 rounded-xl bg-blue-500/20 border border-blue-400/30 flex items-center justify-center mb-5 group-hover:scale-110 transition shadow-lg shadow-blue-500/20">
                                <i data-lucide="pen-line" class="w-6 h-6 text-blue-300"></i>
                            </div>
                            <div class="aspect-[4/3] mb-5 rounded-xl bg-white/5 backdrop-blur border border-white/10 overflow-hidden relative">
                                <div class="absolute inset-0 p-3 flex flex-col justify-center">
                                    <div class="text-[10px] text-blue-300 mb-1.5 font-semibold">Usulan Anda</div>
                                    <div class="bg-white/10 border border-white/20 rounded-md p-2 text-[11px] text-white/80 shadow-sm relative">
                                        "trotoar depan pasar rusak, sering bikin orang jatuh"
                                        <div class="absolute right-2 bottom-2 w-1.5 h-3 bg-blue-400 animate-pulse rounded-sm"></div>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1">
                                        <div class="flex-1 h-1 bg-white/10 rounded-full overflow-hidden">
                                            <div class="w-2/3 h-full bg-blue-400"></div>
                                        </div>
                                        <span class="text-[9px] text-blue-300 font-medium">21/2000</span>
                                    </div>
                                </div>
                            </div>
                            <h3 class="text-lg font-bold text-white mb-2">Ceritakan</h3>
                            <p class="text-sm text-white/70 leading-relaxed">Tulis usulan dengan bahasa sehari-hari. Tidak perlu tahu istilah teknis.</p>
                        </div>
                    </div>

                    {{-- CARD 2 --}}
                    <div class="group relative rounded-2xl p-6 overflow-hidden border border-white/10 hover:border-amber-400/40 transition duration-300 hover:-translate-y-1 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A]">
                        <div class="absolute -top-20 -right-20 w-56 h-56 bg-amber-500/25 rounded-full blur-3xl group-hover:bg-amber-500/40 transition"></div>
                        <div class="absolute top-4 right-4 text-7xl font-black text-white/5 group-hover:text-amber-400/10 transition select-none pointer-events-none">02</div>
                        <div class="relative">
                            <div class="w-12 h-12 rounded-xl bg-amber-500/20 border border-amber-400/30 flex items-center justify-center mb-5 group-hover:scale-110 transition shadow-lg shadow-amber-500/20">
                                <i data-lucide="sparkles" class="w-6 h-6 text-amber-300"></i>
                            </div>
                            <div class="aspect-[4/3] mb-5 rounded-xl bg-white/5 backdrop-blur border border-white/10 overflow-hidden relative">
                                <div class="absolute inset-0 p-3 flex flex-col justify-center">
                                    <div class="flex items-center gap-1.5 mb-2">
                                        <div class="w-5 h-5 rounded bg-amber-500/20 border border-amber-400/30 flex items-center justify-center flex-shrink-0">
                                            <i data-lucide="sparkles" class="w-3 h-3 text-amber-300"></i>
                                        </div>
                                        <div class="text-[10px] font-bold text-amber-300">Rekomendasi AI</div>
                                    </div>
                                    <div class="bg-white/10 border border-amber-400/40 rounded-md p-2 text-[11px] flex items-center justify-between shadow-sm">
                                        <span class="font-semibold text-white">Perbaikan Trotoar</span>
                                        <span class="text-emerald-300 font-bold text-[10px] bg-emerald-500/20 px-1.5 py-0.5 rounded">92%</span>
                                    </div>
                                    <div class="mt-1.5 bg-white/5 border border-white/10 rounded-md p-1.5 text-[10px] flex items-center justify-between">
                                        <span class="text-white/60">Pemeliharaan Jalan</span>
                                        <span class="text-white/40 text-[9px]">41%</span>
                                    </div>
                                </div>
                            </div>
                            <h3 class="text-lg font-bold text-white mb-2">AI Bantu</h3>
                            <p class="text-sm text-white/70 leading-relaxed">Sistem mencocokkan usulan Anda dengan kamus resmi dan menunjukkan rekomendasi terbaik.</p>
                        </div>
                    </div>

                    {{-- CARD 3 --}}
                    <div class="group relative rounded-2xl p-6 overflow-hidden border border-white/10 hover:border-emerald-400/40 transition duration-300 hover:-translate-y-1 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A]">
                        <div class="absolute -top-20 -right-20 w-56 h-56 bg-emerald-500/25 rounded-full blur-3xl group-hover:bg-emerald-500/40 transition"></div>
                        <div class="absolute top-4 right-4 text-7xl font-black text-white/5 group-hover:text-emerald-400/10 transition select-none pointer-events-none">03</div>
                        <div class="relative">
                            <div class="w-12 h-12 rounded-xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center mb-5 group-hover:scale-110 transition shadow-lg shadow-emerald-500/20">
                                <i data-lucide="send" class="w-6 h-6 text-emerald-300"></i>
                            </div>
                            <div class="aspect-[4/3] mb-5 rounded-xl bg-white/5 backdrop-blur border border-white/10 overflow-hidden relative">
                                <div class="absolute inset-0 p-3 flex flex-col justify-center">
                                    <div class="text-center mb-1.5">
                                        <div class="w-7 h-7 mx-auto rounded-full bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center">
                                            <i data-lucide="check" class="w-4 h-4 text-emerald-300"></i>
                                        </div>
                                    </div>
                                    <div class="text-[10px] font-semibold text-emerald-300 text-center mb-2">Berhasil Terkirim</div>
                                    <div class="bg-black/40 border border-white/10 rounded-md p-2 text-center">
                                        <div class="text-[8px] text-white/40 mb-0.5">Kode Unik</div>
                                        <div class="font-mono text-[12px] font-bold text-white tracking-widest">AYO-{{ $tenant->kode_tenant }}-001</div>
                                    </div>
                                    <div class="mt-1.5 flex items-center justify-center gap-1">
                                        <div class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></div>
                                        <span class="text-[9px] text-emerald-300 font-medium">Tersimpan</span>
                                    </div>
                                </div>
                            </div>
                            <h3 class="text-lg font-bold text-white mb-2">Kirim & Pantau</h3>
                            <p class="text-sm text-white/70 leading-relaxed">Dapatkan kode unik. Pantau progres sampai usulan ditindaklanjuti.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ========== FITUR ========== --}}
        <section id="fitur" class="py-24 bg-white">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center max-w-2xl mx-auto mb-16">
                    <div class="text-sm font-bold text-primary-600 uppercase tracking-wider mb-3">Fitur</div>
                    <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight text-slate-900">
                        Dirancang untuk warga {{ $tenant->label_induk }}, bukan untuk birokrat.
                    </h2>
                    <p class="mt-4 text-slate-600">Semua yang Anda butuhkan untuk mengusulkan, tanpa kerumitan.</p>
                </div>

                <div class="grid md:grid-cols-2 gap-6 max-w-4xl mx-auto">
                    @foreach ([
                        ['icon' => 'sparkles', 'title' => 'AI Matching', 'desc' => 'Rekomendasi kategori usulan otomatis dari bahasa awam. Tidak perlu hafal istilah teknis.'],
                        ['icon' => 'map-pin', 'title' => 'Lokasi Otomatis', 'desc' => 'Geotag otomatis agar usulan langsung sampai ke ' . label_kelurahan_lower() . ' yang tepat.'],
                        ['icon' => 'clock', 'title' => 'SLA Transparan', 'desc' => 'Lihat sisa waktu tiap tahap. Tidak ada lagi usulan yang hilang tanpa kabar.'],
                        ['icon' => 'message-circle', 'title' => 'Tanya Progres', 'desc' => 'Hubungi petugas kapan saja tanpa harus datang ke kantor ' . label_kelurahan_lower() . '.'],
                    ] as $feat)
                        <div class="group flex items-start gap-4 p-6 rounded-2xl border border-slate-200 hover:border-primary-300 hover:shadow-lg hover:shadow-primary-600/5 transition duration-300">
                            <div class="w-12 h-12 rounded-xl bg-primary-50 group-hover:bg-primary-600 flex items-center justify-center flex-shrink-0 transition">
                                <i data-lucide="{{ $feat['icon'] }}" class="w-6 h-6 text-primary-600 group-hover:text-white transition"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 mb-1">{{ $feat['title'] }}</h3>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ $feat['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ========== STATISTIK ========== --}}
        <section id="statistik" class="py-24 bg-slate-900 text-white relative overflow-hidden">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_30%_20%,rgba(37,99,235,0.15),transparent_50%)]"></div>
            <div class="relative max-w-7xl mx-auto px-6">
                <div class="text-center max-w-2xl mx-auto mb-16">
                    <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight">
                        Suara warga {{ $tenant->label_induk }}, dalam angka.
                    </h2>
                    <p class="mt-4 text-slate-400">Data Musrenbang {{ $namaPemda }} — transparan untuk semua.</p>
                </div>
                <!-- STATISTIK DINAMIS -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-12">
                    
                    <!-- Card 1: Usulan Masuk -->
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center backdrop-blur-sm">
                        <div class="text-4xl lg:text-5xl font-extrabold text-white">{{ number_format($stats['masuk_tahun'], 0, ',', '.') }}</div>
                        <div class="text-xs text-slate-300 mt-2 uppercase tracking-widest font-semibold">Usulan Masuk</div>
                        <div class="text-[10px] text-slate-500 mt-3 pt-3 border-t border-white/10">
                            All Time: <span class="font-bold text-slate-400">{{ number_format($stats['masuk_all'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Card 2: Diverifikasi -->
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center backdrop-blur-sm">
                        <div class="text-4xl lg:text-5xl font-extrabold text-white">{{ number_format($stats['verif_tahun'], 0, ',', '.') }}</div>
                        <div class="text-xs text-slate-300 mt-2 uppercase tracking-widest font-semibold">Diverifikasi</div>
                        <div class="text-[10px] text-slate-500 mt-3 pt-3 border-t border-white/10">
                            All Time: <span class="font-bold text-slate-400">{{ number_format($stats['verif_all'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Card 3: Ditindaklanjuti -->
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center backdrop-blur-sm">
                        <div class="text-4xl lg:text-5xl font-extrabold text-white">{{ number_format($stats['tindak_tahun'], 0, ',', '.') }}</div>
                        <div class="text-xs text-slate-300 mt-2 uppercase tracking-widest font-semibold">Ditindaklanjuti</div>
                        <div class="text-[10px] text-slate-500 mt-3 pt-3 border-t border-white/10">
                            All Time: <span class="font-bold text-slate-400">{{ number_format($stats['tindak_all'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Card 4: Tepat Waktu -->
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center backdrop-blur-sm">
                        <div class="text-4xl lg:text-5xl font-extrabold text-white">{{ $stats['tepat_tahun'] }}%</div>
                        <div class="text-xs text-slate-300 mt-2 uppercase tracking-widest font-semibold">Tepat Waktu</div>
                        <div class="text-[10px] text-slate-500 mt-3 pt-3 border-t border-white/10">
                            All Time: <span class="font-bold text-slate-400">{{ $stats['tepat_all'] }}%</span>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        {{-- ========== CTA ========== --}}
        <section class="py-24 bg-white">
            <div class="max-w-4xl mx-auto px-6 text-center">
                <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight text-slate-900">
                    Usulanmu bisa mengubah daerahmu.
                </h2>
                <p class="mt-4 text-lg text-slate-600">
                    Ambil bagian dalam pembangunan {{ $namaPemda }}. Gratis, cepat, transparan.
                </p>
                <a href="{{ route('warga.masuk') }}" class="inline-flex items-center gap-2 mt-8 bg-primary-600 hover:bg-primary-700 text-white font-semibold px-8 py-4 rounded-xl shadow-lg shadow-primary-600/25 transition">
                    Buat Usulan Sekarang
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
            </div>
        </section>
    </main>

    {{-- ========== FOOTER ========== --}}
    <footer class="bg-slate-50 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-6 py-12">
            <div class="grid md:grid-cols-4 gap-8">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-xl bg-primary-600 flex items-center justify-center">
                            <span class="text-white font-extrabold text-lg">A</span>
                        </div>
                        <div>
                            <div class="font-extrabold text-lg">AYO {{ $tenant->label_induk }}</div>
                            <div class="text-[10px] uppercase tracking-widest text-slate-500">{{ $namaPemda }}</div>
                        </div>
                    </div>
                    <p class="text-sm text-slate-500 max-w-md">
                        Sistem Musrenbang kewilayahan {{ $namaPemda }}. Suarakan usulanmu untuk daerah yang lebih baik.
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
                © {{ date('Y') }} {{ $namaPemda }}. AYO — Aspirasi Yang Otentik.
            </div>
        </div>
    </footer>

    {{-- ========== BACK TO TOP ========== --}}
    <button type="button" id="back-to-top" aria-label="Kembali ke atas"
            class="fixed bottom-6 right-6 z-40 w-11 h-11 rounded-full bg-slate-900 text-white shadow-lg shadow-slate-900/30 hover:bg-slate-800 hover:-translate-y-0.5 transition-all duration-200 opacity-0 translate-y-4 pointer-events-none flex items-center justify-center">
        <i data-lucide="arrow-up" class="w-5 h-5"></i>
    </button>

    {{-- ========== SCRIPT ========== --}}
    <script>
        // Init Lucide
        if (window.lucide) {
            lucide.createIcons();
        }

        // Back to top logic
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
</body>
</html>