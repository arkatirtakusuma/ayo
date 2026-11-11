<x-layouts.operator title="Ringkasan Eksekutif — AYO" active-menu="eksekutif-ringkasan">
    <div class="max-w-7xl mx-auto space-y-8 pb-10">
        
        {{-- HEADER --}}
        <div class="mb-2">
            <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-primary-600 flex items-center justify-center text-white shadow-lg shadow-primary-600/30">
                    <i data-lucide="layout-dashboard" class="w-6 h-6"></i>
                </div>
                Command Center
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-2 ml-1">
                Ringkasan Eksekutif Musrenbang Tahun Anggaran <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>
            </p>
        </div>

        {{-- ✅ HERO SECTION --}}
        <div class="relative overflow-hidden bg-[#0A0F1E] text-white rounded-3xl shadow-2xl">
            <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A]"></div>
            <div class="absolute -top-40 -right-32 w-[700px] h-[700px] bg-blue-500/40 rounded-full blur-[120px]"></div>
            <div class="absolute -bottom-52 -left-32 w-[600px] h-[600px] bg-indigo-600/30 rounded-full blur-[100px]"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 60px 60px;"></div>
            <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-blue-400/50 to-transparent"></div>

            <div class="relative z-10 flex flex-col lg:flex-row items-center gap-8 p-8 lg:p-12">
                
                {{-- Kiri: AI Summary --}}
                <div class="lg:w-5/12">
                    <div class="inline-flex items-center gap-2 bg-white/10 backdrop-blur border border-white/20 rounded-full pl-1.5 pr-3 py-1 mb-6">
                        <span class="bg-indigo-400 text-indigo-900 text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-full">AI Insight</span>
                        <span class="text-xs font-medium text-white/90">Ringkasan Data Otomatis</span>
                    </div>
                    
                    <h2 class="text-3xl lg:text-4xl font-extrabold tracking-tight leading-[1.1] mb-4">
                        Fokus Pembangunan <span class="bg-gradient-to-r from-blue-300 via-blue-400 to-indigo-300 bg-clip-text text-transparent">{{ $tahunAktif }}</span>.
                    </h2>
                    
                    <p class="text-base text-white/80 leading-relaxed font-medium">
                        "{!! nl2br(e($aiSummary)) !!}"
                    </p>
                    
                    <div class="mt-8 flex items-center gap-3">
                        <div class="flex -space-x-2">
                            <div class="w-8 h-8 rounded-full bg-blue-500/20 border border-blue-400/30 flex items-center justify-center backdrop-blur-sm">
                                <i data-lucide="file-text" class="w-4 h-4 text-blue-300"></i>
                            </div>
                            <div class="w-8 h-8 rounded-full bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center backdrop-blur-sm">
                                <i data-lucide="check-circle" class="w-4 h-4 text-emerald-300"></i>
                            </div>
                        </div>
                        <div class="text-xs text-white/60">
                            Dianalisis dari <strong class="text-white">{{ $totalUsulan }} usulan warga</strong> terkini.
                        </div>
                    </div>
                </div>

                {{-- Kanan: Peta Sederhana --}}
                <div class="lg:w-7/12 w-full relative">
                    <div class="absolute -inset-2 bg-gradient-to-tr from-blue-500/40 via-indigo-500/20 to-purple-500/30 rounded-3xl blur-2xl"></div>
                    
                    <div class="relative bg-white/[0.07] backdrop-blur-xl rounded-2xl border border-white/10 overflow-hidden shadow-2xl shadow-black/60 group">
                        <div class="flex items-center justify-between px-4 py-3 border-b border-white/10 bg-black/20 absolute top-0 w-full z-20 pointer-events-none">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                                <span class="text-xs font-bold text-white tracking-wide">Kepadatan Usulan per Wilayah</span>
                            </div>
                        </div>

                        <div class="h-[300px] w-full relative z-10 pointer-events-none mt-10">
                            <iframe id="hero-map" 
                                    src="{{ route('publik.peta-usulan.iframe') }}?geo_kel={{ urlencode($urlGeoKelurahan) }}&geo_kec={{ urlencode($urlGeoKecamatan) }}" 
                                    style="width: 100%; height: 100%; border: none; display: block;">
                            </iframe>
                        </div>

                        <div class="absolute inset-0 z-20 flex flex-col justify-end bg-gradient-to-t from-[#0A0F1E] via-transparent to-transparent pointer-events-none">
                            <div class="p-6 text-center pointer-events-auto">
                                <a href="{{ route('eksekutif.peta') }}" class="inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/20 backdrop-blur-md border border-white/30 text-white font-bold px-6 py-3 rounded-xl transition-all shadow-lg hover:-translate-y-1 w-full sm:w-auto">
                                    <i data-lucide="maximize" class="w-4 h-4"></i>
                                    Lihat Peta Spasial Lengkap
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ✅ KPI CARDS (Proporsi 1:2 agar Anggaran tidak meluber) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-1 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl p-8 shadow-sm hover:shadow-md transition group flex flex-col justify-between">
                <div class="flex items-start justify-between">
                    <p class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">JumlaH Usulan</p>
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400 group-hover:scale-110 transition-transform">
                        <i data-lucide="file-text" class="w-6 h-6"></i>
                    </div>
                </div>
                <div>
                    <h3 class="text-5xl font-extrabold text-slate-900 dark:text-white">{{ number_format($totalUsulan, 0, ',', '.') }}</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-3 flex items-center gap-2">
                        <i data-lucide="map-pin" class="w-4 h-4 text-primary-500"></i> Seluruh wilayah
                    </p>
                </div>
            </div>
            
            <div class="lg:col-span-2 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl p-8 shadow-sm hover:shadow-md transition group flex flex-col justify-between relative overflow-hidden">
                <div class="flex items-start justify-between mb-4">
                    <p class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">Total Usulan Anggaran</p>
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400 group-hover:scale-110 transition-transform flex-shrink-0">
                        <i data-lucide="banknote" class="w-6 h-6"></i>
                    </div>
                </div>
                
                <div class="min-w-0">
                    <h3 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 dark:text-white whitespace-nowrap">
                        <span class="text-2xl text-slate-400 font-medium">Rp</span> {{ number_format($totalAnggaran, 0, ',', '.') }}
                    </h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-3 flex items-center gap-2">
                        <i data-lucide="wallet" class="w-4 h-4 text-emerald-500"></i> Akumulasi seluruh usulan warga
                    </p>
                </div>
            </div>
        </div>

        {{-- ✅ TOP 5 ISU (Rich Bar Chart) --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl p-8 shadow-sm">
            <div class="flex items-center justify-between mb-8 pb-4 border-b border-slate-100 dark:border-white/5">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-100 dark:bg-orange-500/20 flex items-center justify-center text-orange-600 dark:text-orange-400">
                        <i data-lucide="flame" class="w-5 h-5"></i>
                    </div>
                    Top 5 Isu Prioritas
                </h2>
                <a href="{{ route('eksekutif.semua-isu') }}" class="text-sm font-bold text-primary-600 hover:text-primary-700 flex items-center gap-1 transition">
                    Lihat Semua <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
            
            <div class="space-y-8">
                @php
                    // Palet warna cerah untuk 5 bar
                    $barColors = [
                        'bg-rose-500', 'bg-orange-500', 'bg-amber-400', 'bg-emerald-500', 'bg-blue-500'
                    ];

                    // Helper function untuk ikon generik berdasarkan nama isu
                    if (!function_exists('getIsuIcon')) {
                        function getIsuIcon($nama) {
                            $nama = strtolower($nama);
                            if (str_contains($nama, 'jalan') || str_contains($nama, 'trotoar') || str_contains($nama, 'aspal') || str_contains($nama, 'jembatan')) return 'route';
                            if (str_contains($nama, 'drainase') || str_contains($nama, 'air') || str_contains($nama, 'banjir') || str_contains($nama, 'saluran')) return 'droplets';
                            if (str_contains($nama, 'sampah') || str_contains($nama, 'limbah') || str_contains($nama, 'kebersihan')) return 'trash-2';
                            if (str_contains($nama, 'lampu') || str_contains($nama, 'listrik') || str_contains($nama, 'penerangan')) return 'zap';
                            if (str_contains($nama, 'taman') || str_contains($nama, 'rth') || str_contains($nama, 'pohon') || str_contains($nama, 'hijau')) return 'trees';
                            if (str_contains($nama, 'posyandu') || str_contains($nama, 'kesehatan') || str_contains($nama, 'stunting') || str_contains($nama, 'gizi')) return 'heart-pulse';
                            if (str_contains($nama, 'sekolah') || str_contains($nama, 'paud') || str_contains($nama, 'pendidikan')) return 'graduation-cap';
                            if (str_contains($nama, 'umkm') || str_contains($nama, 'usaha') || str_contains($nama, 'pasar') || str_contains($nama, 'ekonomi')) return 'store';
                            if (str_contains($nama, 'rumah') || str_contains($nama, 'perumahan') || str_contains($nama, 'papan')) return 'home';
                            return 'file-text';
                        }
                    }
                @endphp

                @forelse($topIsu as $index => $isu)
                    @php 
                        $persen = $totalUsulan > 0 ? round(($isu->total / $totalUsulan) * 100, 1) : 0; 
                        $colorClass = $barColors[$index] ?? 'bg-slate-500';
                        $iconName = getIsuIcon($isu->nama_item_snapshot);
                        $anggaranIsu = $isu->total_anggaran ?? 0;
                    @endphp
                    <div class="relative">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-3">
                            
                            {{-- Kiri: Nomor, Ikon, Nama Isu --}}
                            <div class="flex items-center gap-4 flex-1 min-w-0">
                                <span class="text-3xl font-black text-slate-200 dark:text-slate-700 w-8 shrink-0">{{ $index + 1 }}</span>
                                <div class="w-10 h-10 rounded-xl {{ $colorClass }}/10 flex items-center justify-center shrink-0">
                                    <i data-lucide="{{ $iconName }}" class="w-5 h-5 text-{{ str_replace('bg-', '', $colorClass) }}-600 dark:text-{{ str_replace('bg-', '', $colorClass) }}-400"></i>
                                </div>
                                <div class="min-w-0 pr-4">
                                    <h3 class="text-lg font-bold text-slate-800 dark:text-slate-200 leading-tight truncate">{{ $isu->nama_item_snapshot }}</h3>
                                    <div class="text-xs font-semibold text-slate-500 mt-1">
                                        Usulan Anggaran: Rp {{ number_format($anggaranIsu, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                            
                            {{-- Kanan: Angka & Persentase --}}
                            <div class="text-left md:text-right shrink-0">
                                <div class="flex items-baseline md:justify-end gap-1">
                                    <span class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $isu->total }}</span>
                                    <span class="text-sm font-bold text-slate-500">Usulan</span>
                                </div>
                                <div class="text-sm font-bold text-{{ str_replace('bg-', '', $colorClass) }}-600 dark:text-{{ str_replace('bg-', '', $colorClass) }}-400 mt-0.5">
                                    {{ $persen }}% dari total
                                </div>
                            </div>
                        </div>
                        
                        {{-- Bar Besar --}}
                        <div class="w-full bg-slate-100 dark:bg-white/5 h-4 rounded-full overflow-hidden ml-0 md:ml-12">
                            <div class="h-full rounded-full {{ $colorClass }} relative" style="width: {{ $persen }}%">
                                <div class="absolute inset-0 bg-white/20 w-full h-full animate-pulse opacity-0 hover:opacity-100 transition-opacity"></div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8">
                        <p class="text-sm text-slate-500">Belum ada data isu prioritas.</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const heroMap = document.getElementById('hero-map');
            if (heroMap) {
                heroMap.onload = function() {
                    setTimeout(() => {
                        this.contentWindow.postMessage({ 
                            type: 'filter', 
                            params: { viewMode: 'choropleth' } 
                        }, '*');
                    }, 800);
                };
            }
        });
    </script>
    @endpush
</x-layouts.operator>