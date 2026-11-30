<x-layouts.operator title="Laporan Eksekutif — AYO" active-menu="eksekutif">
    {{-- Background koran: agak kecoklatan di light mode, hitam pekat di dark mode --}}
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
        
        <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl">
            
            {{-- ================= MASTHEAD (Header Koran) ================= --}}
            <header class="p-6 md:p-10 border-b-4 border-double border-slate-900 dark:border-slate-300">
                <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                    <div class="text-xs font-bold font-sans tracking-widest uppercase text-slate-500 dark:text-slate-400">
                        Edisi Khusus Perencanaan
                    </div>
                    <div class="text-center flex-1">
                        <h1 class="text-4xl md:text-6xl font-black font-serif text-slate-900 dark:text-white tracking-tighter uppercase leading-none mb-2">
                            AYO Insight
                        </h1>
                        <p class="text-sm font-serif italic text-slate-600 dark:text-slate-400">
                            Ringakasan Hasil Monitoring Musyawarah Perencanaan Pembangunan Daerah
                        </p>
                    </div>
                    <div class="text-xs font-bold font-sans tracking-widest uppercase text-slate-500 dark:text-slate-400 text-right">
                        Tahun Anggaran {{ $tahunAktif }}<br>
                        {{ now()->translatedFormat('l, d F Y') }}
                    </div>
                </div>
            </header>

            {{-- ================= BODY KORAN ================= --}}
            <div class="p-6 md:p-10">
                
                {{-- Judul Artikel Utama --}}
                <div class="text-center mb-10">
                    <h2 class="text-3xl md:text-5xl font-bold font-serif text-slate-900 dark:text-white mb-4 leading-tight">
                        Rekapitulasi Aspirasi Masyarakat Tahun {{ $tahunAktif }}
                    </h2>
                    <p class="text-base font-serif text-slate-600 dark:text-slate-400 max-w-3xl mx-auto">
                        Ikhtisar makro partisipasi warga dan alokasi anggaran hasil Musyawarah Perencanaan Pembangunan (Musrenbang).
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
                        <div class="text-2xl md:text-3xl lg:text-4xl font-black font-serif text-slate-900 dark:text-white mb-2 leading-tight break-words">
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
                        <div class="text-2xl md:text-3xl lg:text-4xl font-black font-serif text-slate-900 dark:text-white mb-2 leading-tight break-words" title="Rp {{ number_format($totalEstimasiWarga, 0, ',', '.') }}">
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
                        <div class="text-2xl md:text-3xl lg:text-4xl font-black font-serif text-slate-900 dark:text-white mb-2 leading-tight break-words" title="Rp {{ number_format($totalPaguDisetujui, 0, ',', '.') }}">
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
                                <a href="{{ route('eksekutif.semua-isu') }}" class="text-xs font-sans font-bold text-indigo-600 dark:text-indigo-400 hover:underline uppercase tracking-widest">Lihat Indeks Lengkap &rarr;</a>
                            </h2>
                            <div class="relative h-72 w-full mb-6">
                                <canvas id="topIsuChart"></canvas>
                            </div>
                        </div>

                        {{-- AI Insight (Di dalam koran, dengan gaya drop cap) --}}
                        <div x-data="aiInsight()" x-init="fetchInsight()" class="mt-10 border-t-2 border-slate-900 dark:border-slate-300 pt-8">
                            
                            <h3 class="text-xs font-bold font-sans tracking-widest text-slate-500 dark:text-slate-400 uppercase mb-4 text-center">
                                AI Executive Summary
                            </h3>

                            {{-- Skeleton Loading --}}
                            <template x-if="loading">
                                <div class="space-y-4 animate-pulse">
                                    <div class="h-3 bg-slate-200 dark:bg-slate-700 w-full"></div>
                                    <div class="h-3 bg-slate-200 dark:bg-slate-700 w-11/12"></div>
                                    <div class="h-3 bg-slate-200 dark:bg-slate-700 w-4/5"></div>
                                    <div class="text-center font-serif italic text-slate-400 mt-4 text-sm">Menyusun laporan...</div>
                                </div>
                            </template>

                            {{-- Hasil Teks AI --}}
                            <template x-if="!loading && paragraphs.length > 0">
                                <div>
                                    <div class="font-serif text-[15px] leading-[1.8] text-justify text-slate-800 dark:text-slate-300">
                                        <template x-for="(paragraph, index) in paragraphs" :key="index">
                                            <p class="mb-4">
                                                <template x-if="index === 0">
                                                    <span>
                                                        <span class="float-left text-[4.5rem] leading-[0.8] pr-3 pt-1 font-black text-slate-900 dark:text-white font-serif" x-text="paragraph.charAt(0)"></span>
                                                        <span x-html="formatText(paragraph.substring(1))"></span>
                                                    </span>
                                                </template>
                                                <template x-if="index > 0">
                                                    <span x-html="formatText(paragraph)"></span>
                                                </template>
                                            </p>
                                        </template>
                                    </div>
                                    
                                    <div class="mt-6 text-center">
                                        <a href="{{ route('eksekutif.insight-detail') }}" class="inline-block bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold font-sans px-6 py-2 hover:bg-slate-700 transition uppercase tracking-widest text-[10px]">
                                            Baca Analisis Mendalam &rarr;
                                        </a>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- KANAN: Sidebar Indeks (4/12) --}}
                    <div class="lg:col-span-4 mt-8 lg:mt-0">
                        <div class="sticky top-24">
                            <h2 class="text-sm font-black font-sans tracking-widest uppercase text-slate-900 dark:text-white border-b-2 border-slate-900 dark:border-slate-300 pb-2 mb-4">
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
                                                {{ $isu->nama_item_snapshot }}
                                            </p>
                                            <p class="text-xs font-sans text-slate-500 mt-1">
                                                {{ number_format($isu->total) }} Usulan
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
                    &copy; {{ date('Y') }} AYO Analytics - Laporan Internal Pemerintah Daerah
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

            const ctx = document.getElementById('topIsuChart').getContext('2d');
            
            // Grafik bergaya cetak: Warna solid gelap/terang, tanpa sudut melengkung
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Usulan',
                        data: dataTotal,
                        backgroundColor: '#1e293b', // Dark slate (warna tinta cetak)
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
                                title: function(context) { return namaIsu[context[0].dataIndex]; },
                                label: function(context) { return context.parsed.y + ' Usulan'; }
                            },
                            backgroundColor: '#000000',
                            titleFont: { family: 'Georgia, serif', size: 14 },
                            bodyFont: { family: 'sans-serif', size: 12 },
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

        // Alpine JS untuk AI
        document.addEventListener('alpine:init', () => {
            Alpine.data('aiInsight', () => ({
                loading: true,
                paragraphs: [],
                
                fetchInsight() {
                    fetch('{{ route("eksekutif.api.insight-global") }}', { headers: { 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') this.paragraphs = res.data;
                        this.loading = false;
                    })
                    .catch(err => {
                        console.error(err);
                        this.loading = false;
                    });
                },
                
                formatText(text) {
                    return text.replace(/\*\*(.*?)\*\*/g, '<strong class="font-bold">$1</strong>');
                }
            }));
        });
    </script>
    @endpush
</x-layouts.operator>