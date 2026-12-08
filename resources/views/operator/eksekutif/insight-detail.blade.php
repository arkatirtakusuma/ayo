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

<x-layouts.operator title="Laporan Insight Detail — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="eksekutif">
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
        
        <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl">

            {{-- Tombol Kembali (Koran Style) --}}
            <div class="no-print p-4 px-6 md:px-10 border-b border-slate-300 dark:border-slate-800 bg-slate-50 dark:bg-white/[0.02]">
                <a href="{{ route('eksekutif.ringkasan') }}" class="inline-flex items-center gap-1.5 text-xs font-bold font-sans tracking-widest uppercase text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Ringkasan
                </a>
            </div>
            

            <x-panel-kontrol-eksekutif 
                :tahunPilih="$tahunPilih" :tahunTersedia="$tahunTersedia" 
                :jenisLaporan="$jenisLaporan" :isArsip="$isArsip" :arsip="$arsip" 
                :listVersi="$listVersi" :konfigurasi="null" 
            />
            
            {{-- Masthead --}}
            <header class="p-6 md:p-10 border-b-4 border-double border-slate-900 dark:border-slate-300 text-center">
                <p class="text-xs font-bold tracking-[0.3em] text-slate-500 uppercase mb-2">
                    {{ $namaAplikasi }} Analytics • Telaah Kritis
                </p>
                <h1 class="text-4xl md:text-6xl font-black font-serif text-slate-900 dark:text-white tracking-tight mb-4 uppercase">
                    Analisis Mendalam
                </h1>
                <p class="text-sm md:text-base text-slate-600 dark:text-slate-400 font-serif italic">
                    Pemetaan Masalah, Gap RPJMD, dan Anomali Data Tahun Anggaran {{ $tahunPilih }} — {{ $namaPemda }}
                </p>
                {{-- Keterangan Versi Arsip --}}
                @if($isArsip)
                <div class="pt-6 flex flex-col items-center justify-center gap-1">
                    <span class="px-3 py-1 bg-slate-800 text-white text-[10px] uppercase font-bold tracking-widest mb-1">
                        ARSIP FINAL (Versi {{ $arsip->versi }})
                    </span>
                    <span class="text-[10px] font-bold tracking-normal text-slate-700 dark:text-slate-300 block uppercase">
                        Catatan: {{ $arsip->catatan_versi }}
                    </span>
                    <span class="text-[10px] font-normal tracking-normal text-slate-500 dark:text-slate-400 block normal-case">
                        Diarsipkan: {{ $arsip->created_at->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm:ss') }} WIB
                    </span>
                </div>
            @endif
            
            </header>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-0 border-b border-slate-300 dark:border-slate-700">
                
                {{-- KOLOM KIRI (Konten Utama) --}}
                <div class="lg:col-span-8 p-6 md:p-10 border-r-0 lg:border-r border-slate-300 dark:border-slate-700">
                    
                    {{-- Section 1: Ringkasan Eksekutif --}}
                    <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white mb-6 border-b-2 border-slate-900 dark:border-slate-300 pb-2">
                        Ringkasan Eksekutif
                    </h2>
                    <div class="font-serif text-[15px] leading-[1.8] text-justify text-slate-800 dark:text-slate-300 mb-10">
                        @php $paragraphs = preg_split('/\n+/', trim($insight['summary'])); @endphp
                        @foreach($paragraphs as $index => $p)
                            <p class="{{ $index === 0 ? 'first-letter:float-left first-letter:text-7xl first-letter:pr-3 first-letter:font-black first-letter:text-slate-600 dark:first-letter:text-slate-400 first-letter:leading-[0.8] first-letter:mt-1' : 'mt-4' }}">
                                {{ $p }}
                            </p>
                        @endforeach
                    </div>

                    {{-- Section 2: Gap Analysis RPJMD (Chart 1) --}}
                    <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white mb-4 mt-12 border-b-2 border-slate-900 dark:border-slate-300 pb-2">
                        Gap Analysis: Usulan vs Sasaran RPJMD
                    </h2>
                    <div class="bg-slate-50 dark:bg-white/[0.02] border border-slate-300 dark:border-slate-700 p-6 mb-6">
                        <div class="relative h-64 w-full">
                            <canvas id="gapChart"></canvas>
                        </div>
                    </div>
                    <div class="font-serif text-[15px] leading-[1.8] text-justify text-slate-800 dark:text-slate-300">
                        {!! nl2br(e($insight['gap_narasi'])) !!}
                    </div>

                    {{-- Section 3: Semantic Clustering (Chart 2) --}}
                    <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white mb-4 mt-12 border-b-2 border-slate-900 dark:border-slate-300 pb-2">
                        Klaster Masalah Warga (AI)
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div class="bg-slate-50 dark:bg-white/[0.02] border border-slate-300 dark:border-slate-700 p-4 flex items-center justify-center">
                            <div class="relative h-48 w-48">
                                <canvas id="klasterChart"></canvas>
                            </div>
                        </div>
                        <div class="flex flex-col justify-center">
                            <ul class="space-y-3">
                                @foreach($klasterData as $k)
                                    <li class="border-l-2 border-slate-800 dark:border-slate-400 pl-3">
                                        <p class="font-bold font-serif text-slate-900 dark:text-white">{{ $k['nama'] }} ({{ $k['jumlah'] }} Usulan)</p>
                                        <p class="text-xs text-slate-500 italic">{{ $k['deskripsi'] }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    {{-- Section 4: Anomali Spasial --}}
                    <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white mb-4 mt-12 border-b-2 border-slate-900 dark:border-slate-300 pb-2">
                        Deteksi Anomali Wilayah
                    </h2>
                    <div class="font-serif text-[15px] leading-[1.8] text-justify text-slate-800 dark:text-slate-300 p-4 border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/50">
                        {!! nl2br(e($insight['anomali_narasi'])) !!}
                    </div>

                </div>

                {{-- KOLOM KANAN (Sidebar) --}}
                <div class="lg:col-span-4 bg-slate-50 dark:bg-[#0F1014] p-6 md:p-8">
                    
                    {{-- Rekomendasi Strategis --}}
                    <div class="sticky top-24">
                        <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white mb-6 border-b-2 border-slate-900 dark:border-slate-300 pt-2 pb-2">
                            Rekomendasi Strategis
                        </h2>
                        <div class="pt-4 mb-8">
                            <ul class="space-y-5">
                                @foreach($insight['rekomendasi'] as $index => $rek)
                                    <li class="relative pl-8">
                                        <span class="absolute left-0 top-0 text-2xl font-black text-slate-300 dark:text-slate-700 font-serif leading-none">
                                            {{ $index + 1 }}
                                        </span>
                                        <p class="text-sm font-serif leading-relaxed text-slate-700 dark:text-slate-300">
                                            {{ $rek }}
                                        </p>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        {{-- Watchlist Kampung --}}
                        <div class="border-t border-slate-300 dark:border-slate-700 pt-4 mb-8">
                            <h3 class="text-xs font-bold text-slate-600 dark:text-slate-400 tracking-widest uppercase mb-4">
                                Sorotan Wilayah
                            </h3>
                            <div class="space-y-3">
                                @foreach($topKampung as $tk)
                                    <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-1">
                                        <span class="font-serif text-sm">{{ $tk['nama'] }}</span>
                                        <span class="font-bold text-sm">{{ $tk['total'] }} Usulan</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Disclaimer --}}
                        <div class="mt-8 pt-6 border-t border-slate-300 dark:border-slate-700">
                            <p class="text-[10px] font-serif italic text-slate-500 text-justify">
                                *Analisis ini dihasilkan oleh AI berdasarkan data usulan dan RPJMD. Bukan keputusan final. Harap verifikasi sebelum mengambil kebijakan.
                            </p>
                        </div>
                    </div>

                </div>

            </div>
            
            {{-- Footer --}}
            <div class="border-t-4 border-double border-slate-900 dark:border-slate-300 p-6 text-center">
                <p class="text-[10px] font-sans font-bold tracking-widest uppercase text-slate-500">
                    Laporan Internal Pemerintah {{ $namaPemda }}<br>
                    &copy; {{ date('Y') }} {{ $namaAplikasi }} Analytics
                </p>
            </div>
        </div>

    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Chart Gap Analysis (Bar Horizontal)
            const gapCtx = document.getElementById('gapChart').getContext('2d');
            const gapData = @json($gapData);
            
            new Chart(gapCtx, {
                type: 'bar',
                data: {
                    labels: gapData.map(item => item.nama),
                    datasets: [{
                        label: 'Jumlah Usulan',
                        data: gapData.map(item => item.total),
                        backgroundColor: '#475569', // Slate gelap
                        borderWidth: 0,
                    }]
                },
                options: {
                    indexAxis: 'y', // Membuat bar menjadi horizontal
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { stepSize: 1 } },
                        y: { ticks: { font: { family: 'Georgia, serif', size: 11 } } }
                    }
                }
            });

            // 2. Chart Klaster Masalah (Doughnut)
            const klasterCtx = document.getElementById('klasterChart').getContext('2d');
            const klasterData = @json($klasterData);

            new Chart(klasterCtx, {
                type: 'doughnut',
                data: {
                    labels: klasterData.map(item => item.nama),
                    datasets: [{
                        data: klasterData.map(item => item.jumlah),
                        backgroundColor: ['#1e293b', '#475569', '#94a3b8', '#cbd5e1', '#e2e8f0'], // Grayscale
                        borderWidth: 1,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false } // Sembunyikan legenda karena sudah ada list di sebelahnya
                    },
                    cutout: '60%'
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