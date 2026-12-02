<style>
    @media print {
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body > div > nav, body > div > header, body > div > aside, .no-print { display: none !important; }
        html, body { height: auto !important; margin: 0 !important; padding: 0 !important; background: white !important; }
        .bg-\[\#f4f1ea\], .dark\:bg-\[\#121212\] { min-height: auto !important; padding: 0 !important; background: white !important; }
        .max-w-7xl { max-width: 100% !important; width: 100% !important; margin: 0 !important; box-shadow: none !important; border: none !important; }
        .mb-12, .mt-10 { margin-top: 10px !important; margin-bottom: 10px !important; }
        .grid, .border-y-2, table { page-break-inside: avoid; }
        #chartContainer { display: none !important; }
    }
</style>

<x-layouts.operator title="Insight Sektoral — AYO" activeMenu="eksekutif">
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
        <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl">
            
            {{-- PANEL KONTROL --}}
            <x-panel-kontrol-eksekutif 
                :tahunPilih="$tahunPilih" :tahunTersedia="$tahunTersedia" 
                jenisLaporan="SEKTORAL" :isArsip="$isArsip" :arsip="$arsip" 
                :listVersi="$listVersi" 
            />

            {{-- MASTHEAD KORAN --}}
            <header class="p-6 md:p-10 border-b-4 border-double border-slate-900 dark:border-slate-300 text-center">
                <p class="text-xs font-bold tracking-[0.3em] text-slate-500 uppercase mb-2">
                    {{ $namaAplikasi }} Analytics • Telaah Kritis
                </p>
                <h1 class="text-4xl md:text-6xl font-black font-serif text-slate-900 dark:text-white tracking-tight mb-4 uppercase">
                    Insight Sektoral
                </h1>
                <p class="text-sm md:text-base text-slate-600 dark:text-slate-400 font-serif italic">
                    Analisis Korelasi Usulan Warga vs Indikator Makro Tahun Anggaran {{ $tahunPilih }} — {{ $namaPemda }}
                </p>
                
                @if($isArsip)
                <div class="pt-6 flex flex-col items-center justify-center gap-1">
                    <span class="px-3 py-1 bg-slate-800 text-white text-[10px] uppercase font-bold tracking-widest mb-1">
                        ARSIP FINAL (Versi {{ $arsip->versi }})
                    </span>
                    <span class="text-[10px] font-bold tracking-normal text-slate-700 dark:text-slate-300 block uppercase">
                        Catatan: {{ $arsip->catatan_versi }}
                    </span>
                    <span class="text-[10px] font-normal tracking-normal text-slate-500 dark:text-slate-400 block normal-case">
                        Dibekukan: {{ $arsip->created_at->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm:ss') }} WIB
                    </span>
                </div>
                @endif
            </header>

            <div class="p-6 md:p-10">
                {{-- Mengurangi gap agar lebih rapat --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mt-4">
                    
                    {{-- KIRI: Konten Utama (8/12) --}}
                    <div class="lg:col-span-8 border-r-0 lg:border-r border-slate-300 dark:border-slate-700 lg:pr-10">
                        
                        <article class="mb-8">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Analisis Korelasi</h2>
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                @php
                                    $teksKorelasi = $insight['analisis_korelasi'];
                                    $hurufPertama = mb_substr($teksKorelasi, 0, 1);
                                    $sisaTeks = mb_substr($teksKorelasi, 1);
                                @endphp
                                <span class="float-left text-[4.5rem] leading-[0.8] pr-3 pt-1 font-black text-slate-900 dark:text-white font-serif">{{ $hurufPertama }}</span>
                                {!! nl2br(e($sisaTeks)) !!}
                            </div>
                        </article>

                        <article class="mb-8">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Ketimpangan Wilayah</h2>
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                {!! nl2br(e($insight['ketimpangan_wilayah'])) !!}
                            </div>
                        </article>

                        {{-- GRAFIK TREN --}}
                        <div id="chartContainer" class="my-8 bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-slate-700 p-5">
                            <h3 class="font-serif text-xl font-bold text-slate-900 dark:text-white mb-4 text-center">Tren Indikator Makro Sektoral</h3>
                            <div class="relative h-72 w-full">
                                <canvas id="chartSektoral"></canvas>
                            </div>
                        </div>

                        {{-- ANOMALI DATA (Dipindah ke sini) --}}
                        <div class="mt-8">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Anomali Data</h2>
                            <div class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 p-5 rounded-xl">
                                @forelse($insight['anomali'] as $anomali)
                                    <div class="mb-5 last:mb-0">
                                        @if(is_array($anomali))
                                            <p class="text-sm font-bold text-red-900 dark:text-red-300 uppercase tracking-wide">{{ $anomali['wilayah'] ?? 'Global' }} <span class="text-xs font-normal">({{ $anomali['tahun'] ?? $tahunPilih }})</span></p>
                                            <p class="text-sm text-red-800 dark:text-red-400 mt-2 text-justify">{{ $anomali['fenomena'] ?? '-' }}</p>
                                            @if(!empty($anomali['hipotesis']) && $anomali['hipotesis'] != '-')
                                                <p class="text-xs italic text-red-600 dark:text-red-500 mt-2 border-t border-red-200 dark:border-red-500/30 pt-2">Hipotesis: {{ $anomali['hipotesis'] }}</p>
                                            @endif
                                        @else
                                            <p class="text-sm text-red-800 dark:text-red-400 mt-2 text-justify">{{ $anomali }}</p>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-sm text-red-800 dark:text-red-400 italic">Tidak ada anomali signifikan.</p>
                                @endforelse
                            </div>
                        </div>

                    </div>

                    {{-- KANAN: Sidebar (4/12) --}}
                    <div class="lg:col-span-4 mt-8 lg:mt-0">
                        <div class="sticky top-24">
                            
                            {{-- REKOMENDASI KEBIJAKAN (Dipindah ke sini) --}}
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-6 uppercase tracking-wide">Rekomendasi</h2>
                            <ul class="space-y-4">
                                @php
                                    $rekList = is_array($insight['rekomendasi']) ? $insight['rekomendasi'] : [$insight['rekomendasi']];
                                @endphp
                                @foreach($rekList as $rek)
                                    <li class="flex items-start gap-3">
                                        <span class="flex-shrink-0 w-6 h-6 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900 flex items-center justify-center font-bold text-xs mt-1">{{ $loop->iteration }}</span>
                                        <span class="text-sm font-serif text-slate-800 dark:text-slate-300 leading-relaxed text-justify">{{ $rek }}</span>
                                    </li>
                                @endforeach
                            </ul>

                        </div>
                    </div>

                </div>

                {{-- TABEL DATA MENTAH (Full Width di bawah) --}}
                <div x-data="{ open: false }" class="mt-12 border-t-4 border-double border-slate-900 dark:border-slate-300 pt-6">
                    <button type="button" @click="open = !open" class="flex items-center justify-between w-full text-left group">
                        <h2 class="font-serif text-2xl font-bold text-slate-900 dark:text-white group-hover:text-primary-600 transition uppercase tracking-wide">Tabel Data Pendukung</h2>
                        <i data-lucide="chevron-down" class="w-6 h-6 text-slate-500 transition-transform duration-300" :class="open ? 'rotate-180' : ''"></i>
                    </button>
                    
                    <div x-show="open" x-collapse class="mt-6 space-y-8">
                        <div>
                            <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest mb-3">Data A: Usulan Warga per Kategori</h4>
                            <table class="w-full text-sm text-left border-collapse border border-slate-300 dark:border-slate-700">
                                <thead class="bg-slate-100 dark:bg-white/10">
                                    <tr><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Kategori Item</th><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-right font-serif">Jumlah Usulan</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($usulanPerKategori as $u)
                                    <tr><td class="px-4 py-2 border border-slate-300 dark:border-slate-700">{{ $u['kategori'] }}</td><td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-right font-bold">{{ $u['total'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest mb-3">Data B: Nilai Indikator Makro</h4>
                            <table class="w-full text-sm text-left border-collapse border border-slate-300 dark:border-slate-700">
                                <thead class="bg-slate-100 dark:bg-white/10">
                                    <tr><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Dataset</th><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Satuan</th><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Data Tahunan</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($sektoralData as $sd)
                                    <tr><td class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-bold">{{ $sd['dataset'] }}</td><td class="px-4 py-2 border border-slate-300 dark:border-slate-700">{{ $sd['satuan'] }}</td><td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-xs">{{ collect($sd['nilai_tahunan'])->map(fn($n) => "{$n['tahun']}: {$n['nilai']}")->implode(' | ') }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest mb-3">Data C: Pemetaan Relevansi</h4>
                            <table class="w-full text-sm text-left border-collapse border border-slate-300 dark:border-slate-700">
                                <thead class="bg-slate-100 dark:bg-white/10">
                                    <tr><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Kategori</th><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Dataset</th><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-center font-serif">Relevansi</th><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Catatan</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($mappings as $m)
                                    <tr><td class="px-4 py-2 border border-slate-300 dark:border-slate-700">{{ $m['kategori'] }}</td><td class="px-4 py-2 border border-slate-300 dark:border-slate-700">{{ $m['dataset'] }}</td><td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-center"><span class="px-2 py-0.5 rounded text-xs font-bold {{ $m['relevansi'] >= 80 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $m['relevansi'] }}%</span></td><td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-xs italic">{{ $m['catatan'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div> {{-- END p-6 md:p-10 --}}
            
            {{-- Footer --}}
            <div class="border-t-4 border-double border-slate-900 dark:border-slate-300 p-6 text-center">
                <p class="text-[10px] font-sans font-bold tracking-widest uppercase text-slate-500">Laporan Internal Pemerintah {{ $namaPemda }}<br>&copy; {{ date('Y') }} {{ $namaAplikasi }} Analytics</p>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('chartSektoral').getContext('2d');
            const sektoralData = @json($sektoralData);
            const datasetsWithValues = sektoralData.filter(d => d.nilai_tahunan && d.nilai_tahunan.length > 0);
            const allYears = [...new Set(datasetsWithValues.flatMap(d => d.nilai_tahunan.map(n => n.tahun)))].sort();
            const colors = ['#0F172A', '#EF4444', '#10B981', '#F59E0B', '#8B5CF6'];

            const chartDatasets = datasetsWithValues.map((d, index) => {
                const dataPoints = allYears.map(year => {
                    const found = d.nilai_tahunan.find(n => n.tahun == year);
                    return found ? parseFloat(found.nilai) : null;
                });
                return { label: d.dataset, data: dataPoints, borderColor: colors[index % colors.length], borderWidth: 2, tension: 0.3 };
            });

            new Chart(ctx, {
                type: 'line',
                data: { labels: allYears, datasets: chartDatasets },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                    scales: { y: { beginAtZero: true } }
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