<style>
    @media print {
        /* 1. PAKSA CETAK WARNA (Memperbaiki Progress Bar) */
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* 2. SEMBUNYIKAN NAVBAR, SIDEBAR, & TOMBOL */
        /* Kita sembunyikan semua elemen yang biasanya ada di layout */
        body > div > nav, 
        body > div > header, 
        body > div > aside,
        .no-print {
            display: none !important;
        }
        
        /* Sembunyikan tombol navigasi di bawah narasi (Baca Analisis / Indeks Isu) */
        .flex.flex-wrap.gap-3.justify-center {
            display: none !important;
        }

        /* 3. HILANGKAN HALAMAN 2 KOSONG (Reset tinggi & margin) */
        html, body {
            height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            background: white !important;
        }

        /* Hapus min-h-screen dan background coklat */
        .bg-\[\#f4f1ea\], .dark\:bg-\[\#121212\] {
            min-height: auto !important;
            padding: 0 !important;
            background: white !important;
        }

        /* Hapus batas maksimal layar agar penuh di kertas A4 */
        .max-w-7xl {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            box-shadow: none !important;
            border: none !important;
        }

        /* Kurangi margin antar blok agar tidak meluber ke halaman 2 */
        .mb-12, .mt-10 {
            margin-top: 10px !important;
            margin-bottom: 10px !important;
        }

        /* Cegah kotak KPI dan Chart terpotong di tengah halaman */
        .grid, .border-y-2, table {
            page-break-inside: avoid;
        }
    }
</style>

