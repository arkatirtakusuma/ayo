<x-layouts.operator title="Laporan Insight Detail — AYO" active-menu="eksekutif">
    <div class="max-w-7xl mx-auto pb-12">
        
        {{-- Tombol Kembali --}}
        <div class="mb-6">
            <a href="{{ route('eksekutif.ringkasan') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-primary-600 transition bg-white dark:bg-white/5 px-4 py-2 rounded-xl border border-slate-200 dark:border-white/10 shadow-sm">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Ringkasan
            </a>
        </div>

        {{-- MAGAZINE LAYOUT START --}}
        <article class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl shadow-xl overflow-hidden">
            
            {{-- Masthead / Header Majalah --}}
            <header class="text-center border-b-4 border-double border-slate-800 dark:border-slate-300 p-6 md:p-10 bg-slate-50 dark:bg-white/[0.02]">
                <p class="text-xs font-bold tracking-[0.3em] text-indigo-600 dark:text-indigo-400 uppercase mb-2">
                    Laporan Eksekutif • AYO Analytics
                </p>
                <h1 class="text-4xl md:text-6xl font-black font-serif text-slate-900 dark:text-white tracking-tight mb-4">
                    Wawasan Perencanaan
                </h1>
                <p class="text-sm md:text-base text-slate-600 dark:text-slate-400 font-serif italic">
                    Analisis Mendalam Data Musrenbang Tahun Anggaran {{ $tahunAktif }}
                </p>
            </header>

            {{-- Body Majalah (Grid: 2/3 Konten, 1/3 Sidebar) --}}
            <div class="grid grid-cols-1 lg:grid-cols-3">
                
                {{-- KOLOM KIRI: Artikel Utama --}}
                <div class="lg:col-span-2 p-6 md:p-10 border-r border-slate-200 dark:border-white/10">
                    
                    {{-- Section 1: Executive Summary --}}
                    <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white mb-6 border-b border-slate-200 dark:border-white/10 pb-2">
                        Ringkasan Eksekutif
                    </h2>
                    
                    <div class="prose prose-slate dark:prose-invert max-w-none font-serif text-justify leading-relaxed text-slate-800 dark:text-slate-300">
                        @php
                            // Memecah paragraf berdasarkan enter (\n\n atau \n)
                            $paragraphs = preg_split('/\n+/', trim($insight['summary']));
                        @endphp

                        @foreach($paragraphs as $index => $p)
                            <p class="{{ $index === 0 ? 'first-letter:float-left first-letter:text-7xl first-letter:pr-3 first-letter:font-black first-letter:text-indigo-600 dark:first-letter:text-indigo-400 first-letter:leading-[0.8] first-letter:mt-1' : 'mt-4' }}">
                                {{ $p }}
                            </p>
                        @endforeach
                    </div>

                    {{-- Pull Quote (Kutipan Menarik) --}}
                    <blockquote class="my-10 border-l-4 border-indigo-500 pl-6 py-2">
                        <p class="text-xl md:text-2xl font-serif italic text-slate-800 dark:text-slate-200">
                            "Analisis AI mendeteksi partisipasi warga mencapai {{ isset($totalUsulan) && $totalUsulan > 0 ? round(($countWarga/$totalUsulan)*100) : 0 }}% dari total aspirasi yang masuk."
                        </p>
                    </blockquote>

                    {{-- Section 2: Partisipasi Warga vs Operator --}}
                    <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white mb-4 mt-12">
                        Dinamika Partisipasi: Warga & Operator
                    </h2>

                    {{-- Visualisasi Bar --}}
                    @if(isset($totalUsulan) && $totalUsulan > 0)
                    <div class="bg-slate-50 dark:bg-white/5 p-6 rounded-2xl border border-slate-200 dark:border-white/10 mb-6">
                        <div class="flex justify-between text-sm font-bold mb-2">
                            <span class="text-emerald-600 dark:text-emerald-400">Inisiatif Warga: {{ number_format($countWarga) }} ({{ round(($countWarga/$totalUsulan)*100) }}%)</span>
                            <span class="text-amber-600 dark:text-amber-400">Inisiatif Operator: {{ number_format($countOperator) }} ({{ round(($countOperator/$totalUsulan)*100) }}%)</span>
                        </div>
                        <div class="w-full h-4 rounded-full flex overflow-hidden bg-slate-200 dark:bg-slate-800">
                            <div class="bg-emerald-500" style="width: {{ round(($countWarga/$totalUsulan)*100) }}%"></div>
                            <div class="bg-amber-500" style="width: {{ round(($countOperator/$totalUsulan)*100) }}%"></div>
                        </div>
                    </div>
                    @endif

                    <div class="prose prose-slate dark:prose-invert max-w-none font-serif text-justify leading-relaxed text-slate-800 dark:text-slate-300">
                        {!! nl2br(e($insight['partisipasi'])) !!}
                    </div>

                    {{-- Section 3: Sorotan Wilayah --}}
                    <h2 class="text-2xl font-bold font-serif text-slate-900 dark:text-white mb-4 mt-12 flex items-center gap-2">
                        <i data-lucide="map-pin" class="w-6 h-6 text-rose-500"></i> Sorotan Wilayah (Kampung)
                    </h2>
                    <div class="prose prose-slate dark:prose-invert max-w-none font-serif text-justify leading-relaxed text-slate-800 dark:text-slate-300">
                        {!! nl2br(e($insight['kampung_watchlist'])) !!}
                    </div>

                </div>

                {{-- KOLOM KANAN: Sidebar --}}
                <aside class="lg:col-span-1 bg-slate-50 dark:bg-[#0F1014] p-6 md:p-8">
                    
                    {{-- Kotak Rekomendasi Strategis --}}
                    <div class="sticky top-24">
                        <div class="border-t-4 border-indigo-600 pt-4 mb-6">
                            <h3 class="text-xs font-bold text-indigo-600 dark:text-indigo-400 tracking-widest uppercase mb-4">
                                Rekomendasi Strategis
                            </h3>
                            
                            <ul class="space-y-6">
                                @foreach($insight['rekomendasi'] as $index => $rek)
                                    <li class="relative pl-8">
                                        {{-- Angka bergaya majalah --}}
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

                        {{-- Kotak Informasi Tambahan (Quick Facts) --}}
                        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl p-5 mt-8">
                            <h4 class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-3 border-b border-slate-100 dark:border-white/5 pb-2">
                                Ringkasan Data
                            </h4>
                            <dl class="space-y-3">
                                <div>
                                    <dt class="text-xs text-slate-500">Total Usulan</dt>
                                    <dd class="text-lg font-bold text-slate-900 dark:text-white">{{ number_format($totalUsulan ?? 0) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Kualitas Perencanaan AI</dt>
                                    <dd class="text-lg font-bold text-slate-900 dark:text-white">{{ round($avgRelevansi ?? 0, 1) }}%</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Kampung Perlu Perbaikan</dt>
                                    <dd class="text-lg font-bold text-rose-600 dark:text-rose-400">{{ $kampungAsal ?? 0 }} Kampung</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                </aside>

            </div>
        </article>

    </div>
</x-layouts.operator>