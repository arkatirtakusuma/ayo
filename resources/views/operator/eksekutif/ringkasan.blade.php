<x-layouts.operator title="Ringkasan Eksekutif — AYO" active-menu="eksekutif">
    <div class="max-w-7xl mx-auto space-y-6 pb-12">
        
        {{-- Header (Tanpa Hero) --}}
        <div class="mb-8">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary-600 flex items-center justify-center text-white shadow-lg shadow-primary-600/30">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                </div>
                Ringkasan Eksekutif
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 ml-1">
                Ikhtisar data perencanaan pembangunan daerah untuk Tahun Anggaran <strong>{{ $tahunAktif }}</strong>.
            </p>
        </div>

        {{-- KPI CARDS (Grid 3 Kolom: 1 untuk Usulan, 2 untuk Anggaran) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            {{-- Total Usulan (Lebar 1/3) --}}
            <div class="md:col-span-1 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm flex flex-col sm:flex-row items-center justify-center sm:justify-start gap-6">
                <div class="w-16 h-16 rounded-full bg-indigo-50 dark:bg-indigo-500/20 flex items-center justify-center flex-shrink-0 text-indigo-600 dark:text-indigo-400">
                    <i data-lucide="message-square" class="w-8 h-8"></i>
                </div>
                <div class="text-center sm:text-left">
                    <div class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Total Usulan Warga</div>
                    <div class="text-4xl font-black text-slate-900 dark:text-white">{{ number_format($totalUsulan, 0, ',', '.') }}</div>
                </div>
            </div>

            {{-- Total Anggaran (Lebar 2/3) --}}
            <div class="md:col-span-2 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm flex flex-col sm:flex-row items-center justify-center sm:justify-start gap-6">
                <div class="w-16 h-16 rounded-full bg-emerald-50 dark:bg-emerald-500/20 flex items-center justify-center flex-shrink-0 text-emerald-600 dark:text-emerald-400">
                    <i data-lucide="banknote" class="w-8 h-8"></i>
                </div>
                <div class="text-center sm:text-left overflow-hidden">
                    <div class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Total Estimasi Anggaran</div>
                    {{-- Menggunakan text-3xl di HP, dan text-4xl di layar besar agar tidak terpotong --}}
                    <div class="text-3xl lg:text-4xl font-black text-slate-900 dark:text-white truncate" title="Rp {{ number_format($totalAnggaran, 0, ',', '.') }}">
                        Rp {{ number_format($totalAnggaran, 0, ',', '.') }}
                    </div>
                </div>
            </div>

        </div>

        {{-- CHART: TOP 5 ISU PRIORITAS --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            
            {{-- Header Card dengan Link "Lihat Semua" --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="bar-chart-2" class="w-5 h-5 text-primary-500"></i>
                        Top 5 Isu Prioritas Warga
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Isu pembangunan yang paling banyak diusulkan oleh masyarakat.</p>
                </div>

                {{-- TOMBOL LIHAT SEMUA ISU --}}
                <a href="{{ route('eksekutif.semua-isu') }}" 
                   class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-primary-700 bg-primary-50 hover:bg-primary-100 dark:text-primary-300 dark:bg-primary-500/20 dark:hover:bg-primary-500/30 border border-primary-200 dark:border-primary-500/30 rounded-xl transition shadow-sm flex-shrink-0">
                    Lihat Semua Isu <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            {{-- Area Chart --}}
            <div class="relative h-72 w-full mb-6">
                <canvas id="topIsuChart"></canvas>
            </div>

            {{-- Legend (Pemetaan Angka ke Nama Item) --}}
            <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                    @foreach($topIsu as $index => $isu)
                        <div class="flex items-start gap-2.5 text-xs p-2.5 rounded-lg border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5">
                            <span class="font-mono font-bold flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-md bg-primary-600 text-white shadow-sm">
                                {{ $index + 1 }}
                            </span>
                            <span class="text-slate-700 dark:text-slate-300 leading-relaxed line-clamp-2" title="{{ $isu->nama_item_snapshot }}">
                                {{ $isu->nama_item_snapshot }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- AI INSIGHT (Executive Summary Drop Cap) --}}
        <div class="relative overflow-hidden bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl p-6 md:p-12 shadow-xl mt-6">
            
            <div class="relative z-10 flex flex-col md:flex-row gap-8 items-start">
                {{-- Ikon AI --}}
                <div class="flex-shrink-0">
                    <div class="w-14 h-14 rounded-full bg-indigo-600 flex items-center justify-center text-white shadow-lg shadow-indigo-600/30">
                        <i data-lucide="sparkles" class="w-6 h-6"></i>
                    </div>
                </div>

                {{-- Konten Insight --}}
                <div class="flex-1 w-full">
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-widest mb-8 font-sans flex items-center gap-2">
                        <span class="w-8 h-px bg-indigo-300 dark:bg-indigo-600"></span>
                        AI Insight: Executive Summary
                    </h3>
                    
                    {{-- Area Paragraf --}}
                    <div class="space-y-8 text-black dark:text-black font-serif text-[15px] md:text-[16px] leading-[1.8] text-justify italic">
                        
                        @foreach($aiSummaryParagraphs as $paragraph)
                            @php
                                $cleanParagraph = trim($paragraph);
                                $firstChar = mb_substr($cleanParagraph, 0, 1);
                                $restOfString = mb_substr($cleanParagraph, 1);
                                $formattedText = preg_replace('/\*\*(.*?)\*\*/', '<strong class="font-bold text-black dark:text-black">$1</strong>', $restOfString);
                            @endphp
                            
                            <div class="relative">
                                {{-- Tanda Kutip Raksasa --}}
                                <span class="absolute -left-6 -top-4 text-6xl text-slate-300 font-serif leading-none select-none">“</span>
                                
                                <p class="pl-4 dark:text-slate-400">
                                    {{-- 2. Tambahkan class 'not-italic' pada Drop Cap agar tetap tegak --}}
                                    <span style="font-style: normal !important;" class="float-left text-[4rem] md:text-[4.5rem] font-bold text-gray-500 dark:text-gray-300 leading-[0.8] mr-3 mt-1 font-sans">{{ $firstChar }}</span>
                                    
                                    {{-- Sisa teks paragraf akan otomatis italic dari pembungkusnya --}}
                                    {!! $formattedText !!}
                                </p>
                            </div>
                        @endforeach
                        
                    </div>

                    {{-- Footer Tanda Tangan AI --}}
                    <div class="mt-10 flex items-center gap-3 text-[11px] font-bold text-slate-400 font-sans uppercase tracking-widest">
                        <div class="w-12 h-px bg-slate-200 dark:bg-white/10"></div>
                        AYO AI System — Laporan Perencanaan {{ date('Y') }}
                    </div>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Data dari Controller
            const rawTopIsu = @json($topIsu);
            
            const labels = rawTopIsu.map((_, index) => index + 1);
            const dataTotal = rawTopIsu.map(item => item.total);
            const namaIsu = rawTopIsu.map(item => item.nama_item_snapshot);
            const dataAnggaran = rawTopIsu.map(item => item.total_anggaran);

            // Format Rupiah untuk Tooltip
            const formatRupiah = (angka) => {
                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka);
            };

            const ctx = document.getElementById('topIsuChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Usulan',
                        data: dataTotal,
                        backgroundColor: '#4F46E5', // Indigo
                        borderColor: '#4338CA',
                        borderWidth: 1,
                        borderRadius: 6,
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
                                    return 'Isu Prioritas ' + context[0].label;
                                },
                                label: function(context) {
                                    const index = context.dataIndex;
                                    return [
                                        namaIsu[index],
                                        'Jumlah Usulan: ' + dataTotal[index] + ' usulan',
                                        'Estimasi Anggaran: ' + formatRupiah(dataAnggaran[index])
                                    ];
                                }
                            },
                            backgroundColor: 'rgba(15, 23, 42, 0.9)',
                            titleFont: { size: 13, family: 'Plus Jakarta Sans' },
                            bodyFont: { size: 12, family: 'Plus Jakarta Sans' },
                            padding: 12,
                            cornerRadius: 8,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, color: '#94A3B8' },
                            grid: { color: 'rgba(226, 232, 240, 0.5)' }
                        },
                        x: {
                            ticks: {
                                color: '#64748B',
                                font: { weight: 'bold' }
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        });
    </script>
    @endpush
</x-layouts.operator>