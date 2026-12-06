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

<x-layouts.operator title="Analisis Tematik: {{ $riwayat->judul_tema }} — AYO" active-menu="ringkasan">
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
        <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl">

            {{-- NAVBAR ATAS --}}
            <div class="no-print p-4 px-6 md:px-10 border-b border-slate-300 dark:border-slate-800 bg-slate-50 dark:bg-white/[0.02] flex justify-between items-center">
                <a href="{{ route('eksekutif.analisis-tematik') }}" class="inline-flex items-center gap-1.5 text-xs font-bold font-sans tracking-widest uppercase text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Daftar Riwayat
                </a>
                <div class="flex gap-2">
                    {{-- Aksi Cetak & PDF --}}
                    <button onclick="window.print()" class="text-[10px] sm:text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-1.5 hover:bg-slate-900 hover:text-white transition flex items-center gap-1.5 whitespace-nowrap">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i> Print
                    </button>
                    {{-- Tombol Refresh (Hanya Owner) --}}
                    @if($isOwner)
                        <form method="POST" action="{{ route('eksekutif.analisis-tematik.refresh', $riwayat->id) }}" class="inline" onsubmit="return confirm('Proses ulang analisis ini dengan AI? Hasil lama akan ditimpa.')">
                            @csrf
                            <button type="submit" class="text-[10px] sm:text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-1.5 hover:bg-slate-900 hover:text-white transition flex items-center gap-1.5 whitespace-nowrap">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Refresh AI
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- MASTHEAD --}}
            <header class="p-6 md:p-10 border-b-4 border-double border-slate-900 dark:border-slate-300 text-center">
                <p class="text-xs font-bold tracking-[0.3em] text-slate-500 uppercase mb-2">
                    Analisis Tematik Bebas • {{ $riwayat->created_at->locale('id')->isoFormat('D MMMM YYYY') }}
                </p>
                <h1 class="text-4xl md:text-5xl font-black font-serif text-slate-900 dark:text-white tracking-tight mb-4 uppercase">
                    {{ $riwayat->judul_tema }}
                </h1>
                <p class="text-sm text-slate-600 dark:text-slate-400 font-serif italic mb-1">
                    Diolah oleh: <strong>{{ $riwayat->user->name ?? 'Anonim' }}</strong>
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-500 font-serif">
                    {{ $riwayat->created_at->locale('id')->isoFormat('dddd, D MMMM YYYY [pukul] HH:mm [WIB]') }}
                </p>
            </header>

            <div class="p-6 md:p-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mt-4">
                    
                    {{-- KIRI: Konten Utama --}}
                    <div class="lg:col-span-8 border-r-0 lg:border-r border-slate-300 dark:border-slate-700 lg:pr-10">
                        
                        {{-- Ringkasan Eksekutif --}}
                        <article class="mb-10">
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                @php
                                    $teks = $riwayat->hasil_json['ringkasan_eksekutif'] ?? 'Data belum tersedia.';
                                    $huruf = mb_substr($teks, 0, 1);
                                    $sisa = mb_substr($teks, 1);
                                @endphp
                                <span class="float-left text-[4.5rem] leading-[0.8] pr-3 pt-1 font-black text-slate-900 dark:text-white font-serif">{{ $huruf }}</span>
                                {!! nl2br(e($sisa)) !!}
                            </div>
                        </article>

                        {{-- Sub Bahasan --}}
                        @foreach(($riwayat->hasil_json['sub_bahasan'] ?? []) as $sub)
                        <article class="mb-8">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">
                                {{ $sub['judul'] ?? 'Sub Bahasan' }}
                            </h2>
                            <div class="text-justify text-[15px] leading-[1.8] font-serif text-slate-800 dark:text-slate-300">
                                {!! nl2br(e($sub['narasi'] ?? '')) !!}
                            </div>
                        </article>
                        @endforeach

                        {{-- Anomali Data --}}
                        <div class="mt-8">
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4 uppercase tracking-wide">Anomali Data</h2>
                            <div class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 p-5 rounded-xl">
                                @forelse(($riwayat->anomali_json ?? []) as $anomali)
                                    <div class="mb-5 last:mb-0 pb-5 last:pb-0 border-b border-red-200 dark:border-red-500/30 last:border-0">
                                        @if(is_array($anomali))
                                            <p class="text-sm font-bold text-red-900 dark:text-red-300 uppercase tracking-wide">{{ $anomali['wilayah'] ?? 'Global' }} <span class="text-xs font-normal">({{ $anomali['tahun'] ?? $tahunAktif }})</span></p>
                                            <p class="text-sm text-red-800 dark:text-red-400 mt-2 text-justify"><strong class="font-semibold">Fenomena:</strong> {{ $anomali['fenomena'] ?? '-' }}</p>
                                            @if(!empty($anomali['hipotesis']))
                                                <p class="text-sm italic text-red-700 dark:text-red-300 mt-2 text-justify"><strong class="font-semibold not-italic">Hipotesis:</strong> {{ $anomali['hipotesis'] }}</p>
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

                        {{-- Catatan Data --}}
                        @if(!empty($riwayat->hasil_json['catatan_data']))
                        <p class="text-xs italic text-slate-500 border-t border-slate-300 pt-4 mt-8">
                            <strong>Catatan Data:</strong> {{ $riwayat->hasil_json['catatan_data'] }}
                        </p>
                        @endif
                    </div>

                    {{-- KANAN: Sidebar Rekomendasi & Analisis Terkait --}}
                    <div class="lg:col-span-4 mt-8 lg:mt-0">
                        <div class="sticky top-24">
                            
                            {{-- REKOMENDASI --}}
                            <h2 class="font-serif text-2xl font-bold border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-6 uppercase tracking-wide">Rekomendasi Utama</h2>
                            <ul class="space-y-4 mb-10">
                                @php
                                    $rekList = is_array($riwayat->hasil_json['rekomendasi'] ?? null) ? $riwayat->hasil_json['rekomendasi'] : [$riwayat->hasil_json['rekomendasi'] ?? 'Tidak ada rekomendasi.'];
                                @endphp
                                @foreach($rekList as $rek)
                                    <li class="flex items-start gap-3">
                                        <span class="flex-shrink-0 w-6 h-6 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900 flex items-center justify-center font-bold text-xs mt-1">{{ $loop->iteration }}</span>
                                        <span class="text-sm font-serif text-slate-800 dark:text-slate-300 leading-relaxed text-justify">{{ $rek }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            {{-- TAUTAN 5 ANALISIS LAIN --}}
                            <div class="pt-6 border-t border-slate-300 dark:border-slate-700">
                                <h3 class="font-serif text-lg font-bold text-slate-900 dark:text-white mb-4 uppercase">Analisis Lainnya</h3>
                                <ul class="space-y-3">
                                    @foreach($analisisTerkait as $terkait)
                                        <li>
                                            <a href="{{ route('eksekutif.analisis-tematik.view', $terkait->id) }}" class="group flex items-start gap-2">
                                                <i data-lucide="file-text" class="w-4 h-4 text-slate-400 mt-1 group-hover:text-primary-600 transition"></i>
                                                <div>
                                                    <p class="text-sm font-bold text-slate-700 dark:text-slate-300 group-hover:text-primary-600 transition leading-tight">{{ $terkait->judul_tema }}</p>
                                                    <p class="text-xs text-slate-500">{{ $terkait->created_at->format('d M Y') }}</p>
                                                </div>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                                <div class="mt-6">
                                    <a href="{{ route('eksekutif.analisis-tematik') }}" class="inline-flex items-center gap-1 text-xs font-bold text-primary-600 hover:underline">
                                        Lihat Semua Riwayat &rarr;
                                    </a>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            {{-- FOOTER --}}
            <div class="border-t-4 border-double border-slate-900 dark:border-slate-300 p-6 text-center">
                <p class="text-[10px] font-sans font-bold tracking-widest uppercase text-slate-500">
                    Laporan Internal Pemerintah<br>
                    &copy; {{ date('Y') }} AYO Analytics
                </p>
            </div>
        </div>
    </div>
</x-layouts.operator>