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


<x-layouts.operator title="Laporan Eksekutif — AYO" active-menu="eksekutif">

    {{-- Background koran: agak kecoklatan di light mode, hitam pekat di dark mode --}}
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
        
        <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl">

            {{-- ================= PANEL KONTROL (Khusus BAPPEDA/ADMIN) ================= --}}
            @if(in_array(auth()->user()->role, [\App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN]))
            <div class="no-print bg-slate-100 dark:bg-slate-800 border-b border-slate-300 dark:border-slate-700 p-3 flex flex-wrap justify-between items-center gap-3" x-data="{ showModal: false }">
                
                {{-- KIRI: Filter --}}
                <div class="flex items-center gap-4 flex-wrap text-sm">
                    {{-- Filter Tahun --}}
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-widest text-slate-500">Tahun:</span>
                        <form method="GET" action="{{ route('eksekutif.ringkasan') }}" class="inline">
                            <select name="tahun" onchange="this.form.submit()" class="bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-600 p-1.5 font-serif min-w-[100px]">
                                @foreach($tahunTersedia as $th)
                                    <option value="{{ $th }}" {{ $tahunPilih == $th ? 'selected' : '' }}>{{ $th }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    {{-- Filter Versi & Tombol Hapus --}}
                    @if($isArsip)
                        <div class="flex items-center gap-2 pl-4 border-l-2 border-slate-300 dark:border-slate-600">
                            @if($listVersi->count() > 1)
                                <form method="GET" action="{{ route('eksekutif.ringkasan') }}" class="inline">
                                    <input type="hidden" name="tahun" value="{{ $tahunPilih }}">
                                    <select name="versi" onchange="this.form.submit()" class="bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-600 p-1.5 text-xs min-w-[250px]">
                                        @foreach($listVersi as $v)
                                            <option value="{{ $v->versi }}" {{ ($arsip->versi == $v->versi) ? 'selected' : '' }}>v{{ $v->versi }} - {{ $v->catatan_versi }}</option>
                                        @endforeach
                                    </select>
                                </form>
                                {{-- Ikon Hapus (Lucide X) --}}
                                <form method="POST" action="{{ route('eksekutif.ringkasan.hapus-versi', $arsip->id) }}" onsubmit="return confirm('Hapus versi v{{ $arsip->versi }} secara permanen?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-slate-400 hover:text-slate-800 dark:hover:text-white px-2 py-1 transition" title="Hapus Versi Ini">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- KANAN: Aksi (Menggunakan Lucide Icons) --}}
                <div class="flex gap-2 flex-wrap">
                    {{-- Tombol Print --}}
                    <button onclick="window.print()" class="text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-2">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i> Print
                    </button>
                    
                    {{-- Tombol PDF (Pakai file-text atau download) --}}
                    <a href="{{ route('eksekutif.ringkasan.cetak-pdf', ['tahun' => $tahunPilih, 'versi' => $isArsip ? $arsip->versi : null]) }}" target="_blank" class="text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-2">
                        <i data-lucide="file-text" class="w-3.5 h-3.5"></i> PDF
                    </a>

                    @if(!$isArsip)
                        {{-- Tombol Bekukan --}}
                        <form method="POST" action="{{ route('eksekutif.ringkasan.bekukan') }}" onsubmit="return confirm('Peringatan: Laporan yang dibekukan akan diarsipkan. Yakin data sudah final?')">
                            @csrf
                            <input type="hidden" name="tahun" value="{{ $tahunPilih }}">
                            <input type="hidden" name="catatan_versi" value="Laporan Final Musrenbang">
                            <button type="submit" class="text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-2">
                                <i data-lucide="lock" class="w-3.5 h-3.5"></i> Bekukan
                            </button>
                        </form>
                    @else
                        {{-- Tombol Bekukan Ulang --}}
                        <button type="button" @click="showModal = true" class="text-xs font-bold uppercase tracking-widest border border-slate-600 text-slate-600 dark:border-slate-400 dark:text-slate-400 px-3 py-2 hover:bg-slate-600 hover:text-white dark:hover:bg-slate-400 dark:hover:text-slate-900 transition flex items-center gap-2">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Bekukan Ulang
                        </button>
                    @endif
                </div>

                {{-- MODAL ALASAN PEMBARUAN --}}
                <div x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 no-print" style="display: none;">
                    <div class="bg-white dark:bg-slate-800 p-6 rounded shadow-lg max-w-md w-full border border-slate-300 dark:border-slate-600" @click.away="showModal = false">
                        <h3 class="text-lg font-bold mb-4 dark:text-white">Bekukan Ulang Laporan</h3>
                        <form method="POST" action="{{ route('eksekutif.ringkasan.bekukan') }}">
                            @csrf
                            <input type="hidden" name="tahun" value="{{ $tahunPilih }}">
                            <label class="block text-sm font-bold mb-2 dark:text-slate-300">Alasan / Catatan Pembaruan:</label>
                            <input type="text" name="catatan_versi" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 p-2 mb-4 text-sm dark:text-white" placeholder="Contoh: Koreksi data pagu SKPD" value="Koreksi/Pembaruan Data">
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="showModal = false" class="px-4 py-2 text-sm border border-slate-300 dark:border-slate-600 dark:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition">Batal</button>
                                <button type="submit" class="px-4 py-2 text-sm bg-slate-800 text-white hover:bg-slate-700 dark:bg-slate-200 dark:text-slate-900 dark:hover:bg-slate-300 transition font-bold">Bekukan Ulang</button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
            @endif

            {{-- ================= MASTHEAD (Header Koran) ================= --}}
            <header class="p-6 md:p-10 border-b-4 border-double border-slate-900 dark:border-slate-300">
                <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                    <div class="text-xs font-bold font-sans tracking-widest uppercase text-slate-500 dark:text-slate-400">
                        Edisi Khusus Perencanaan
                        @if($isArsip)
                            <br>
                            {{-- Baris 1: Versi & Alasan --}}
                            <span class="text-[10px] font-bold tracking-normal text-slate-700 dark:text-slate-300 mt-1 block uppercase">
                                V.{{ $arsip->versi }} 
                                @if($arsip->catatan_versi)
                                    - {{ $arsip->catatan_versi }}
                                @endif
                            </span>
                            {{-- Baris 2: Waktu Pembekuan --}}
                            <span class="text-[10px] font-normal tracking-normal text-slate-500 dark:text-slate-400 block normal-case">
                                {{ $arsip->created_at->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm:ss') }} WIB
                            </span>
                        @endif
                    </div>
                    <div class="text-center flex-1">
                        <p class="text-[14px] md:text-xs font-bold font-sans tracking-[0.35em] uppercase text-slate-500 dark:text-slate-400 mb-2">
                            {{ $namaAplikasi }}
                        </p>
                        <h1 class="text-5xl md:text-7xl font-black font-serif text-slate-900 dark:text-white tracking-tighter uppercase leading-none mb-3">
                            Insight
                        </h1>
                        <p class="text-sm font-serif italic text-slate-600 dark:text-slate-400">
                            Ringkasan Hasil Monitoring Musrenbang {{ $namaPemda }}
                        </p>
                    </div>
                    <div class="text-xs font-bold font-sans tracking-widest uppercase text-slate-500 dark:text-slate-400 text-right">
                        Tahun Anggaran {{ $tahunAktif }}<br>
                        {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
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
                        Rekapitulasi Hasil Musyawarah Perencanaan Pembangunan (Musrenbang) untuk Perencanaan TA {{ $tahunAktif }}.
                    </p>
                </div>

                {{-- ================= KPI DATA (Gaya Financial Times) ================= --}}
                {{-- Grid garis tegas (border) tanpa rounded corners --}}
                <div class="grid grid-cols-1 md:grid-cols-3 border-y-2 border-slate-900 dark:border-slate-300 mb-10 divide-y md:divide-y-0 md:divide-x divide-slate-300 dark:divide-slate-700">
                    
                    {{-- Kolom 1: Total Usulan --}}
                    <div class="p-6 md:pr-8 flex flex-col justify-center">
                        <h3 class="text-xs font-bold font-sans uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2">
                            Total Aspirasi Warga
                        </h3>
                        <div class="text-2xl font-black font-serif text-slate-900 dark:text-white mb-2 leading-tight break-words">
                            {{ number_format($totalUsulan, 0, ',', '.') }}
                        </div>
                        <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 mb-4">Usulan dari seluruh wilayah</p>
                        
                        {{-- Progress Bar Klasik (Garis Tegas) --}}
                        <div class="w-full h-2 flex overflow-hidden border border-slate-900 dark:border-slate-300">
                            <div class="bg-slate-900 dark:bg-white" style="width: {{ $pctCountKel }}%" title="Kelurahan: {{ $pctCountKel }}%"></div>
                            <div class="bg-slate-500 dark:bg-slate-400" style="width: {{ $pctCountKec }}%" title="Kecamatan: {{ $pctCountKec }}%"></div>
                            <div class="bg-slate-300 dark:bg-slate-600" style="width: {{ $pctCountSkpd }}%" title="SKPD: {{ $pctCountSkpd }}%"></div>
                        </div>
                        <div class="flex justify-between text-[10px] font-sans font-bold uppercase mt-1.5">
                            <span>Kel: {{ $pctCountKel }}%</span>
                            <span>Kec: {{ $pctCountKec }}%</span>
                            <span>SKPD: {{ $pctCountSkpd }}%</span>
                        </div>
                    </div>

                    {{-- Kolom 2: Estimasi Warga --}}
                    <div class="p-6 md:px-8 flex flex-col justify-center">
                        <h3 class="text-xs font-bold font-sans uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2">
                            Estimasi Biaya Warga
                        </h3>
                        <div class="text-2xl font-black font-serif text-slate-900 dark:text-white mb-2 leading-tight break-words" title="Rp {{ number_format($totalEstimasiWarga, 0, ',', '.') }}">
                            <span class="text-xl md:text-2xl">Rp</span> {{ number_format($totalEstimasiWarga, 0, ',', '.') }}
                        </div>
                        <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 mb-4">Nilai permintaan (demand) warga</p>
                        
                        <div class="w-full h-2 flex overflow-hidden border border-slate-900 dark:border-slate-300">
                            <div class="bg-slate-900 dark:bg-white" style="width: {{ $pctEstKel }}%"></div>
                            <div class="bg-slate-500 dark:bg-slate-400" style="width: {{ $pctEstKec }}%"></div>
                            <div class="bg-slate-300 dark:bg-slate-600" style="width: {{ $pctEstSkpd }}%"></div>
                        </div>
                        <div class="flex justify-between text-[10px] font-sans font-bold uppercase mt-1.5">
                            <span>Kel: {{ $pctEstKel }}%</span>
                            <span>Kec: {{ $pctEstKec }}%</span>
                            <span>SKPD: {{ $pctEstSkpd }}%</span>
                        </div>
                    </div>

                    {{-- Kolom 3: Pagu Disetujui --}}
                    <div class="p-6 md:pl-8 flex flex-col justify-center">
                        <h3 class="text-xs font-bold font-sans uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2">
                            Pagu Disetujui (APBD)
                        </h3>
                        <div class="text-2xl font-black font-serif text-slate-900 dark:text-white mb-2 leading-tight break-words" title="Rp {{ number_format($totalPaguDisetujui, 0, ',', '.') }}">
                            <span class="text-xl md:text-2xl">Rp</span> {{ number_format($totalPaguDisetujui, 0, ',', '.') }}
                        </div>
                        <p class="text-xs font-serif italic text-slate-500 dark:text-slate-400 mb-4">Nilai kesepakatan Musrenbang</p>
                        
                        <div class="w-full h-2 flex overflow-hidden border border-slate-900 dark:border-slate-300">
                            <div class="bg-slate-900 dark:bg-white" style="width: {{ $pctPaguKel }}%"></div>
                            <div class="bg-slate-500 dark:bg-slate-400" style="width: {{ $pctPaguKec }}%"></div>
                            <div class="bg-slate-300 dark:bg-slate-600" style="width: {{ $pctPaguSkpd }}%"></div>
                        </div>
                        <div class="flex justify-between text-[10px] font-sans font-bold uppercase mt-1.5">
                            <span>Kel: {{ $pctPaguKel }}%</span>
                            <span>Kec: {{ $pctPaguKec }}%</span>
                            <span>SKPD: {{ $pctPaguSkpd }}%</span>
                        </div>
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
                                Laporan Naratif — Tahun Anggaran {{ $tahunAktif }}
                            </h3>

                            <div class="font-serif text-[15px] leading-[1.8] text-justify text-slate-800 dark:text-slate-300">
                                <p class="mb-4">
                                    <span class="float-left text-[4.5rem] leading-[0.8] pr-3 pt-1 font-black text-slate-900 dark:text-white font-serif">{{ mb_substr($narasi['p1'], 0, 1) }}</span>{{ mb_substr($narasi['p1'], 1) }}
                                </p>
                                <p class="mb-4">{{ $narasi['p2'] }}</p>
                                <p class="mb-4">{{ $narasi['p3'] }}</p>
                                <p class="mb-4">{{ $narasi['p4'] }}</p>
                            </div>
                            
                            @if(session('sukses'))
                                <div class="mt-4 p-3 bg-green-100 text-green-800 text-sm font-bold text-center border border-green-300">{{ session('sukses') }}</div>
                            @endif

                            <div class="mt-8 pt-6 border-t border-slate-300 dark:border-slate-700 flex flex-wrap gap-3 justify-center">
                                <a href="{{ route('eksekutif.insight-detail') }}"
                                   class="inline-block bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold font-sans px-6 py-2 hover:bg-slate-700 dark:hover:bg-slate-200 transition uppercase tracking-widest text-[10px]">
                                    Baca Analisis Mendalam &rarr;
                                </a>
                                <a href="{{ route('eksekutif.semua-isu') }}"
                                   class="inline-block bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold font-sans px-6 py-2 hover:bg-slate-700 dark:hover:bg-slate-200 transition uppercase tracking-widest text-[10px]">
                                    Indeks Semua Isu &rarr;
                                </a>
                            </div>

                            <p class="mt-4 text-center text-[10px] font-sans italic text-slate-500 dark:text-slate-400">
                                Disusun otomatis dari basis data {{ $namaAplikasi }}.
                            </p>
                        </div>
                    </div>

                    {{-- KANAN: Sidebar Indeks (4/12) --}}
                    <div class="lg:col-span-4 mt-8 lg:mt-0">
                        <div class="sticky top-24">
                            <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-6 flex justify-between items-end">
                                Indeks Isu Teratas
                            </h2>
                            
                            <ol class="space-y-4">
                                @foreach($topIsu as $index => $isu)
                                    <li class="flex gap-4 items-start">
                                        <span class="text-3xl font-black font-serif text-slate-300 dark:text-slate-700 leading-none">
                                            {{ $index + 1 }}
                                        </span>
                                        <div>
                                            <p class="font-serif text-sm font-bold text-slate-900 dark:text-white leading-tight">
                                                {{ $isu['nama_item_snapshot'] }}
                                            </p>
                                            <p class="text-xs font-sans text-slate-500 mt-1">
                                                {{ number_format($isu['total']) }} Usulan
                                            </p>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>

                            <div class="mt-8 pt-6 border-t border-slate-300 dark:border-slate-700">
                                <p class="text-xs font-serif italic text-slate-500 text-justify">
                                    Data ini diolah secara otomatis oleh AYO AI System berdasarkan input usulan warga dan operator pada Tahun Anggaran {{ $tahunAktif }}.
                                </p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
            
            {{-- Footer Koran --}}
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
            const rawTopIsu = @json($topIsu);
            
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
</x-layouts.operator>