<x-layouts.operator title="Laporan Eksekutif — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="eksekutif">

    {{-- FLOATING ALERT (TOAST) --}}
    @if(session('sukses'))
    <div x-data="{ show: true }" 
         x-show="show" 
         x-init="setTimeout(() => show = false, 6000)" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 -translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed top-20 left-0 right-0 md:left-64 z-[100] flex justify-center px-6 no-print" 
         style="display: none;">
        <div class="w-full max-w-7xl flex items-center justify-between gap-3 bg-emerald-600 text-white px-6 py-4 rounded-lg shadow-2xl">
            <div class="flex items-center gap-3">
                <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
                <span class="text-sm font-bold">{{ session('sukses') }}</span>
            </div>
            <button @click="show = false" class="hover:text-emerald-200 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div x-data="{ show: true }" 
         x-show="show" 
         x-init="setTimeout(() => show = false, 6000)" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 -translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed top-20 left-0 right-0 md:left-64 z-[100] flex justify-center px-6 no-print" 
         style="display: none;">
        <div class="w-full max-w-7xl flex items-center justify-between gap-3 bg-red-600 text-white px-6 py-4 rounded-lg shadow-2xl">
            <div class="flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                <span class="text-sm font-bold">{{ session('error') }}</span>
            </div>
            <button @click="show = false" class="hover:text-red-200 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
    </div>
    @endif

    {{-- Background koran: agak kecoklatan di light mode, hitam pekat di dark mode --}}
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">

        <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] shadow-2xl">

            {{-- ================= PANEL KONTROL (Khusus BAPPEDA/ADMIN) ================= --}}
            <x-panel-kontrol-eksekutif 
                :tahunPilih="$tahunPilih" :tahunTersedia="$tahunTersedia" 
                jenisLaporan="RINGKASAN" :isArsip="$isArsip" :arsip="$arsip" 
                :listVersi="$listVersi" 
                :showRegenerate="true"
            />

            {{-- ================= MASTHEAD (Header Koran) ================= --}}
            <header class="w-full min-w-0 px-4 py-7 sm:px-6 sm:py-8 lg:px-8 border-b-4 border-double border-slate-900 dark:border-slate-300">

                <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.8fr)_minmax(0,1fr)] items-center gap-4 lg:gap-5">

                    {{-- KOLOM KIRI: IDENTITAS EDISI --}}
                    <div class="w-full min-w-0 text-left xl:text-left">
                        <p class="text-xs font-bold font-sans tracking-widest uppercase text-slate-500 dark:text-slate-400">
                            Edisi Khusus Perencanaan
                        </p>

                        @if($isArsip && $arsip)
                            <div class="mt-2 space-y-1">
                                <p class="text-[10px] font-bold tracking-normal text-slate-700 dark:text-slate-300 uppercase break-words [overflow-wrap:anywhere]">
                                    V.{{ $arsip->versi }}
                                    @if($arsip->catatan_versi)
                                        - {{ $arsip->catatan_versi }}
                                    @endif
                                </p>

                                <p class="text-[10px] font-normal tracking-normal text-slate-500 dark:text-slate-400 break-words">
                                    {{ $arsip->created_at->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm:ss') }} WIB
                                </p>
                            </div>
                        @endif
                    </div>

                    {{-- KOLOM TENGAH: IDENTITAS UTAMA --}}
                    <div class="w-full min-w-0 text-center">
                        <p class="text-xs sm:text-sm xl:text-xs font-bold font-sans tracking-[0.2em] sm:tracking-[0.3em] uppercase text-slate-500 dark:text-slate-400 mb-3 break-words">
                            {{ $namaAplikasi }}
                        </p>

                        <h1 class="text-5xl sm:text-6xl lg:text-7xl font-black font-serif text-slate-900 dark:text-white tracking-tight uppercase leading-none mb-3">
                            INSIGHT
                        </h1>

                        <p class="text-sm sm:text-sm font-serif italic text-slate-600 dark:text-slate-400 break-words">
                            Ringkasan Monitoring Musrenbang {{ $namaPemda }}
                        </p>
                    </div>

                    {{-- KOLOM KANAN: TAHUN DAN TANGGAL --}}
                    <div class="w-full min-w-0 text-right xl:text-right">
                        <p class="text-xs font-bold font-sans tracking-widest uppercase text-slate-500 dark:text-slate-400">
                            Tahun Anggaran {{ $tahunPilih }}
                        </p>

                        <p class="text-xs font-bold font-sans tracking-normal uppercase text-slate-500 dark:text-slate-400 mt-1 break-words">
                            @if($isArsip && $arsip)
                                {{ $arsip->created_at->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
                            @else
                                {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
                            @endif
                        </p>
                    </div>

                </div>
            </header>

            {{-- ================= BODY KORAN ================= --}}
            <div class="p-6 md:p-10">
                
                {{-- Judul Artikel Utama --}}
                <div class="text-center mb-10">
                    <h2 class="text-3xl md:text-5xl font-bold font-serif text-slate-900 dark:text-white mb-4 leading-tight">
                        Ikhtisar Aspirasi dan Partisipasi Masyarakat {{ $namaPemda }}
                    </h2>
                    <p class="text-base font-serif text-slate-600 dark:text-slate-400 max-w-4xl mx-auto">
                        Rekapitulasi Hasil Musyawarah Perencanaan Pembangunan (Musrenbang) untuk Perencanaan TA {{ $tahunPilih }}.
                    </p>
                </div>

                {{-- ================= KPI DATA ================= --}}
                <div class="mb-3">

                    <div class="grid grid-cols-1 md:grid-cols-3 border-y-2 border-slate-900 dark:border-slate-300 divide-y md:divide-y-0 md:divide-x divide-slate-300 dark:divide-slate-700">

                        {{-- KPI 1: TOTAL ASPIRASI --}}
                        <div class="p-6 md:px-7 flex flex-col min-h-[260px]">
                            <div class="h-[36px] flex items-start">
                                <h3 class="text-xs font-bold font-sans uppercase tracking-widest text-slate-500 dark:text-slate-400">
                                    Total Aspirasi Masuk
                                </h3>
                            </div>

                            <div class="min-h-[48px] flex items-center">
                                <div class="text-2xl font-black font-serif text-slate-900 dark:text-white leading-tight break-words">
                                    {{ number_format($totalUsulan, 0, ',', '.') }}
                                </div>
                            </div>

                            <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 min-h-[36px]">
                                Seluruh aspirasi yang tercatat dalam sistem.
                            </p>

                            @if($arsipKlasifikasiLengkap)
                                <div class="mt-auto pt-3">
                                    <div class="w-full h-2 flex overflow-hidden border border-slate-900 dark:border-slate-300">
                                        <div class="bg-slate-900 dark:bg-white" style="width: {{ $pctCountKel }}%" title="{{ label_kelurahan() }}: {{ $pctCountKel }}%"></div>
                                        <div class="bg-slate-500 dark:bg-slate-400" style="width: {{ $pctCountKec }}%" title="{{ label_wilayah() }}: {{ $pctCountKec }}%"></div>
                                        <div class="bg-slate-300 dark:bg-slate-600" style="width: {{ $pctCountSkpd }}%" title="SKPD: {{ $pctCountSkpd }}%"></div>
                                        <div class="bg-blue-600" style="width: {{ $pctCountKota }}%"
                                        title="{{ label_wilayah_induk() }}: {{ $pctCountKota }}%"></div>
                                        <div class="bg-purple-500" style="width: {{ $pctCountDitunda }}%" title="Ditunda Siklus Berikutnya: {{ $pctCountDitunda }}%"></div>
                                        <div class="bg-amber-500" style="width: {{ $pctCountBelum }}%" title="Belum terklasifikasi: {{ $pctCountBelum }}%"></div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-x-2 gap-y-1 text-[10px] font-sans font-bold uppercase mt-2">
                                        <span>{{ label_kelurahan() }}: {{ $pctCountKel }}%</span>
                                        <span>{{ label_wilayah() }}: {{ $pctCountKec }}%</span>
                                        <span>SKPD: {{ $pctCountSkpd }}%</span>
                                        <span class="text-blue-600 dark:text-blue-400">
                                            {{ label_wilayah_induk() }}: {{ $pctCountKota }}%
                                        </span>
                                        <span class="text-purple-600 dark:text-purple-400">Ditunda: {{ $pctCountDitunda }}%</span>
                                        <span class="text-amber-600 dark:text-amber-400">Belum: {{ $pctCountBelum }}%</span>
                                    </div>
                                </div>
                            @else
                                <div class="mt-auto pt-3 min-h-[58px]">
                                    <p class="text-xs italic text-amber-600">
                                        Rincian klasifikasi tidak tersedia dalam arsip versi ini.
                                    </p>
                                </div>
                            @endif
                        </div>

                        {{-- KPI 2: ESTIMASI KEBUTUHAN --}}
                        <div class="p-6 md:px-7 flex flex-col min-h-[260px]">
                            <div class="h-[36px] flex items-start">
                                <h3 class="text-xs font-bold font-sans uppercase tracking-widest text-slate-500 dark:text-slate-400">
                                    Estimasi Anggaran
                                </h3>
                            </div>

                            <div class="min-h-[48px] flex items-center">
                                <div class="text-xl md:text-2xl font-black font-serif text-slate-900 dark:text-white leading-tight break-words"
                                    title="Rp {{ number_format($totalEstimasiWarga, 0, ',', '.') }}">
                                    Rp {{ number_format($totalEstimasiWarga, 0, ',', '.') }}
                                </div>
                            </div>

                            <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 min-h-[36px]">
                                Berdasarkan nilai estimasi sesuai sumber usulan. Jika belum tersedia, estimasi dihitung dari volume dikalikan rata-rata harga satuan.
                            </p>

                            @if($arsipKlasifikasiLengkap)
                                <div class="mt-auto pt-3">
                                    <div class="w-full h-2 flex overflow-hidden border border-slate-900 dark:border-slate-300">
                                        <div class="bg-slate-900 dark:bg-white" style="width: {{ $pctEstKel }}%"></div>
                                        <div class="bg-slate-500 dark:bg-slate-400" style="width: {{ $pctEstKec }}%"></div>
                                        <div class="bg-slate-300 dark:bg-slate-600" style="width: {{ $pctEstSkpd }}%"></div>
                                        <div class="bg-blue-600" style="width: {{ $pctEstKota }}%"></div>
                                        <div class="bg-purple-500" style="width: {{ $pctEstDitunda }}%"></div>
                                        <div class="bg-amber-500" style="width: {{ $pctEstBelum }}%"></div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-x-2 gap-y-1 text-[10px] font-sans font-bold uppercase mt-2">
                                        <span>{{ label_kelurahan() }}: {{ $pctEstKel }}%</span>
                                        <span>{{ label_wilayah() }}: {{ $pctEstKec }}%</span>
                                        <span>SKPD: {{ $pctEstSkpd }}%</span>
                                        <span class="text-blue-600 dark:text-blue-400">
                                            {{ label_wilayah_induk() }}: {{ $pctEstKota }}%
                                        </span>
                                        <span class="text-purple-600 dark:text-purple-400">Ditunda: {{ $pctEstDitunda }}%</span>
                                        <span class="text-amber-600 dark:text-amber-400">Belum: {{ $pctEstBelum }}%</span>
                                    </div>
                                </div>
                            @else
                                <div class="mt-auto pt-3 min-h-[58px]">
                                    <p class="text-xs italic text-amber-600">
                                        Rincian klasifikasi tidak tersedia dalam arsip versi ini.
                                    </p>
                                </div>
                            @endif
                        </div>

                        {{-- KPI 3: ALOKASI ANGGARAN --}}
                        <div class="p-6 md:px-7 flex flex-col min-h-[260px]">
                            <div class="h-[36px] flex items-start">
                                <h3 class="text-xs font-bold font-sans uppercase tracking-widest text-slate-500 dark:text-slate-400">
                                    Alokasi Anggaran
                                </h3>
                            </div>

                            <div class="min-h-[48px] flex items-center">
                                <div class="text-xl md:text-2xl font-black font-serif text-slate-900 dark:text-white leading-tight break-words"
                                    title="Rp {{ number_format($totalPaguDisetujui, 0, ',', '.') }}">
                                    Rp {{ number_format($totalPaguDisetujui, 0, ',', '.') }}
                                </div>
                            </div>

                            <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 min-h-[36px]">
                                Akumulasi nilai alokasi anggaran yang diinput operator dalam proses Musrenbang.
                            </p>

                            @if($arsipKlasifikasiLengkap)
                                <div class="mt-auto pt-3">
                                    <div class="w-full h-2 flex overflow-hidden border border-slate-900 dark:border-slate-300">
                                        <div class="bg-slate-900 dark:bg-white" style="width: {{ $pctPaguKel }}%"></div>
                                        <div class="bg-slate-500 dark:bg-slate-400" style="width: {{ $pctPaguKec }}%"></div>
                                        <div class="bg-slate-300 dark:bg-slate-600" style="width: {{ $pctPaguSkpd }}%"></div>
                                        <div class="bg-blue-600" style="width: {{ $pctPaguKota }}%"></div>
                                        <div class="bg-purple-500" style="width: {{ $pctPaguDitunda }}%"></div>
                                        <div class="bg-amber-500" style="width: {{ $pctPaguBelum }}%"></div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-x-2 gap-y-1 text-[10px] font-sans font-bold uppercase mt-2">
                                        <span>{{ label_kelurahan() }}: {{ $pctPaguKel }}%</span>
                                        <span>{{ label_wilayah() }}: {{ $pctPaguKec }}%</span>
                                        <span>SKPD: {{ $pctPaguSkpd }}%</span>
                                        <span class="text-blue-600 dark:text-blue-400">
                                            {{ label_wilayah_induk() }}: {{ $pctPaguKota }}%
                                        </span>
                                        <span class="text-purple-600 dark:text-purple-400">Ditunda: {{ $pctPaguDitunda }}%</span>
                                        <span class="text-amber-600 dark:text-amber-400">Belum: {{ $pctPaguBelum }}%</span>
                                    </div>
                                </div>
                            @else
                                <div class="mt-auto pt-3 min-h-[58px]">
                                    <p class="text-xs italic text-amber-600">
                                        Rincian klasifikasi tidak tersedia dalam arsip versi ini.
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 border-l-2 border-amber-500 pl-3">
                        <p class="text-[10px] font-serif italic text-slate-500 dark:text-slate-400">
                            Catatan: nilai alokasi anggaran yang dicatat bukan bukti alokasi APBD/DPA maupun realisasi anggaran.
                        </p>
                    </div>
                </div>

                {{-- ================= LAYOUT KORAN (2 Kolom) ================= --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 md:gap-12 mt-10">
                    
                    {{-- KIRI: Chart & AI Insight (8/12) --}}
                    <div class="lg:col-span-8 border-r-0 lg:border-r border-slate-300 dark:border-slate-700 lg:pr-10">

                        {{-- Chart Top 5 Isu --}}
                        <div class="mb-12">
                            <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-6 flex justify-between items-end">
                                <span>Top 5 Isu Prioritas</span>
                            </h2>
                            <div class="relative h-72 w-full mb-6">
                                <canvas id="topIsuChart"></canvas>
                            </div>
                        </div>

                        {{-- ============================================ --}}
                        {{-- LAPORAN NARATIF (PHP, bukan AI)             --}}
                        {{-- ============================================ --}}
                        <div class="mt-10 border-t-2 border-slate-900 dark:border-slate-300 pt-8">
                            
                            <h3 class="text-xs font-bold font-sans tracking-widest text-slate-500 dark:text-slate-400 uppercase mb-4 text-center">
                                Laporan Naratif — Tahun Anggaran {{ $tahunPilih }}
                            </h3>

                            <div class="font-serif text-[15px] leading-[1.8] text-justify text-slate-800 dark:text-slate-300">
                                <p class="mb-4">
                                    <span class="float-left text-[4.5rem] leading-[0.8] pr-3 pt-1 font-black text-slate-900 dark:text-white font-serif">{{ mb_substr($narasi['p1'], 0, 1) }}</span>{{ mb_substr($narasi['p1'], 1) }}
                                </p>
                                <p class="mb-4">{{ $narasi['p2'] }}</p>
                                <p class="mb-4">{{ $narasi['p3'] }}</p>
                                <p class="mb-4">{{ $narasi['p4'] }}</p>
                            </div>
                            
                            {{-- Navigasi Magazine Style (2 Kolom) --}}
                            <div class="mt-10 pt-8 border-t-2 border-slate-900 dark:border-slate-300 grid grid-cols-1 md:grid-cols-2 gap-8 md:gap-12">
                                
                                {{-- Kolom Kiri: Analisis Detail --}}
                                <a href="{{ route('eksekutif.insight', ['jenis' => 'DETAIL']) }}" class="group block">
                                    <div class="text-[10px] font-bold font-sans tracking-widest uppercase text-slate-500 dark:text-slate-400 mb-2">
                                        Telaah Mendalam
                                    </div>
                                    <h3 class="text-xl md:text-2xl font-bold font-serif text-slate-900 dark:text-white leading-tight mb-2 group-hover:underline decoration-slate-400 underline-offset-4">
                                        Analisis Mendalam &rarr;
                                    </h3>
                                    <p class="text-sm font-serif italic text-slate-600 dark:text-slate-400 leading-snug text-justify">
                                        Telaah kritis partisipasi warga, pergeseran isu strategis, dan evaluasi kualitas perencanaan lintas sektor.
                                    </p>
                                </a>

                                {{-- Kolom Kanan: Indeks Isu --}}
                                <a href="{{ route('eksekutif.semua-isu') }}" class="group block">
                                    <div class="text-[10px] font-bold font-sans tracking-widest uppercase text-slate-500 dark:text-slate-400 mb-2">
                                        Eksplorasi Data
                                    </div>
                                    <h3 class="text-xl md:text-2xl font-bold font-serif text-slate-900 dark:text-white leading-tight mb-2 group-hover:underline decoration-slate-400 underline-offset-4">
                                        Indeks Semua Isu &rarr;
                                    </h3>
                                    <p class="text-sm font-serif italic text-slate-600 dark:text-slate-400 leading-snug text-justify">
                                        Jelajahi daftar lengkap aspirasi masyarakat berdasarkan kategori isu dan sebaran wilayah.
                                    </p>
                                </a>
                            </div>

                            {{-- KARTU 3: INSIGHT SEKTORAL (Gaya Koran, Full Width di bawah) --}}
                            <div class="mt-8 border-t-4 border-slate-900 dark:border-white pt-6">
                                <a href="{{ route('eksekutif.insight-sektoral') }}" class="group block">
                                    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                                        <div>
                                            <p class="text-xs font-bold tracking-widest text-slate-500 uppercase mb-1">Analisis Lanjutan</p>
                                            <h2 class="font-serif text-3xl font-bold text-slate-900 dark:text-white group-hover:text-primary-600 transition-colors">
                                                Insight Sektoral →
                                            </h2>
                                            <p class="text-lg font-serif italic text-slate-600 dark:text-slate-400 mt-2 max-w-3xl">
                                                Telaah korelasi cerdas antara usulan warga dengan indikator makro Pembangunan.
                                            </p>
                                        </div>
                                        <div class="flex-shrink-0 mt-4 md:mt-0">
                                            <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900 group-hover:scale-110 transition-transform">
                                                <i data-lucide="arrow-right" class="w-6 h-6"></i>
                                            </span>
                                        </div>
                                    </div>
                                </a>
                            </div>

                            {{-- KARTU 4: FORM ANALISIS TEMATIK BEBAS --}}
                            <div class="mt-8 border-t-4 border-slate-900 dark:border-white pt-6">
                                <div class="mb-4">
                                    <p class="text-xs font-bold tracking-widest text-slate-500 uppercase mb-1">Eksplorasi Bebas</p>
                                    <h2 class="font-serif text-3xl font-bold text-slate-900 dark:text-white">
                                        Analisis Tematik AI
                                    </h2>
                                    <p class="text-lg font-serif italic text-slate-600 dark:text-slate-400 mt-2 max-w-3xl">
                                        Ketik tema bebas di bawah ini (misal: "Dampak Banjir", "Kesejahteraan Lansia").
                                    </p>
                                </div>
                                
                                <form method="POST" action="{{ route('eksekutif.analisis-tematik.proses') }}" class="flex flex-col sm:flex-row gap-3">
                                    @csrf
                                    <input type="text" name="tema" required maxlength="255" placeholder="Ketik tema analisis..."
                                        class="flex-1 h-12 px-4 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">
                                    <button type="submit" class="h-12 px-6 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-white dark:text-slate-900 text-white text-sm font-bold transition whitespace-nowrap">
                                        Proses AI &rarr;
                                    </button>
                                </form>

                                <div class="mt-4 text-center">
                                    <a href="{{ route('eksekutif.analisis-tematik') }}" class="inline-flex items-center gap-1 text-xs font-bold text-slate-600 hover:underline">
                                        Lihat Daftar Semua Analisis &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- KANAN: Sidebar Indeks (4/12) --}}
                    <div class="lg:col-span-4 mt-8 lg:mt-0">
                        <div class="sticky top-24">
                            <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-6 flex justify-between items-end">
                                Indeks Isu Teratas
                            </h2>
                            
                            <ol class="space-y-5">
                                @foreach(($topIsu ?? []) as $index => $isu)
                                    <li class="flex gap-4 items-start">
                                        <span class="text-3xl font-black font-serif text-slate-300 dark:text-slate-700 leading-none">
                                            {{ $index + 1 }}
                                        </span>
                            
                                        <div class="min-w-0 flex-1">
                                            <p class="font-serif text-sm font-bold text-slate-900 dark:text-white leading-tight">
                                                {{ $isu['nama_item_snapshot'] }}
                                            </p>
                            
                                            <p class="text-xs font-sans text-slate-500 mt-1">
                                                {{ number_format($isu['total']) }} Usulan pada {{ $tahunPilih }}
                                            </p>
                            
                                            {{-- RIWAYAT PENGULANGAN --}}
                                            @if(array_key_exists('totalSebelumnya', $isu))
                                                @if(($isu['totalSebelumnya'] ?? 0) > 0)
                                                    <div class="mt-2 pl-3 border-l-2 border-amber-500">
                                                        <p class="text-xs font-bold text-amber-700 dark:text-amber-400">
                                                            Pernah muncul pada siklus sebelumnya
                                                        </p>
                            
                                                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">
                                                            {{ number_format($isu['totalSebelumnya']) }} usulan terdahulu,
                                                            dalam {{ number_format($isu['jumlahSiklusSebelumnya']) }} siklus.
                                                        </p>
                            
                                                        <p class="text-[10px] text-slate-500 mt-1">
                                                            Terakhir tercatat: {{ $isu['tahunTerakhirMuncul'] }}
                                                        </p>
                                                    </div>
                                                @else
                                                    <p class="text-xs text-emerald-700 dark:text-emerald-400 mt-2">
                                                        Belum ditemukan pada siklus sebelumnya.
                                                    </p>
                                                @endif
                                            @else
                                                <p class="text-xs italic text-slate-400 mt-2">
                                                    Riwayat pengulangan belum tersedia pada arsip versi ini.
                                                </p>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>

                            <div class="mt-8 pt-6 border-t border-slate-300 dark:border-slate-700">
                                <p class="text-xs font-serif italic text-slate-500 text-justify">
                                    Data ini diolah secara otomatis oleh AYO AI System berdasarkan input usulan warga dan operator pada Tahun Anggaran {{ $tahunPilih }}.
                                </p>
                            </div>

                            @if($isArsip)
                                <div class="mt-4 text-xs font-bold text-slate-500">
                                    Versi {{ $arsip->versi }} ({{ $arsip->catatan_versi }})
                                </div>
                            @endif
                        </div>
                    </div>

                </div>

                {{-- ================= LAMPIRAN AUDIT ================= --}}
                <section class="mt-12 border-t-4 border-double border-slate-900 dark:border-slate-300 pt-8">

                    <details class="group border border-slate-300 dark:border-slate-700">

                        <summary class="cursor-pointer list-none p-6 hover:bg-slate-50 dark:hover:bg-slate-800/50">

                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">

                                <div>
                                    <p class="text-[10px] font-bold font-sans tracking-[0.2em] uppercase text-amber-700 dark:text-amber-400 mb-2">
                                        Dokumen Pendukung
                                    </p>

                                    <h2 class="text-2xl md:text-3xl font-bold font-serif text-slate-900 dark:text-white">
                                        Lampiran Audit dan Validasi Data
                                    </h2>

                                    <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 mt-2">
                                        Pemeriksaan teknis kualitas data, cakupan wilayah,
                                        komposisi sumber, rekonsiliasi, dan klasifikasi status.
                                    </p>
                                </div>

                                <span class="text-xs font-bold text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                    Buka / Tutup Lampiran
                                    <span class="inline-block ml-1 transition-transform group-open:rotate-180">
                                        ↓
                                    </span>
                                </span>

                            </div>

                        </summary>

                        <div class="border-t border-slate-300 dark:border-slate-700 p-4 md:p-6 space-y-6">

                            {{-- ================= DIAGNOSIS KUALITAS DATA ASPIRASI ================= --}}
                            <div class="mb-4 border-b-2 border-slate-900 dark:border-slate-300 py-6">

                                <div class="grid grid-cols-1 mb-6">
                                    <div>
                                        <p class="text-[10px] font-bold font-sans tracking-[0.2em] uppercase text-amber-700 dark:text-amber-400 mb-2">
                                            Audit Kualitas Data
                                        </p>
                                        <h2 class="text-2xl md:text-3xl font-bold font-serif text-slate-900 dark:text-white mb-2">
                                            Diagnosis Kualitas Aspirasi
                                        </h2>
                                        <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400">
                                            Mengidentifikasi informasi penting yang belum dicantumkan dalam aspirasi dari operator.
                                        </p>
                                    </div>
                                </div>

                                @if($isArsip && !$arsipKualitasLengkap)

                                    <div class="border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/20 p-5">
                                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">
                                            Diagnosis kualitas data tidak tersedia dalam arsip versi ini.
                                        </p>
                                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                                            Arsip ini dibuat sebelum indikator diagnosis kualitas data tersedia.
                                            Data tidak digantikan dengan kondisi terbaru.
                                        </p>
                                    </div>

                                @elseif(($diagnosisKualitas['totalOperator'] ?? 0) === 0)

                                    <div class="border border-slate-300 dark:border-slate-700 p-5">
                                        <p class="text-sm font-bold text-slate-700 dark:text-slate-300">
                                            Belum terdapat aspirasi operator yang dapat dianalisis.
                                        </p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                            Diagnosis hanya mencakup aspirasi dari {{ label_kelurahan() }}, {{ label_wilayah() }}, dan Pokir.
                                        </p>
                                    </div>

                                @else

                                    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                            BASIS ANALISIS:
                                            {{ number_format($diagnosisKualitas['totalOperator'], 0, ',', '.') }}
                                            ASPIRASI OPERATOR
                                        </p>
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400 italic">
                                            Sumber: {{ label_kelurahan() }}, {{ label_wilayah() }}, dan Pokir
                                        </p>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 border border-slate-300 dark:border-slate-700 divide-y md:divide-y-0 md:divide-x divide-slate-300 dark:divide-slate-700">

                                        {{-- INFORMASI MANFAAT --}}
                                        <div class="p-5">
                                            <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 dark:text-slate-400 mb-3 min-h-[30px] leading-[1.4]">
                                                Manfaat Belum Diuraikan
                                            </p>

                                            <div class="flex items-baseline gap-2">
                                                <span class="text-3xl font-black font-serif text-amber-700 dark:text-amber-400">
                                                    {{ number_format($diagnosisKualitas['manfaatKosong'], 0, ',', '.') }}
                                                </span>
                                                <span class="text-sm font-bold text-slate-500">
                                                    / {{ number_format($diagnosisKualitas['totalOperator'], 0, ',', '.') }}
                                                </span>
                                            </div>

                                            <p class="text-xl font-bold font-serif text-slate-900 dark:text-white mt-1">
                                                {{ number_format($diagnosisKualitas['pctManfaatKosong'], 1, ',', '.') }}%
                                            </p>

                                            <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 mt-3">
                                                <div class="h-2 bg-amber-500"
                                                    style="width: {{ min(100, max(0, $diagnosisKualitas['pctManfaatKosong'])) }}%">
                                                </div>
                                            </div>

                                            <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 mt-3">
                                                Aspirasi tanpa penjelasan manfaat yang diharapkan.
                                            </p>
                                        </div>

                                        {{-- INFORMASI KELOMPOK SASARAN --}}
                                        <div class="p-5">
                                            <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 dark:text-slate-400 mb-3 min-h-[30px] leading-[1.4]">
                                                Kelompok Sasaran Belum Diuraikan
                                            </p>

                                            <div class="flex items-baseline gap-2">
                                                <span class="text-3xl font-black font-serif text-amber-700 dark:text-amber-400">
                                                    {{ number_format($diagnosisKualitas['sasaranKosong'], 0, ',', '.') }}
                                                </span>
                                                <span class="text-sm font-bold text-slate-500">
                                                    / {{ number_format($diagnosisKualitas['totalOperator'], 0, ',', '.') }}
                                                </span>
                                            </div>

                                            <p class="text-xl font-bold font-serif text-slate-900 dark:text-white mt-1">
                                                {{ number_format($diagnosisKualitas['pctSasaranKosong'], 1, ',', '.') }}%
                                            </p>

                                            <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 mt-3">
                                                <div class="h-2 bg-amber-500"
                                                    style="width: {{ min(100, max(0, $diagnosisKualitas['pctSasaranKosong'])) }}%">
                                                </div>
                                            </div>

                                            <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 mt-3">
                                                Aspirasi tanpa penjelasan kelompok masyarakat penerima manfaat.
                                            </p>
                                        </div>

                                        {{-- INFORMASI VOLUME --}}
                                        <div class="p-5">
                                            <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 dark:text-slate-400 mb-3 min-h-[30px] leading-[1.4]">
                                                Volume Belum Lengkap
                                            </p>

                                            <div class="flex items-baseline gap-2">
                                                <span class="text-3xl font-black font-serif text-amber-700 dark:text-amber-400">
                                                    {{ number_format($diagnosisKualitas['volumeTidakLengkap'], 0, ',', '.') }}
                                                </span>
                                                <span class="text-sm font-bold text-slate-500">
                                                    / {{ number_format($diagnosisKualitas['totalOperator'], 0, ',', '.') }}
                                                </span>
                                            </div>

                                            <p class="text-xl font-bold font-serif text-slate-900 dark:text-white mt-1">
                                                {{ number_format($diagnosisKualitas['pctVolumeTidakLengkap'], 1, ',', '.') }}%
                                            </p>

                                            <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 mt-3">
                                                <div class="h-2 bg-amber-500"
                                                    style="width: {{ min(100, max(0, $diagnosisKualitas['pctVolumeTidakLengkap'])) }}%">
                                                </div>
                                            </div>

                                            <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 mt-3">
                                                Aspirasi tanpa informasi volume yang dapat digunakan.
                                            </p>
                                        </div>

                                    </div>

                                    <div class="mt-4 border-l-2 border-amber-500 pl-3">
                                        <p class="text-[10px] font-serif italic text-slate-500 dark:text-slate-400">
                                            Catatan metodologi: persentase dihitung terhadap seluruh aspirasi operator.
                                            Satu aspirasi dapat memiliki lebih dari satu kekurangan, sehingga ketiga
                                            kategori tidak boleh dijumlahkan sebagai total aspirasi bermasalah.
                                            Indikator ini menunjukkan kelengkapan informasi, bukan penilaian kelayakan aspirasi.
                                        </p>
                                    </div>

                                @endif
                            </div>

                            {{-- ================= CAKUPAN DAN SEBARAN KEWILAYAHAN ================= --}}
                            <div class="mb-4 border-b-2 border-slate-900 dark:border-slate-300 py-6">

                                <div class="mb-6">
                                    <p class="text-[10px] font-bold font-sans tracking-[0.2em] uppercase text-amber-700 dark:text-amber-400 mb-2">
                                        Pemerataan Wilayah
                                    </p>
                                    <h2 class="text-2xl md:text-3xl font-bold font-serif text-slate-900 dark:text-white mb-2">
                                        Cakupan dan Sebaran Usulan
                                    </h2>
                                    <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400">
                                        Mengukur sebaran usulan yang tercatat pada {{ label_kelurahan_lower() }} aktif dan konsentrasi usulan antarwilayah.
                                    </p>
                                </div>

                                {{-- ARSIP LAMA YANG BELUM MEMILIKI SNAPSHOT KEWILAYAHAN --}}
                                @if($isArsip && !$arsipKewilayahanLengkap)

                                    <div class="border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/20 p-5">
                                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">
                                            Data cakupan dan sebaran wilayah tidak tersedia dalam arsip versi ini.
                                        </p>
                                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                                            Arsip ini dibuat sebelum indikator kewilayahan tersedia.
                                            Data tidak digantikan dengan kondisi terbaru.
                                        </p>
                                    </div>

                                @elseif(($totalKelurahan ?? 0) === 0)

                                    <div class="border border-slate-300 dark:border-slate-700 p-5">
                                        <p class="text-sm font-bold text-slate-700 dark:text-slate-300">
                                            Belum tersedia data {{ label_kelurahan_lower() }} aktif untuk dianalisis.
                                        </p>
                                    </div>

                                @else

                                    {{-- RINGKASAN ANGKA --}}
                                    <div class="grid grid-cols-1 md:grid-cols-3 border border-slate-300 dark:border-slate-700 divide-y md:divide-y-0 md:divide-x divide-slate-300 dark:divide-slate-700">

                                        <div class="p-5">
                                            <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 dark:text-slate-400 mb-2">
                                                {{ label_kelurahan() }} Aktif
                                            </p>
                                            <p class="text-3xl font-black font-serif text-slate-900 dark:text-white">
                                                {{ number_format($totalKelurahan, 0, ',', '.') }}
                                            </p>
                                            <p class="text-xs text-slate-500 mt-1">
                                                Total wilayah dalam basis perhitungan.
                                            </p>
                                        </div>

                                        <div class="p-5">
                                            <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 dark:text-slate-400 mb-2">
                                                Memiliki Usulan
                                            </p>
                                            <p class="text-3xl font-black font-serif text-emerald-700 dark:text-emerald-400">
                                                {{ number_format($kelurahanDenganAspirasi, 0, ',', '.') }}
                                            </p>
                                            <p class="text-xs text-slate-500 mt-1">
                                                {{ number_format($persenCakupanKelurahan, 1, ',', '.') }}% dari {{ label_kelurahan_lower() }} aktif.
                                            </p>
                                        </div>

                                        <div class="p-5">
                                            <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 dark:text-slate-400 mb-2">
                                                Belum Memiliki Usulan
                                            </p>
                                            <p class="text-3xl font-black font-serif text-amber-700 dark:text-amber-400">
                                                {{ number_format($kelurahanTanpaAspirasi, 0, ',', '.') }}
                                            </p>
                                            <p class="text-xs text-slate-500 mt-1">
                                                {{ number_format(
                                                    $totalKelurahan > 0
                                                        ? ($kelurahanTanpaAspirasi / $totalKelurahan) * 100
                                                        : 0,
                                                    1, ',', '.'
                                                ) }}% dari {{ label_kelurahan_lower() }} aktif.
                                            </p>
                                        </div>

                                    </div>

                                    {{-- BAR CAKUPAN WILAYAH --}}
                                    <div class="mt-5">
                                        <div class="flex justify-between items-center mb-2">
                                            <p class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                                Cakupan wilayah yang memiliki usulan
                                            </p>
                                            <p class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                                {{ number_format($persenCakupanKelurahan, 1, ',', '.') }}%
                                            </p>
                                        </div>

                                        <div class="w-full h-3 flex bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                            <div
                                                class="h-3 bg-slate-900 dark:bg-white"
                                                style="width: {{ min(100, max(0, $persenCakupanKelurahan)) }}%">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- AUDIT KETERPETaan USULAN --}}
                                    <div class="mt-6 border border-slate-300 dark:border-slate-700 p-5">

                                        <div class="mb-4">
                                            <h3 class="text-sm font-bold font-serif text-slate-900 dark:text-white">
                                                Audit Keterpetaan Usulan
                                            </h3>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                                Memeriksa kelengkapan referensi wilayah pada setiap usulan.
                                            </p>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                                            {{-- PERSENTASE TERPETAKAN --}}
                                            <div>
                                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                    Keterpetaan
                                                </p>
                                                <p class="text-2xl font-black font-serif text-slate-900 dark:text-white">
                                                    {{ number_format($persenPemetaanWilayah, 1, ',', '.') }}%
                                                </p>
                                                <p class="text-xs text-slate-500 mt-1">
                                                    {{ number_format($usulanTerpetakanKelurahan, 0, ',', '.') }}
                                                    dari {{ number_format($totalUsulan, 0, ',', '.') }} usulan.
                                                </p>
                                            </div>

                                            {{-- TANPA WILAYAH --}}
                                            <div>
                                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                    Tanpa Wilayah
                                                </p>
                                                <p class="text-2xl font-black font-serif text-amber-700 dark:text-amber-400">
                                                    {{ number_format($usulanTanpaWilayah, 0, ',', '.') }}
                                                </p>
                                                <p class="text-xs text-slate-500 mt-1">
                                                    Tidak memiliki referensi id_wilayah.
                                                </p>
                                            </div>

                                            {{-- WILAYAH TIDAK VALID --}}
                                            <div>
                                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                    Wilayah Tidak Valid
                                                </p>
                                                <p class="text-2xl font-black font-serif text-amber-700 dark:text-amber-400">
                                                    {{ number_format($usulanWilayahTidakValid, 0, ',', '.') }}
                                                </p>
                                                <p class="text-xs text-slate-500 mt-1">
                                                    Referensi bukan {{ label_kelurahan_lower() }} aktif pada tenant ini.
                                                </p>
                                            </div>

                                            {{-- TERPETAKAN --}}
                                            <div>
                                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                    Berhasil Dipetakan
                                                </p>
                                                <p class="text-2xl font-black font-serif text-emerald-700 dark:text-emerald-400">
                                                    {{ number_format($usulanTerpetakanKelurahan, 0, ',', '.') }}
                                                </p>
                                                <p class="text-xs text-slate-500 mt-1">
                                                    Terhubung dengan {{ label_kelurahan_lower() }} aktif.
                                                </p>
                                            </div>

                                        </div>

                                        <div class="mt-4 border-l-2 border-amber-500 pl-3">
                                            <p class="text-[10px] italic text-slate-500 dark:text-slate-400">
                                                Catatan metodologi: kategori tanpa wilayah dan wilayah tidak valid
                                                merupakan usulan yang belum berhasil dipetakan.
                                                Persentase keterpetaan mengukur kelengkapan pencatatan lokasi,
                                                bukan pemerataan kebutuhan maupun alokasi pembangunan.
                                            </p>
                                        </div>

                                        {{-- REKONSILIASI KETERPETAAN --}}
                                        <div class="mt-5 border-t border-slate-300 dark:border-slate-700 pt-5">

                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                                                {{-- USULAN BELUM TERPETAKAN --}}
                                                <div>
                                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                        Total Belum Terpetakan
                                                    </p>

                                                    <div class="flex items-baseline gap-2">
                                                        <span class="text-2xl font-black font-serif text-amber-700 dark:text-amber-400">
                                                            {{ number_format($usulanBelumTerpetakan, 0, ',', '.') }}
                                                        </span>
                                                        <span class="text-sm font-bold text-slate-500">
                                                            ({{ number_format($persenBelumTerpetakan, 1, ',', '.') }}%)
                                                        </span>
                                                    </div>

                                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">
                                                        Gabungan usulan tanpa wilayah dan usulan dengan referensi wilayah tidak valid.
                                                    </p>
                                                </div>

                                                {{-- STATUS REKONSILIASI --}}
                                                <div>
                                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                        Hasil Rekonsiliasi
                                                    </p>

                                                    @if((int) $selisihRekonsiliasiPemetaan === 0)
                                                        <p class="text-lg font-bold text-emerald-700 dark:text-emerald-400">
                                                            <span class="inline-flex items-center gap-2">
                                                                <span>✓</span>
                                                                Seluruh usulan terhitung
                                                            </span>
                                                        </p>
                                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">
                                                            Tidak ditemukan selisih antara total usulan dan seluruh kategori keterpetaan.
                                                        </p>
                                                    @else
                                                        <p class="text-lg font-bold text-red-700 dark:text-red-400">
                                                            Perlu Pemeriksaan
                                                        </p>
                                                        <p class="text-xs text-red-600 dark:text-red-400 mt-2">
                                                            Terdapat selisih
                                                            {{ number_format($selisihRekonsiliasiPemetaan, 0, ',', '.') }}
                                                            usulan dalam perhitungan keterpetaan.
                                                        </p>
                                                    @endif
                                                </div>

                                            </div>

                                            <div class="mt-4 bg-slate-50 dark:bg-slate-800/50 p-3">
                                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                    Formula Rekonsiliasi
                                                </p>

                                                <p class="text-xs font-mono text-slate-700 dark:text-slate-300">
                                                    {{ number_format($totalUsulan, 0, ',', '.') }}
                                                    =
                                                    {{ number_format($usulanTerpetakanKelurahan, 0, ',', '.') }}
                                                    +
                                                    {{ number_format($usulanTanpaWilayah, 0, ',', '.') }}
                                                    +
                                                    {{ number_format($usulanWilayahTidakValid, 0, ',', '.') }}
                                                </p>

                                                <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-2">
                                                    Total usulan = Terpetakan + Tanpa Wilayah + Wilayah Tidak Valid.
                                                    Selisih ideal adalah 0.
                                                </p>
                                            </div>

                                        </div>

                                    </div>

                                    {{-- DISTRIBUSI TOP KELURAHAN DAN KECAMATAN --}}
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">

                                        <div>
                                            <h3 class="text-sm font-bold font-serif text-slate-900 dark:text-white border-b border-slate-300 dark:border-slate-700 pb-2 mb-4">
                                                {{ label_kelurahan() }} dengan Usulan Terbanyak
                                            </h3>

                                            @if(!empty($topKelurahan))
                                                <ol class="space-y-3">
                                                    @foreach($topKelurahan as $index => $kel)
                                                        <li class="flex items-center justify-between gap-3">
                                                            <div class="flex items-center gap-3 min-w-0">
                                                                <span class="text-lg font-black font-serif text-slate-300 dark:text-slate-600">
                                                                    {{ $index + 1 }}
                                                                </span>
                                                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200 truncate">
                                                                    {{ $kel['nama'] }}
                                                                </span>
                                                            </div>
                                                            <span class="text-sm font-bold text-slate-900 dark:text-white whitespace-nowrap">
                                                                {{ number_format($kel['total'], 0, ',', '.') }} usulan
                                                            </span>
                                                        </li>
                                                    @endforeach
                                                </ol>
                                            @else
                                                <p class="text-xs italic text-slate-500">
                                                    Belum terdapat usulan pada {{ label_kelurahan_lower() }} aktif.
                                                </p>
                                            @endif
                                        </div>

                                        <div>
                                            <h3 class="text-sm font-bold font-serif text-slate-900 dark:text-white border-b border-slate-300 dark:border-slate-700 pb-2 mb-4">
                                                Sebaran Menurut {{ label_wilayah() }}
                                            </h3>

                                            @if(!empty($topKecamatan))
                                                <ol class="space-y-3">
                                                    @foreach($topKecamatan as $index => $kec)
                                                        <li class="flex items-center justify-between gap-3">
                                                            <div class="flex items-center gap-3 min-w-0">
                                                                <span class="text-lg font-black font-serif text-slate-300 dark:text-slate-600">
                                                                    {{ $index + 1 }}
                                                                </span>
                                                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200 truncate">
                                                                    {{ $kec['nama'] }}
                                                                </span>
                                                            </div>
                                                            <span class="text-sm font-bold text-slate-900 dark:text-white whitespace-nowrap">
                                                                {{ number_format($kec['total'], 0, ',', '.') }} usulan
                                                            </span>
                                                        </li>
                                                    @endforeach
                                                </ol>
                                            @else
                                                <p class="text-xs italic text-slate-500">
                                                    Belum terdapat data sebaran pada tingkat {{ label_wilayah_lower() }}.
                                                </p>
                                            @endif
                                        </div>

                                    </div>

                                    {{-- DAFTAR KELURAHAN TANPA USULAN --}}
                                    <div class="mt-8 border-t border-slate-300 dark:border-slate-700 pt-6">

                                        <div class="mb-4">
                                            <h3 class="text-sm font-bold font-serif text-slate-900 dark:text-white">
                                                {{ label_kelurahan() }} Belum Memiliki Usulan
                                            </h3>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                                Daftar {{ label_kelurahan_lower() }} aktif yang belum memiliki usulan tercatat pada tahun berjalan.
                                            </p>
                                        </div>

                                        @if(!empty($daftarKelurahanTanpaUsulan))
                                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                                @foreach($daftarKelurahanTanpaUsulan as $namaKelurahan)
                                                    <div class="flex items-center gap-2 border border-slate-200 dark:border-slate-700 px-3 py-2">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">
                                                            {{ $namaKelurahan }}
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/20 p-4">
                                                <p class="text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                                                    Seluruh {{ label_kelurahan_lower() }} aktif telah memiliki minimal satu usulan tercatat.
                                                </p>
                                            </div>
                                        @endif

                                        <p class="text-[10px] italic text-slate-500 dark:text-slate-400 mt-3">
                                            Tidak adanya usulan tercatat tidak otomatis berarti wilayah tersebut tidak memiliki kebutuhan pembangunan.
                                        </p>

                                    </div>

                                    {{-- ANALISIS KONSENTRASI USULAN --}}
                                    <div class="mt-9 border-t border-slate-300 dark:border-slate-700 pt-6">

                                        <div class="mb-5">
                                            <h3 class="text-lg font-bold font-serif text-slate-900 dark:text-white">
                                                Tingkat Konsentrasi Usulan
                                            </h3>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                                Proporsi usulan yang terkumpul pada {{ label_kelurahan_lower() }} dengan jumlah usulan tertinggi.
                                            </p>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                                            {{-- TOP 1 --}}
                                            <div class="border border-slate-300 dark:border-slate-700 p-4">
                                                <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 mb-2">
                                                    Konsentrasi Top 1
                                                </p>
                                                <p class="text-3xl font-black font-serif text-slate-900 dark:text-white">
                                                    {{ number_format($persenTop1Kelurahan, 1, ',', '.') }}%
                                                </p>
                                                <p class="text-xs text-slate-500 mt-1">
                                                    {{ number_format($totalUsulanTop1Kelurahan, 0, ',', '.') }}
                                                    usulan pada 1 {{ label_kelurahan_lower() }} teratas.
                                                </p>
                                                <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 mt-3">
                                                    <div
                                                        class="h-2 bg-slate-900 dark:bg-white"
                                                        style="width: {{ min(100, max(0, $persenTop1Kelurahan)) }}%">
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- TOP 3 --}}
                                            <div class="border border-slate-300 dark:border-slate-700 p-4">
                                                <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 mb-2">
                                                    Konsentrasi Top 3
                                                </p>
                                                <p class="text-3xl font-black font-serif text-slate-900 dark:text-white">
                                                    {{ number_format($persenTop3Kelurahan, 1, ',', '.') }}%
                                                </p>
                                                <p class="text-xs text-slate-500 mt-1">
                                                    {{ number_format($totalUsulanTop3Kelurahan, 0, ',', '.') }}
                                                    usulan pada 3 {{ label_kelurahan_lower() }} teratas.
                                                </p>
                                                <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 mt-3">
                                                    <div
                                                        class="h-2 bg-slate-900 dark:bg-white"
                                                        style="width: {{ min(100, max(0, $persenTop3Kelurahan)) }}%">
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- TOP 5 --}}
                                            <div class="border border-slate-300 dark:border-slate-700 p-4">
                                                <p class="text-[10px] font-bold tracking-widest uppercase text-slate-500 mb-2">
                                                    Konsentrasi Top 5
                                                </p>
                                                <p class="text-3xl font-black font-serif text-slate-900 dark:text-white">
                                                    {{ number_format($persenTop5Kelurahan, 1, ',', '.') }}%
                                                </p>
                                                <p class="text-xs text-slate-500 mt-1">
                                                    {{ number_format($totalUsulanTop5Kelurahan, 0, ',', '.') }}
                                                    usulan pada 5 {{ label_kelurahan_lower() }} teratas.
                                                </p>
                                                <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 mt-3">
                                                    <div
                                                        class="h-2 bg-slate-900 dark:bg-white"
                                                        style="width: {{ min(100, max(0, $persenTop5Kelurahan)) }}%">
                                                    </div>
                                                </div>
                                            </div>

                                        </div>

                                        <p class="text-[10px] font-serif italic text-slate-500 dark:text-slate-400 mt-4">
                                            Persentase dihitung terhadap seluruh usulan pada tahun berjalan. Konsentrasi tinggi menunjukkan penumpukan pencatatan usulan pada sejumlah kecil {{ label_kelurahan_lower() }}, tetapi tidak dengan sendirinya membuktikan ketimpangan kebutuhan atau ketidakadilan alokasi pembangunan.
                                        </p>
                                    </div>

                                    <div class="mt-6 border-l-2 border-amber-500 pl-3">
                                        <p class="text-[10px] font-serif italic text-slate-500 dark:text-slate-400">
                                            Catatan metodologi: cakupan dihitung berdasarkan jumlah {{ label_kelurahan_lower() }} aktif yang memiliki minimal satu usulan. Seluruh sumber usulan diperhitungkan. Indikator ini menggambarkan sebaran geografis usulan, bukan tingkat partisipasi penduduk karena belum menggunakan denominator jumlah penduduk
                                            atau rumah tangga.
                                        </p>
                                    </div>

                                @endif
                            </div>

                            {{-- ================= KOMPOSISI SUMBER USULAN ================= --}}
                            <div class="mb-4 border-b-2 border-slate-900 dark:border-slate-300 py-6">

                                <div class="mb-6">
                                    <p class="text-[10px] font-bold font-sans tracking-[0.2em] uppercase text-amber-700 dark:text-amber-400 mb-2">
                                        Asal Aspirasi
                                    </p>
                                    <h2 class="text-2xl md:text-3xl font-bold font-serif text-slate-900 dark:text-white mb-2">
                                        Komposisi Sumber Usulan
                                    </h2>
                                    <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400">
                                        Mengidentifikasi sumber yang membentuk jumlah usulan dan
                                        komposisi sumber pada {{ label_kelurahan_lower() }} dengan volume usulan tertinggi.
                                    </p>
                                </div>

                                {{-- ARSIP LAMA TANPA SNAPSHOT KOMPOSISI SUMBER --}}
                                @if($isArsip && !($arsipSumberLengkap ?? false))

                                    <div class="border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/20 p-5">
                                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">
                                            Data komposisi sumber usulan tidak tersedia dalam arsip versi ini.
                                        </p>
                                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                                            Arsip dibuat sebelum analisis komposisi sumber tersedia.
                                            Data tidak digantikan dengan kondisi terbaru.
                                        </p>
                                    </div>

                                @else

                                    {{-- KOMPOSISI SELURUH USULAN --}}
                                    <div class="border border-slate-300 dark:border-slate-700 p-5">

                                        <h3 class="text-sm font-bold font-serif text-slate-900 dark:text-white mb-5">
                                            Komposisi Seluruh Usulan
                                        </h3>

                                        @if(!empty($komposisiSumberUsulan))

                                            <div class="space-y-5">

                                                @foreach($komposisiSumberUsulan as $sumber)
                                                    <div>
                                                        <div class="flex justify-between items-center gap-3 mb-2">
                                                            <div class="min-w-0">
                                                                @php
                                                                    $labelSumber = match ($sumber['sumber']) {
                                                                        'KELURAHAN' => label_kelurahan_upper(),
                                                                        'KECAMATAN' => label_wilayah_upper(),
                                                                        default => str_replace('_', ' ', $sumber['sumber']),
                                                                    };
                                                                @endphp

                                                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                                                    {{ $labelSumber }}
                                                                </p>
                                                            </div>

                                                            <div class="text-right whitespace-nowrap">
                                                                <span class="text-sm font-black text-slate-900 dark:text-white">
                                                                    {{ number_format($sumber['total'], 0, ',', '.') }}
                                                                </span>
                                                                <span class="text-xs text-slate-500 ml-1">
                                                                    ({{ number_format($sumber['persen'], 1, ',', '.') }}%)
                                                                </span>
                                                            </div>
                                                        </div>

                                                        <div class="w-full h-3 bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                                            <div
                                                                class="h-3 bg-slate-900 dark:bg-white"
                                                                style="width: {{ min(100, max(0, $sumber['persen'])) }}%">
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach

                                            </div>

                                            <div class="mt-6 pt-4 border-t border-slate-300 dark:border-slate-700 flex justify-between items-center">
                                                <p class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                                    Total seluruh sumber
                                                </p>
                                                <p class="text-sm font-black text-slate-900 dark:text-white">
                                                    {{ number_format(array_sum(array_column($komposisiSumberUsulan, 'total')), 0, ',', '.') }}
                                                    usulan
                                                </p>
                                            </div>

                                            {{-- REKONSILIASI KOMPOSISI SUMBER --}}
                                            <div class="mt-5 border-t border-slate-300 dark:border-slate-700 pt-5">

                                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-4">
                                                    Audit Rekonsiliasi Sumber Usulan
                                                </h4>

                                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                                                    {{-- TOTAL SUMBER --}}
                                                    <div>
                                                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                            Total Menurut Sumber
                                                        </p>
                                                        <p class="text-2xl font-black font-serif text-slate-900 dark:text-white">
                                                            {{ number_format($totalSumberTercatat, 0, ',', '.') }}
                                                        </p>
                                                        <p class="text-xs text-slate-500 mt-1">
                                                            Jumlah seluruh kategori sumber.
                                                        </p>
                                                    </div>

                                                    {{-- SUMBER TERKLASIFIKASI --}}
                                                    <div>
                                                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                            Sumber Terklasifikasi
                                                        </p>
                                                        <p class="text-2xl font-black font-serif text-slate-900 dark:text-white">
                                                            {{ number_format($persenSumberTerklasifikasi, 1, ',', '.') }}%
                                                        </p>
                                                        <p class="text-xs text-slate-500 mt-1">
                                                            {{ number_format($totalSumberTerklasifikasi, 0, ',', '.') }}
                                                            dari {{ number_format($totalUsulan, 0, ',', '.') }} usulan.
                                                        </p>
                                                    </div>

                                                    {{-- SELISIH --}}
                                                    <div>
                                                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                            Selisih Rekonsiliasi
                                                        </p>

                                                        @if($statusRekonsiliasiSumber === 'SESUAI')
                                                            <p class="text-2xl font-black font-serif text-emerald-700 dark:text-emerald-400">
                                                                0
                                                            </p>
                                                            <p class="text-xs font-bold text-emerald-700 dark:text-emerald-400 mt-1">
                                                                Seluruh usulan terhitung
                                                            </p>
                                                        @else
                                                            <p class="text-2xl font-black font-serif text-red-700 dark:text-red-400">
                                                                {{ number_format($selisihRekonsiliasiSumber, 0, ',', '.') }}
                                                            </p>
                                                            <p class="text-xs font-bold text-red-700 dark:text-red-400 mt-1">
                                                                Perlu pemeriksaan
                                                            </p>
                                                        @endif
                                                    </div>

                                                </div>

                                                <div class="mt-4 bg-slate-50 dark:bg-slate-800/50 p-3">
                                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                                        Formula Rekonsiliasi
                                                    </p>

                                                    <p class="text-xs font-mono text-slate-700 dark:text-slate-300">
                                                        {{ number_format($totalUsulan, 0, ',', '.') }}
                                                        =
                                                        {{ number_format($totalSumberTercatat, 0, ',', '.') }}
                                                        (Selisih:
                                                        {{ number_format($selisihRekonsiliasiSumber, 0, ',', '.') }})
                                                    </p>

                                                    <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-2">
                                                        Total usulan harus sama dengan jumlah seluruh kategori sumber,
                                                        termasuk kategori tidak terklasifikasi. Selisih ideal adalah nol.
                                                    </p>
                                                </div>

                                            </div>

                                        @else

                                            <p class="text-xs italic text-slate-500">
                                                Belum tersedia data komposisi sumber usulan.
                                            </p>

                                        @endif

                                    </div>

                                    {{-- KOMPOSISI SUMBER PADA TOP KELURAHAN --}}
                                    <div class="mt-8">

                                        <h3 class="text-sm font-bold font-serif text-slate-900 dark:text-white border-b border-slate-300 dark:border-slate-700 pb-2 mb-5">
                                            Komposisi Sumber pada {{ label_kelurahan() }} dengan Usulan Terbanyak
                                        </h3>

                                        @if(!empty($komposisiSumberTopKelurahan))

                                            <div class="space-y-6">

                                                @foreach($komposisiSumberTopKelurahan as $kelurahan)
                                                    <div class="border border-slate-300 dark:border-slate-700 p-4">

                                                        <div class="flex justify-between items-center gap-3 mb-4">
                                                            <p class="text-sm font-bold text-slate-900 dark:text-white">
                                                                {{ $kelurahan['nama'] }}
                                                            </p>

                                                            <p class="text-xs font-bold text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                                                {{ number_format($kelurahan['total'], 0, ',', '.') }} usulan
                                                            </p>
                                                        </div>

                                                        <div class="space-y-3">

                                                            @foreach($kelurahan['komposisi'] as $sumber)
                                                                <div>
                                                                    <div class="flex justify-between items-center gap-3 mb-1">
                                                                        @php
                                                                            $labelSumber = match ($sumber['sumber']) {
                                                                                'KELURAHAN' => label_kelurahan_upper(),
                                                                                'KECAMATAN' => label_wilayah_upper(),
                                                                                default => str_replace('_', ' ', $sumber['sumber']),
                                                                            };
                                                                        @endphp

                                                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                                                            {{ $labelSumber }}
                                                                        </p>

                                                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                                                            {{ number_format($sumber['total'], 0, ',', '.') }}
                                                                            ({{ number_format($sumber['persen'], 1, ',', '.') }}%)
                                                                        </p>
                                                                    </div>

                                                                    <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                                                        <div
                                                                            class="h-2 bg-slate-900 dark:bg-white"
                                                                            style="width: {{ min(100, max(0, $sumber['persen'])) }}%">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endforeach

                                                        </div>

                                                        {{-- AUDIT KONSISTENSI SUMBER PER KELURAHAN --}}
                                                        @if(!$isArsip || ($arsipAuditSumberKelurahanLengkap ?? false))
                                                            <div class="mt-5 border-t border-slate-300 dark:border-slate-700 pt-4">

                                                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-3">
                                                                    Audit Konsistensi Komposisi Sumber
                                                                </p>

                                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                                                                    <div>
                                                                        <p class="text-[10px] text-slate-500 mb-1">
                                                                            Total Menurut Wilayah
                                                                        </p>
                                                                        <p class="text-lg font-black text-slate-900 dark:text-white">
                                                                            {{ number_format($kelurahan['totalMenurutWilayah'], 0, ',', '.') }}
                                                                        </p>
                                                                    </div>

                                                                    <div>
                                                                        <p class="text-[10px] text-slate-500 mb-1">
                                                                            Total Menurut Sumber
                                                                        </p>
                                                                        <p class="text-lg font-black text-slate-900 dark:text-white">
                                                                            {{ number_format($kelurahan['total'], 0, ',', '.') }}
                                                                        </p>
                                                                    </div>

                                                                    <div>
                                                                        <p class="text-[10px] text-slate-500 mb-1">
                                                                            Selisih
                                                                        </p>

                                                                        @if($kelurahan['statusRekonsiliasi'] === 'SESUAI')
                                                                            <p class="text-lg font-black text-emerald-700 dark:text-emerald-400">
                                                                                0
                                                                            </p>
                                                                            <p class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400">
                                                                                SESUAI
                                                                            </p>
                                                                        @else
                                                                            <p class="text-lg font-black text-red-700 dark:text-red-400">
                                                                                {{ number_format($kelurahan['selisihRekonsiliasi'], 0, ',', '.') }}
                                                                            </p>
                                                                            <p class="text-[10px] font-bold text-red-700 dark:text-red-400">
                                                                                PERLU PEMERIKSAAN
                                                                            </p>
                                                                        @endif
                                                                    </div>

                                                                </div>

                                                                <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-3">
                                                                    Total menurut wilayah harus sama dengan penjumlahan seluruh kategori sumber.
                                                                    Selisih ideal adalah nol.
                                                                </p>

                                                            </div>
                                                        @else
                                                            <div class="mt-5 border-t border-amber-300 dark:border-amber-700 pt-4">
                                                                <p class="text-xs font-bold text-amber-700 dark:text-amber-400">
                                                                    Audit konsistensi belum tersedia dalam arsip versi ini.
                                                                </p>
                                                                <p class="text-[10px] text-amber-600 dark:text-amber-500 mt-1">
                                                                    Arsip dibuat sebelum pemeriksaan konsistensi komposisi sumber per {{ label_kelurahan_lower() }} diterapkan. Data arsip tidak digantikan dengan kondisi terbaru.
                                                                </p>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach

                                            </div>

                                        @else

                                            <p class="text-xs italic text-slate-500">
                                                Belum tersedia data {{ label_kelurahan_lower() }} yang dapat dianalisis.
                                            </p>

                                        @endif

                                    </div>

                                    {{-- CATATAN METODOLOGI --}}
                                    <div class="mt-6 border-l-2 border-amber-500 pl-3">
                                        <p class="text-[10px] font-serif italic text-slate-500 dark:text-slate-400">
                                            Catatan metodologi: komposisi dihitung berdasarkan jumlah usulan yang tercatat menurut sumbernya, bukan jumlah warga unik yang berpartisipasi. Usulan tanpa pemetaan wilayah tetap masuk dalam komposisi keseluruhan, tetapi tidak masuk dalam rincian komposisi per {{ label_kelurahan_lower() }}. Kategori tidak terklasifikasi menampung sumber kosong atau nilai di luar kategori resmi.
                                        </p>
                                    </div>

                                @endif

                            </div>

                            {{-- ================= KLASIFIKASI KEWENANGAN DAN STATUS KHUSUS ================= --}}
                            <div class="mb-8 border-b-2 border-slate-900 dark:border-slate-300 py-6">

                                <div class="mb-6">
                                    <p class="text-[10px] font-bold font-sans tracking-[0.2em] uppercase text-amber-700 dark:text-amber-400 mb-2">
                                        Audit Kewenangan
                                    </p>

                                    <h2 class="text-2xl md:text-3xl font-bold font-serif text-slate-900 dark:text-white mb-2">
                                        Klasifikasi Kewenangan dan Status Khusus
                                    </h2>

                                    <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400">
                                        Mengelompokkan usulan berdasarkan keputusan kewenangan terakhir
                                        yang tercatat, bukan semata-mata berdasarkan status proses.
                                    </p>
                                </div>

                                @if($isArsip)

                                    <div class="border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/20 p-5">
                                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">
                                            Klasifikasi Kewenangan dan Status Khusus belum tersedia dalam arsip ini.
                                        </p>
                                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                                            Arsip dibuat sebelum agregasi berdasarkan keputusan kewenangan
                                            terakhir diterapkan. Data arsip tidak digantikan dengan
                                            hasil perhitungan terbaru.
                                        </p>
                                    </div>

                                @else

                                    @php
                                        $kelompokKewenangan = [
                                            'KELURAHAN' => label_kelurahan(),
                                            'KECAMATAN' => label_wilayah(),
                                            'SKPD' => 'SKPD',
                                            'KOTA' => label_wilayah_induk(),
                                            'DITUNDA' => 'Ditunda Siklus Berikutnya',
                                            'BELUM' => 'Belum Terklasifikasi',
                                        ];

                                        $dataKewenangan = $ringkasanKewenanganSubstantif ?? [];

                                        $totalJumlahKewenangan = collect($dataKewenangan)->sum('jumlah');
                                        $totalEstimasiKewenangan = collect($dataKewenangan)->sum('estimasi');
                                        $totalPembiayaanKewenangan = collect($dataKewenangan)->sum('pembiayaan');
                                    @endphp

                                    <div class="overflow-x-auto border border-slate-300 dark:border-slate-700">
                                        <table class="w-full text-left text-xs">

                                            <thead class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                <tr>
                                                    <th class="px-4 py-3 font-bold">Kewenangan</th>
                                                    <th class="px-4 py-3 text-right font-bold">Jumlah Usulan</th>
                                                    <th class="px-4 py-3 text-right font-bold">Estimasi Anggaran</th>
                                                    <th class="px-4 py-3 text-right font-bold">Alokasi Anggaran</th>
                                                </tr>
                                            </thead>

                                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">

                                                @foreach($kelompokKewenangan as $kode => $nama)
                                                    @php
                                                        $baris = $dataKewenangan[$kode] ?? [
                                                            'jumlah' => 0,
                                                            'estimasi' => 0,
                                                            'pembiayaan' => 0,
                                                        ];
                                                    @endphp

                                                    <tr>
                                                        <td class="px-4 py-3 font-bold text-slate-900 dark:text-white">
                                                            {{ $nama }}
                                                        </td>

                                                        <td class="px-4 py-3 text-right tabular-nums">
                                                            {{ number_format($baris['jumlah'], 0, ',', '.') }}
                                                        </td>

                                                        <td class="px-4 py-3 text-right tabular-nums">
                                                            Rp {{ number_format($baris['estimasi'], 0, ',', '.') }}
                                                        </td>

                                                        <td class="px-4 py-3 text-right tabular-nums">
                                                            Rp {{ number_format($baris['pembiayaan'], 0, ',', '.') }}
                                                        </td>
                                                    </tr>
                                                @endforeach

                                            </tbody>

                                            <tfoot class="bg-slate-100 dark:bg-slate-800 font-black text-slate-900 dark:text-white">
                                                <tr>
                                                    <td class="px-4 py-3">Total</td>
                                                    <td class="px-4 py-3 text-right tabular-nums">
                                                        {{ number_format($totalJumlahKewenangan, 0, ',', '.') }}
                                                    </td>
                                                    <td class="px-4 py-3 text-right tabular-nums">
                                                        Rp {{ number_format($totalEstimasiKewenangan, 0, ',', '.') }}
                                                    </td>
                                                    <td class="px-4 py-3 text-right tabular-nums">
                                                        Rp {{ number_format($totalPembiayaanKewenangan, 0, ',', '.') }}
                                                    </td>
                                                </tr>
                                            </tfoot>

                                        </table>
                                    </div>

                                    <div class="mt-4 border-l-2 border-amber-500 pl-3">
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400 italic">
                                            Klasifikasi didasarkan pada keputusan kewenangan terakhir yang tercatat. Status Pembahasan Kota dan Ditunda Siklus Berikutnya menjadi kelompok khusus. Status proses lainnya tidak otomatis menentukan kewenangan. Alokasi Anggaran tercatat bukan bukti alokasi APBD/DPA atau realisasi anggaran.
                                        </p>
                                    </div>

                                    @if($totalJumlahKewenangan != ($totalUsulan ?? 0))
                                        <div class="mt-4 border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/20 p-4">
                                            <p class="text-xs font-bold text-amber-800 dark:text-amber-300">
                                                Perhatian: jumlah klasifikasi berbeda dari total usulan.
                                            </p>
                                            <p class="text-[10px] text-amber-700 dark:text-amber-400 mt-1">
                                                Perlu pemeriksaan terhadap cakupan data dan konsistensi agregasi.
                                            </p>
                                        </div>
                                    @endif

                                @endif

                            </div>

                            {{-- ================= AUDIT REKONSILIASI KPI ================= --}}
                            <div class="mb-4 border-b-2 border-slate-900 dark:border-slate-300 py-6">

                                <div class="mb-6">
                                    <p class="text-[10px] font-bold font-sans tracking-[0.2em] uppercase text-amber-700 dark:text-amber-400 mb-2">
                                        Audit Konsistensi Data
                                    </p>
                                    <h2 class="text-2xl md:text-3xl font-bold font-serif text-slate-900 dark:text-white mb-2">
                                        Audit Rekonsiliasi Klasifikasi
                                    </h2>
                                    <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400">
                                        Memeriksa apakah pembagian usulan berdasarkan status telah
                                        konsisten dengan jumlah usulan, estimasi anggaran, dan alokasi anggaran.
                                    </p>
                                </div>

                                @if($isArsip && !($arsipRekonsiliasiKpiLengkap ?? false))

                                    <div class="border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/20 p-5">
                                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">
                                            Audit rekonsiliasi KPI belum tersedia dalam arsip versi ini.
                                        </p>
                                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                                            Arsip dibuat sebelum pemeriksaan rekonsiliasi KPI diterapkan.
                                            Data arsip tidak digantikan dengan hasil perhitungan terbaru.
                                        </p>
                                    </div>

                                @else

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                                        {{-- AUDIT JUMLAH USULAN --}}
                                        <div class="border border-slate-300 dark:border-slate-700 p-5">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-3">
                                                Rekonsiliasi Jumlah Usulan
                                            </p>

                                            <p class="text-2xl font-black font-serif text-slate-900 dark:text-white">
                                                {{ number_format($totalCountTerklasifikasi, 0, ',', '.') }}
                                            </p>

                                            <p class="text-xs text-slate-500 mt-1">
                                                Dari total {{ number_format($totalUsulan, 0, ',', '.') }} usulan.
                                            </p>

                                            <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700">
                                                <p class="text-[10px] uppercase font-bold text-slate-500">
                                                    Selisih
                                                </p>
                                                <p class="text-lg font-black {{ $statusRekonsiliasiJumlah === 'SESUAI' ? 'text-emerald-600' : 'text-red-600' }}">
                                                    {{ number_format($selisihRekonsiliasiJumlah, 0, ',', '.') }}
                                                </p>
                                                <span class="text-[10px] font-bold {{ $statusRekonsiliasiJumlah === 'SESUAI' ? 'text-emerald-600' : 'text-red-600' }}">
                                                    {{ $statusRekonsiliasiJumlah }}
                                                </span>
                                            </div>
                                        </div>

                                        {{-- AUDIT ESTIMASI --}}
                                        <div class="border border-slate-300 dark:border-slate-700 p-5">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-3">
                                                Rekonsiliasi Estimasi Anggaran
                                            </p>

                                            <p class="text-xl font-black font-serif text-slate-900 dark:text-white break-words">
                                                Rp {{ number_format($totalEstimasiTerklasifikasi, 0, ',', '.') }}
                                            </p>

                                            <p class="text-xs text-slate-500 mt-1">
                                                Total estimasi anggaran: Rp {{ number_format($totalEstimasiWarga, 0, ',', '.') }}
                                            </p>

                                            <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700">
                                                <p class="text-[10px] uppercase font-bold text-slate-500">
                                                    Selisih
                                                </p>
                                                <p class="text-lg font-black {{ $statusRekonsiliasiEstimasi === 'SESUAI' ? 'text-emerald-600' : 'text-red-600' }}">
                                                    Rp {{ number_format($selisihRekonsiliasiEstimasi, 0, ',', '.') }}
                                                </p>
                                                <span class="text-[10px] font-bold {{ $statusRekonsiliasiEstimasi === 'SESUAI' ? 'text-emerald-600' : 'text-red-600' }}">
                                                    {{ $statusRekonsiliasiEstimasi }}
                                                </span>
                                            </div>
                                        </div>

                                        {{-- AUDIT ALOKASI ANGGARAN --}}
                                        <div class="border border-slate-300 dark:border-slate-700 p-5">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-3">
                                                Rekonsiliasi Alokasi Anggaran
                                            </p>

                                            <p class="text-xl font-black font-serif text-slate-900 dark:text-white break-words">
                                                Rp {{ number_format($totalPaguTerklasifikasi, 0, ',', '.') }}
                                            </p>

                                            <p class="text-xs text-slate-500 mt-1">
                                                Total tercatat: Rp {{ number_format($totalPaguDisetujui, 0, ',', '.') }}
                                            </p>

                                            <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700">
                                                <p class="text-[10px] uppercase font-bold text-slate-500">
                                                    Selisih
                                                </p>
                                                <p class="text-lg font-black {{ $statusRekonsiliasiPagu === 'SESUAI' ? 'text-emerald-600' : 'text-red-600' }}">
                                                    Rp {{ number_format($selisihRekonsiliasiPagu, 0, ',', '.') }}
                                                </p>
                                                <span class="text-[10px] font-bold {{ $statusRekonsiliasiPagu === 'SESUAI' ? 'text-emerald-600' : 'text-red-600' }}">
                                                    {{ $statusRekonsiliasiPagu }}
                                                </span>
                                            </div>
                                        </div>

                                    </div>

                                    {{-- RINCIAN KELOMPOK --}}
                                    <div class="mt-6 border border-slate-300 dark:border-slate-700 p-5">

                                        <h3 class="text-sm font-bold font-serif text-slate-900 dark:text-white mb-4">
                                            Dasar Perhitungan Rekonsiliasi
                                        </h3>

                                        <div class="overflow-x-auto">
                                            <table class="w-full text-xs">
                                                <thead>
                                                    <tr class="border-b border-slate-300 dark:border-slate-700 text-left">
                                                        <th class="py-2 pr-3">Kelompok Klasifikasi</th>
                                                        <th class="py-2 px-3 text-right">Jumlah Usulan</th>
                                                        <th class="py-2 px-3 text-right">Estimasi Anggaran</th>
                                                        <th class="py-2 pl-3 text-right">Alokasi Anggaran</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="text-slate-700 dark:text-slate-300">
                                                    <tr class="border-b border-slate-200 dark:border-slate-800">
                                                        <td class="py-3 pr-3 font-bold">{{ label_kelurahan() }}</td>
                                                        <td class="py-3 px-3 text-right">{{ number_format($countKel, 0, ',', '.') }}</td>
                                                        <td class="py-3 px-3 text-right">Rp {{ number_format($estKel, 0, ',', '.') }}</td>
                                                        <td class="py-3 pl-3 text-right">Rp {{ number_format($paguKel, 0, ',', '.') }}</td>
                                                    </tr>
                                                    <tr class="border-b border-slate-200 dark:border-slate-800">
                                                        <td class="py-3 pr-3 font-bold">{{ label_wilayah() }}</td>
                                                        <td class="py-3 px-3 text-right">{{ number_format($countKec, 0, ',', '.') }}</td>
                                                        <td class="py-3 px-3 text-right">Rp {{ number_format($estKec, 0, ',', '.') }}</td>
                                                        <td class="py-3 pl-3 text-right">Rp {{ number_format($paguKec, 0, ',', '.') }}</td>
                                                    </tr>
                                                    <tr class="border-b border-slate-200 dark:border-slate-800">
                                                        <td class="py-3 pr-3 font-bold">SKPD</td>
                                                        <td class="py-3 px-3 text-right">{{ number_format($countSkpd, 0, ',', '.') }}</td>
                                                        <td class="py-3 px-3 text-right">Rp {{ number_format($estSkpd, 0, ',', '.') }}</td>
                                                        <td class="py-3 pl-3 text-right">Rp {{ number_format($paguSkpd, 0, ',', '.') }}</td>
                                                    </tr>
                                                    <tr class="border-b border-slate-200 dark:border-slate-800">
                                                        <td class="py-3 pr-3 font-bold text-blue-600 dark:text-blue-400">
                                                            Pembahasan {{ label_wilayah_induk() }}
                                                        </td>
                                                        <td class="py-3 px-3 text-right">
                                                            {{ number_format($countKota, 0, ',', '.') }}
                                                        </td>
                                                        <td class="py-3 px-3 text-right">
                                                            Rp {{ number_format($estKota, 0, ',', '.') }}
                                                        </td>
                                                        <td class="py-3 pl-3 text-right">
                                                            Rp {{ number_format($paguKota, 0, ',', '.') }}
                                                        </td>
                                                    </tr>
                                                    <tr class="border-b border-slate-200 dark:border-slate-800">
                                                        <td class="py-3 pr-3 font-bold text-purple-600 dark:text-purple-400">
                                                            Ditunda Siklus Berikutnya
                                                        </td>
                                                        <td class="py-3 px-3 text-right">
                                                            {{ number_format($countDitunda, 0, ',', '.') }}
                                                        </td>
                                                        <td class="py-3 px-3 text-right">
                                                            Rp {{ number_format($estDitunda, 0, ',', '.') }}
                                                        </td>
                                                        <td class="py-3 pl-3 text-right">
                                                            Rp {{ number_format($paguDitunda, 0, ',', '.') }}
                                                        </td>
                                                    </tr>
                                                    <tr class="border-b border-slate-200 dark:border-slate-800">
                                                        <td class="py-3 pr-3 font-bold text-amber-700 dark:text-amber-400">
                                                            Belum Terklasifikasi
                                                        </td>
                                                        <td class="py-3 px-3 text-right">{{ number_format($countBelum, 0, ',', '.') }}</td>
                                                        <td class="py-3 px-3 text-right">Rp {{ number_format($estBelum, 0, ',', '.') }}</td>
                                                        <td class="py-3 pl-3 text-right">Rp {{ number_format($paguBelum, 0, ',', '.') }}</td>
                                                    </tr>
                                                    <tr class="font-black border-t-2 border-slate-900 dark:border-slate-300">
                                                        <td class="py-3 pr-3">Total Kelompok</td>
                                                        <td class="py-3 px-3 text-right">{{ number_format($totalCountTerklasifikasi, 0, ',', '.') }}</td>
                                                        <td class="py-3 px-3 text-right">Rp {{ number_format($totalEstimasiTerklasifikasi, 0, ',', '.') }}</td>
                                                        <td class="py-3 pl-3 text-right">Rp {{ number_format($totalPaguTerklasifikasi, 0, ',', '.') }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-4 italic">
                                            Rekonsiliasi membandingkan penjumlahan enam kelompok klasifikasi dengan total KPI. Status SESUAI berarti selisih perhitungan adalah nol. Alokasi Anggaran tercatat bukan bukti alokasi APBD/DPA atau realisasi anggaran.
                                        </p>
                                    </div>

                                @endif
                            </div>

                            {{-- ================= AUDIT DISTRIBUSI STATUS PROSES ================= --}}
                            <div class="mb-4 border-b-2 border-slate-900 dark:border-slate-300 py-6">

                                <div class="mb-6">
                                    <p class="text-[10px] font-bold font-sans tracking-[0.2em] uppercase text-amber-700 dark:text-amber-400 mb-2">
                                        Pemeriksaan Status
                                    </p>

                                    <h2 class="text-2xl md:text-3xl font-bold font-serif text-slate-900 dark:text-white mb-2">
                                        Audit Distribusi Status Proses
                                    </h2>

                                    <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400">
                                        Audit ini memperlihatkan distribusi status proses aktual setiap usulan. Status proses digunakan untuk memantau tahapan penanganan, bukan sebagai pengganti keputusan kewenangan substantif.
                                    </p>
                                </div>

                                @if($isArsip && !($arsipAuditStatusProsesLengkap ?? false))

                                    <div class="border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/20 p-5">
                                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">
                                            Rincian status belum tersedia dalam arsip versi ini.
                                        </p>
                                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                                            Arsip dibuat sebelum Audit Distribusi Status Proses
                                            diterapkan. Data arsip tidak digantikan dengan hasil
                                            perhitungan terbaru.
                                        </p>
                                    </div>

                                @else

                                    @if(count($rincianStatusBelumTerklasifikasi ?? []) > 0)

                                        <div class="overflow-x-auto border border-slate-300 dark:border-slate-700">
                                            <table class="w-full text-left text-xs">
                                                <thead class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                    <tr>
                                                        <th class="px-4 py-3 font-bold">Status</th>
                                                        <th class="px-4 py-3 text-right font-bold">Jumlah Usulan</th>
                                                        <th class="px-4 py-3 text-right font-bold">Estimasi Anggaran</th>
                                                        <th class="px-4 py-3 text-right font-bold">Alokasi Anggaran</th>
                                                    </tr>
                                                </thead>

                                                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">

                                                    @foreach($rincianStatusProses as $rincian)
                                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">

                                                            <td class="px-4 py-3">
                                                                <p class="font-bold text-slate-900 dark:text-white">
                                                                    {{ $rincian['nama'] }}
                                                                </p>
                                                                <p class="text-[10px] text-slate-500 mt-1">
                                                                    Kode: {{ $rincian['kode'] ?? 'NULL' }}
                                                                </p>
                                                            </td>

                                                            <td class="px-4 py-3 text-right font-bold tabular-nums text-slate-900 dark:text-white">
                                                                {{ number_format(collect($rincianStatusProses)->sum('total'), 0, ',', '.') }}
                                                            </td>

                                                            <td class="px-4 py-3 text-right tabular-nums text-slate-700 dark:text-slate-300">
                                                                Rp {{ number_format(collect($rincianStatusProses)->sum('estimasi'), 0, ',', '.') }}
                                                            </td>

                                                            <td class="px-4 py-3 text-right tabular-nums text-slate-700 dark:text-slate-300">
                                                                Rp {{ number_format(collect($rincianStatusProses)->sum('pembiayaan'), 0, ',', '.') }}
                                                            </td>

                                                        </tr>
                                                    @endforeach

                                                </tbody>

                                                <tfoot class="bg-slate-100 dark:bg-slate-800 font-bold text-slate-900 dark:text-white">
                                                    <tr>
                                                        <td class="px-4 py-3">Total Belum Terklasifikasi</td>
                                                        <td class="px-4 py-3 text-right tabular-nums">
                                                            {{ number_format($countBelum, 0, ',', '.') }}
                                                        </td>
                                                        <td class="px-4 py-3 text-right tabular-nums">
                                                            Rp {{ number_format($estBelum, 0, ',', '.') }}
                                                        </td>
                                                        <td class="px-4 py-3 text-right tabular-nums">
                                                            Rp {{ number_format($paguBelum, 0, ',', '.') }}
                                                        </td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>

                                    @else

                                        <div class="border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-950/20 p-5">
                                            <p class="text-sm font-bold text-emerald-800 dark:text-emerald-300">
                                                Tidak ditemukan status di luar kelompok klasifikasi.
                                            </p>
                                            <p class="text-xs text-emerald-700 dark:text-emerald-400 mt-1">
                                                Rincian ini menunjukkan status yang belum dipetakan ke lima kelompok klasifikasi, yaitu {{ label_kelurahan() }}, {{ label_wilayah() }}, SKPD, Pembahasan {{ label_wilayah_induk() }}, dan Ditunda Siklus Berikutnya. Status yang belum dikenal tidak otomatis dianggap sebagai kesalahan proses; perlu pemeriksaan lebih lanjut terhadap definisi dan alur statusnya. Alokasi Anggaran bukan bukti alokasi APBD/DPA atau realisasi.
                                            </p>
                                        </div>

                                    @endif

                                @endif

                                <div class="mt-4 border-t border-slate-200 dark:border-slate-700 pt-3">
                                    <p class="text-[10px] text-slate-500 dark:text-slate-400 italic">
                                        Rincian ini menunjukkan status yang belum dipetakan ke lima kelompok klasifikasi, yaitu {{ label_kelurahan() }}, {{ label_wilayah() }}, SKPD, Pembahasan {{ label_wilayah_induk() }}, dan Ditunda Siklus Berikutnya. Status yang belum dikenal tidak otomatis dianggap sebagai kesalahan proses; perlu pemeriksaan lebih lanjut terhadap definisi dan alur statusnya. Alokasi Anggaran bukan bukti alokasi APBD/DPA atau realisasi.
                                    </p>
                                </div>

                            </div>

                            {{-- ================= AUDIT SELISIH ESTIMASI DAN ALOKASI================= --}}
                            <div class="mb-12 border-b-2 border-slate-900 dark:border-slate-300 py-6">

                                <div class="mb-6">
                                    <p class="text-[10px] font-bold font-sans tracking-[0.2em] uppercase text-amber-700 dark:text-amber-400 mb-2">
                                        Audit Alokasi Anggaran
                                    </p>

                                    <h2 class="text-2xl md:text-3xl font-bold font-serif text-slate-900 dark:text-white mb-2">
                                        Selisih Estimasi dan Alokasi per Usulan
                                    </h2>

                                    <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400">
                                        Membandingkan estimasi dengan alokasi anggaran
                                        pada setiap usulan untuk menemukan perbedaan nilai yang
                                        memerlukan pemeriksaan.
                                    </p>
                                </div>

                                @if($isArsip)

                                    <div class="border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/20 p-5">
                                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">
                                            Rincian audit belum tersedia dalam arsip versi ini.
                                        </p>
                                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                                            Rincian per usulan tidak dihitung ulang menggunakan
                                            data terbaru agar konsistensi arsip tetap terjaga.
                                            Silakan gunakan tampilan data langsung untuk pemeriksaan.
                                        </p>
                                    </div>

                                @elseif(count($rincianSelisihPembiayaan ?? []) > 0)

                                    <div class="overflow-x-auto border border-slate-300 dark:border-slate-700">
                                        <table class="w-full text-left text-xs">
                                            <thead class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                <tr>
                                                    <th class="px-3 py-3 font-bold">Usulan</th>
                                                    <th class="px-3 py-3 font-bold">Kewenangan</th>
                                                    <th class="px-3 py-3 text-right font-bold">Estimasi</th>
                                                    <th class="px-3 py-3 text-right font-bold">Alokasi {{ label_kelurahan() }}</th>
                                                    <th class="px-3 py-3 text-right font-bold">PD/SKPD</th>
                                                    <th class="px-3 py-3 text-right font-bold">Lainnya</th>
                                                    <th class="px-3 py-3 text-right font-bold">Total Alokasi</th>
                                                    <th class="px-3 py-3 text-right font-bold">Selisih</th>
                                                    <th class="px-3 py-3 text-right font-bold">Rasio</th>
                                                </tr>
                                            </thead>

                                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">

                                                @foreach($rincianSelisihPembiayaan as $rincian)
                                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">

                                                        <td class="px-3 py-3 min-w-[220px]">
                                                            <p class="font-bold text-slate-900 dark:text-white">
                                                                {{ $rincian->nama_usulan }}
                                                            </p>
                                                            <p class="text-[10px] text-slate-500 mt-1">
                                                                {{ $rincian->kode_ayo ?? 'Tanpa kode' }}
                                                            </p>
                                                        </td>

                                                        <td class="px-3 py-3 whitespace-nowrap">
                                                            @php
                                                                $labelKewenangan = [
                                                                    'KELURAHAN' => label_kelurahan(),
                                                                    'KECAMATAN' => label_wilayah(),
                                                                    'SKPD' => 'SKPD',
                                                                    'KOTA' => label_wilayah_induk(),
                                                                    'BELUM' => 'Belum diputuskan',
                                                                ];
                                                            @endphp
                                                            {{ $labelKewenangan[$rincian->kewenangan] ?? 'Tidak dikenal' }}
                                                        </td>

                                                        <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums">
                                                            Rp {{ number_format($rincian->estimasi, 0, ',', '.') }}
                                                        </td>

                                                        <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums">
                                                            Rp {{ number_format($rincian->pembiayaan_kelurahan, 0, ',', '.') }}
                                                        </td>

                                                        <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums">
                                                            Rp {{ number_format($rincian->pembiayaan_pd, 0, ',', '.') }}
                                                        </td>

                                                        <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums">
                                                            Rp {{ number_format($rincian->pembiayaan_lain, 0, ',', '.') }}
                                                        </td>

                                                        <td class="px-3 py-3 text-right whitespace-nowrap font-bold tabular-nums">
                                                            Rp {{ number_format($rincian->total_pembiayaan, 0, ',', '.') }}
                                                        </td>

                                                        <td class="px-3 py-3 text-right whitespace-nowrap font-bold tabular-nums
                                                            {{ $rincian->selisih > 0 ? 'text-red-700 dark:text-red-400' : ($rincian->selisih < 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400') }}">
                                                            {{ $rincian->selisih > 0 ? '+' : '' }}Rp {{ number_format($rincian->selisih, 0, ',', '.') }}
                                                        </td>

                                                        <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums">
                                                            @if($rincian->persentase_pembiayaan !== null)
                                                                {{ number_format($rincian->persentase_pembiayaan, 1, ',', '.') }}%
                                                            @else
                                                                —
                                                            @endif
                                                        </td>

                                                    </tr>
                                                @endforeach

                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="mt-4 border-l-2 border-amber-500 pl-3">
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400 italic">
                                            Selisih positif berarti alokasi tercatat lebih besar
                                            daripada estimasi; selisih negatif berarti alokasi
                                            lebih kecil. Rasio dihitung dari total alokasi dibagi
                                            estimasi. Rasio tidak ditampilkan jika estimasi nol.
                                            Perbedaan nilai merupakan indikasi untuk diperiksa,
                                            bukan bukti otomatis adanya kesalahan atau pemborosan.
                                            Alokasi Anggaran tercatat bukan bukti alokasi APBD/DPA maupun realisasi anggaran.
                                        </p>
                                    </div>

                                @else

                                    <div class="border border-slate-300 dark:border-slate-700 p-5">
                                        <p class="text-sm font-bold text-slate-700 dark:text-slate-300">
                                            Belum terdapat rincian usulan untuk diaudit.
                                        </p>
                                    </div>

                                @endif

                            </div>

                        </div>

                    </details>

                </section>

            </div>
        </div>

        {{-- Footer Koran --}}
        <footer class="w-full min-w-0 bg-white dark:bg-[#1a1a1a] px-3">
            <div class="border-t-4 border-double border-slate-900 dark:border-slate-300 p-6 text-center">
                <p class="text-center text-[10px] font-sans italic text-slate-500 dark:text-slate-400">
                    Disusun otomatis dari basis data {{ $namaAplikasi }}.
                </p>
                <p class="text-[10px] font-sans font-bold tracking-widest uppercase text-slate-500">
                    Laporan Internal Pemerintah {{ $namaPemda }}<br>
                    &copy; {{ date('Y') }} {{ $namaAplikasi }} Analytics
                </p>
            </div>
        </footer>

    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const rawTopIsu = @json($topIsu ?? []);
            
            const labels = rawTopIsu.map((_, index) => index + 1);
            const dataTotal = rawTopIsu.map(item => item.total);
            const namaIsu = rawTopIsu.map(item => item.nama_item_snapshot);

            // Helper: pecah teks panjang jadi beberapa baris sesuai batas kata
            function wrapText(text, maxChars = 35) {
                if (!text) return '';
                const words = String(text).split(' ');
                const lines = [];
                let current = '';
                for (const word of words) {
                    if ((current + ' ' + word).trim().length > maxChars && current) {
                        lines.push(current);
                        current = word;
                    } else {
                        current = (current + ' ' + word).trim();
                    }
                }
                if (current) lines.push(current);
                return lines;
            }

            const ctx = document.getElementById('topIsuChart').getContext('2d');
            
            // Grafik bergaya cetak: Warna solid gelap/terang, tanpa sudut melengkung
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Usulan',
                        data: dataTotal,
                        backgroundColor: ['#475569', '#64748b', '#94a3b8', '#cbd5e1', '#e2e8f0'],
                        borderWidth: 0,
                        barPercentage: 0.6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function(context) {
                                    return wrapText(namaIsu[context[0].dataIndex] || 'Tidak diketahui', 35);
                                },
                                label: function(context) { return context.parsed.y + ' Usulan'; }
                            },
                            backgroundColor: '#000000',
                            titleFont: { family: 'Georgia, serif', size: 12 },
                            bodyFont: { family: 'sans-serif', size: 11 },
                            titleAlign: 'left',
                            bodyAlign: 'left',
                            padding: 10,
                            caretSize: 6,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, color: '#64748B', font: { family: 'sans-serif', size: 10 } },
                            grid: { color: 'rgba(148, 163, 184, 0.2)', drawBorder: true, borderColor: '#1e293b' }
                        },
                        x: {
                            ticks: { color: '#1e293b', font: { family: 'Georgia, serif', size: 14, weight: 'bold' } },
                            grid: { display: false }
                        }
                    }
                }
            });
        });
    </script>
    @endpush
    {{-- TOMBOL BACK TO TOP KHUSUS HALAMAN RINGKASAN --}}
    <div x-data="{ show: false }" 
         @scroll.window="show = (window.scrollY > 300)"
         x-show="show"
         x-transition.opacity
         class="fixed bottom-8 right-8 z-50 no-print"
         style="display: none;">
        <button @click="window.scrollTo({ top: 0, behavior: 'smooth' })" 
                class="bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 dark:hover:bg-slate-600 text-white w-12 h-12 rounded-full shadow-xl flex items-center justify-center transition-transform hover:-translate-y-1"
                title="Kembali ke atas">
            <i data-lucide="arrow-up" class="w-6 h-6"></i>
        </button>
    </div>
</x-layouts.operator>