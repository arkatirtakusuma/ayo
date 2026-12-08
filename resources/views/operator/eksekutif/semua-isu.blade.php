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

<x-layouts.operator title="Indeks Isu Prioritas — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="eksekutif">
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
        
        <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl">

            {{-- Tombol Kembali --}}
            <div class="no-print p-4 px-6 md:px-10 border-b border-slate-300 dark:border-slate-800 bg-slate-50 dark:bg-white/[0.02]">
                <a href="{{ route('eksekutif.ringkasan') }}" class="inline-flex items-center gap-1.5 text-xs font-bold font-sans tracking-widest uppercase text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Ringkasan
                </a>
            </div>
            
            {{-- Panel Kontrol --}}
            <x-panel-kontrol-eksekutif 
                :tahunPilih="$tahunPilih" :tahunTersedia="$tahunTersedia" 
                :jenisLaporan="$jenisLaporan" :isArsip="$isArsip" :arsip="$arsip" 
                :listVersi="$listVersi" 
            />

            {{-- Masthead --}}
            <header class="p-6 md:p-10 border-b-4 border-double border-slate-900 dark:border-slate-300 text-center">
                <p class="text-xs font-bold tracking-[0.3em] text-slate-500 uppercase mb-2">
                    {{ $namaAplikasi }} Analytics • Indeks Data
                </p>
                <h1 class="text-3xl md:text-5xl font-black font-serif text-slate-900 dark:text-white tracking-tight mb-2 uppercase">
                    Indeks Isu Prioritas
                </h1>
                <p class="text-sm md:text-base text-slate-600 dark:text-slate-400 font-serif italic">
                    Daftar lengkap aspirasi masyarakat {{ $namaPemda }} berdasarkan kategori isu TA {{ $tahunAktif }}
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

            {{-- Konten Utama --}}
            <div class="p-6 md:p-10">
                
                {{-- Info Total --}}
                <div class="flex justify-between items-end border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-6">
                    <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white">Peringkat Isu</h2>
                    <span class="text-xs font-bold font-sans uppercase tracking-widest text-slate-500">Total: {{ number_format($totalUsulan) }} Usulan</span>
                </div>

                {{-- Tabel Koran --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b-2 border-slate-900 dark:border-slate-300">
                                <th class="py-3 px-2 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-center w-16">Rank</th>
                                <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest">Nama Isu</th>
                                <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-center w-32">Usulan</th>
                                <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-center w-48">Proporsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse($semuaIsu as $index => $isu)
                                @php
                                    $rank = ($semuaIsu->currentPage() - 1) * $semuaIsu->perPage() + $loop->iteration;
                                    $persen = $totalUsulan > 0 ? round(($isu->total / $totalUsulan) * 100, 1) : 0;
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition-colors group">
                                    <td class="py-4 px-2 text-center">
                                        <span class="text-xl font-black font-serif text-slate-300 dark:text-slate-700 group-hover:text-slate-900 dark:group-hover:text-white transition-colors">{{ $rank }}</span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <a href="{{ route('eksekutif.detail-isu', urlencode($isu->nama)) }}" class="text-base font-bold font-serif text-slate-900 dark:text-white leading-snug hover:underline decoration-slate-400 underline-offset-4">
                                            {{ $isu->nama }}
                                        </a>
                                    </td>
                                    <td class="py-4 px-4 text-center">
                                        <span class="text-lg font-bold font-serif text-slate-900 dark:text-white">{{ $isu->total }}</span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <div class="flex flex-col items-center gap-1.5">
                                            <span class="text-xs font-bold font-sans text-slate-600 dark:text-slate-400">{{ $persen }}%</span>
                                            <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-700">
                                                <div class="h-full bg-slate-900 dark:bg-white" style="width: {{ $persen }}%"></div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-10 text-center text-slate-500 font-serif italic">Belum ada data isu untuk tahun ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Paginasi --}}
                <div class="mt-8 border-t border-slate-300 dark:border-slate-700 pt-6">
                    {{ $semuaIsu->links() }}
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