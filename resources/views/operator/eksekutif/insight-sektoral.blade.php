<style>
    @media print {
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body > div > nav, body > div > header, body > div > aside, .no-print { display: none !important; }
        html, body { height: auto !important; margin: 0 !important; padding: 0 !important; background: white !important; }
        .bg-\[\#f4f1ea\], .dark\:bg-\[\#121212\] { min-height: auto !important; padding: 0 !important; background: white !important; }
        .max-w-7xl { max-width: 100% !important; width: 100% !important; margin: 0 !important; box-shadow: none !important; border: none !important; }
        .mb-12, .mt-10 { margin-top: 10px !important; margin-bottom: 10px !important; }
        .grid, .border-y-2, table { page-break-inside: avoid; }
    }
</style>

<x-layouts.operator title="Insight Sektoral — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="eksekutif">
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
        <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl">

            {{-- Tombol Kembali --}}
            <div class="no-print p-4 px-6 md:px-10 border-b border-slate-300 dark:border-slate-800 bg-slate-50 dark:bg-white/[0.02]">
                <a href="{{ route('eksekutif.ringkasan') }}" class="inline-flex items-center gap-1.5 text-xs font-bold font-sans tracking-widest uppercase text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Ringkasan
                </a>
            </div>
            
            {{-- PANEL KONTROL --}}
            <x-panel-kontrol-eksekutif 
                :tahunPilih="$tahunPilih" :tahunTersedia="$tahunTersedia" 
                jenisLaporan="SEKTORAL" :isArsip="$isArsip" :arsip="$arsip" 
                :listVersi="$listVersi" 
                :showRegenerate="true"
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
                        Diarsipkan: {{ $arsip->created_at->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm:ss') }} WIB
                    </span>
                </div>
                @endif
            </header>

            <div class="p-6 md:p-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mt-4">
                    
                    {{-- KIRI: Konten Utama (8/12) --}}
                    <div class="lg:col-span-8 border-r-0 lg:border-r border-slate-300 dark:border-slate-700 lg:pr-10">
                        
                        {{-- A. ANALISIS UMUM --}}
                        <article class="mb-10">
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                @php
                                    $teksUmum = $insight['analisis_umum'] ?? 'Data belum tersedia.';
                                    $hurufPertama = mb_substr($teksUmum, 0, 1);
                                    $sisaTeks = mb_substr($teksUmum, 1);
                                @endphp
                                <span class="float-left text-[4.5rem] leading-[0.8] pr-3 pt-1 font-black text-slate-900 dark:text-white font-serif">{{ $hurufPertama }}</span>
                                {!! nl2br(e($sisaTeks)) !!}
                            </div>
                        </article>

                        {{-- B. ANALISIS EKONOMI --}}
                        <article class="mb-8">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Pilar Ekonomi</h2>
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                {!! nl2br(e($insight['analisis_ekonomi'] ?? 'Data belum memadai.')) !!}
                            </div>
                        </article>

                        {{-- C. ANALISIS SOSIAL --}}
                        <article class="mb-8">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Pilar Sosial</h2>
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                {!! nl2br(e($insight['analisis_sosial'] ?? 'Data belum memadai.')) !!}
                            </div>
                        </article>

                        {{-- D. ANALISIS BUDAYA --}}
                        <article class="mb-8">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Pilar Budaya</h2>
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                {!! nl2br(e($insight['analisis_budaya'] ?? 'Data belum memadai.')) !!}
                            </div>
                        </article>

                        {{-- E. ANALISIS LINGKUNGAN HIDUP --}}
                        <article class="mb-10">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Pilar Lingkungan</h2>
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                {!! nl2br(e($insight['analisis_lingkungan'] ?? 'Data belum memadai.')) !!}
                            </div>
                        </article>

                        {{-- KETIMPANGAN WILAYAH --}}
                        <article class="mb-10 pt-6 border-t border-slate-200 dark:border-slate-700">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Ketimpangan Wilayah</h2>
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                {!! nl2br(e($insight['ketimpangan_wilayah'] ?? 'Data belum memadai.')) !!}
                            </div>
                        </article>

                        {{-- ANOMALI DATA (Diperdalam) --}}
                        <div class="mt-8">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Anomali Data</h2>
                            <div class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 p-5 rounded-xl">
                                @forelse($insight['anomali'] as $anomali)
                                    <div class="mb-5 last:mb-0 pb-5 last:pb-0 border-b border-red-200 dark:border-red-500/30 last:border-0">
                                        @if(is_array($anomali))
                                            <p class="text-sm font-bold text-red-900 dark:text-red-300 uppercase tracking-wide">{{ $anomali['wilayah'] ?? 'Global' }} <span class="text-xs font-normal">({{ $anomali['tahun'] ?? $tahunPilih }})</span></p>
                                            <p class="text-sm text-red-800 dark:text-red-400 mt-2 text-justify"><strong class="font-semibold">Fenomena:</strong> {{ $anomali['fenomena'] ?? '-' }}</p>
                                            
                                            @if(!empty($anomali['hipotesis']) && $anomali['hipotesis'] != '-')
                                                <p class="text-sm italic text-red-700 dark:text-red-300 mt-2 text-justify"><strong class="font-semibold not-italic">Hipotesis:</strong> {{ $anomali['hipotesis'] }}</p>
                                            @endif

                                            @if(!empty($anomali['rekomendasi_anomali']) && $anomali['rekomendasi_anomali'] != '-')
                                                <div class="mt-3 bg-white/50 dark:bg-black/20 p-3 rounded border border-red-100 dark:border-red-500/20">
                                                    <p class="text-xs font-bold text-red-900 dark:text-red-200 uppercase mb-1">Rekomendasi Spesifik:</p>
                                                    <p class="text-sm text-red-800 dark:text-red-400 text-justify">{{ $anomali['rekomendasi_anomali'] }}</p>
                                                </div>
                                            @endif
                                        @else
                                            <p class="text-sm text-red-800 dark:text-red-400 mt-2 text-justify">{{ $anomali }}</p>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-sm text-red-800 dark:text-red-400 italic">Tidak ada anomali signifikan yang terdeteksi.</p>
                                @endforelse
                            </div>
                        </div>

                    </div>

                    {{-- KANAN: Sidebar (4/12) --}}
                    <div class="lg:col-span-4 mt-8 lg:mt-0">
                        <div class="sticky top-24">
                            
                            {{-- REKOMENDASI KEBIJAKAN --}}
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-6 uppercase tracking-wide">Rekomendasi Utama</h2>
                            <ul class="space-y-4">
                                @php
                                    $rekList = is_array($insight['rekomendasi_utama'] ?? null) ? $insight['rekomendasi_utama'] : [$insight['rekomendasi_utama'] ?? 'Tidak ada rekomendasi.'];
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
                        {{-- TABEL A: USULAN WARGA --}}
                        <div>
                            <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest mb-3">Data A: Usulan Warga per Kategori</h4>
                            <table class="w-full text-sm text-left border-collapse border border-slate-300 dark:border-slate-700">
                                <thead class="bg-slate-100 dark:bg-white/10">
                                    <tr><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Kategori Item</th><th class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-right font-serif">Jumlah Usulan</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($usulanPerKategori as $u)
                                    <tr>
                                        {{-- FIX: Gunakan nama_kategori dari relasi, fallback ke 'Lainnya' --}}
                                        <td class="px-4 py-2 border border-slate-300 dark:border-slate-700">{{ $u['kategori_item']['nama_kategori'] ?? 'Lainnya' }}</td>
                                        <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-right font-bold">{{ $u['total'] }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- TABEL B: DATA SEKTORAL --}}
                        <div>
                            <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest mb-3">Data B: Nilai Indikator Makro</h4>
                            <table class="w-full text-sm text-left border-collapse border border-slate-300 dark:border-slate-700">
                                <thead class="bg-slate-100 dark:bg-white/10">
                                    <tr>
                                        <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Dataset</th>
                                        <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif text-center">Satuan</th>
                                        <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Data Tahunan (Kategori & Sumber)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sektoralData as $sd)
                                    <tr>
                                        <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-bold">{{ $sd['nama'] }}</td>
                                        <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-center">{{ $sd['satuan'] }}</td>
                                        <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-xs">
                                            @forelse($sd['nilais'] as $n)
                                                @php
                                                    $kat = !empty($n['kategori']) ? "<span class='text-primary-600 font-bold'>[{$n['kategori']}]</span> " : "";
                                                    $src = !empty($n['sumber_keterangan']) ? " <span class='text-slate-400 italic'>({$n['sumber_keterangan']})</span>" : "";
                                                @endphp
                                                <div class="mb-1">{!! $kat !!} {{ $n['tahun'] }}: <span class="font-semibold">{{ $n['nilai'] }}</span> {!! $src !!}</div>
                                            @empty
                                                <span class="text-slate-400 italic">Belum ada data</span>
                                            @endforelse
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- TABEL C: PEMETAAN RELEVANSI --}}
                        <div>
                            <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest mb-3">Data C: Pemetaan Relevansi</h4>
                            <table class="w-full text-sm text-left border-collapse border border-slate-300 dark:border-slate-700">
                                <thead class="bg-slate-100 dark:bg-white/10">
                                    <tr>
                                        <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif w-1/3">Indikator / Dataset</th>
                                        <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif w-1/3">Kategori Usulan</th>
                                        <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-center font-serif">Relevansi</th>
                                        <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($mappings as $m)
                                    <tr>
                                        {{-- FIX: Sesuaikan dengan struktur array dari Controller --}}
                                        <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-bold text-slate-800 dark:text-slate-200">{{ $m['dataset']['nama'] ?? '-' }}</td>
                                        <td class="px-4 py-2 border border-slate-300 dark:border-slate-700">{{ $m['kategori_item']['nama_kategori'] ?? '-' }}</td>
                                        <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-center"><span class="px-2 py-0.5 rounded text-xs font-bold {{ $m['relevansi'] >= 80 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $m['relevansi'] }}%</span></td>
                                        <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-xs italic">{{ $m['catatan'] ?? '-' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div> {{-- END p-6 md:p-10 --}}
            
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