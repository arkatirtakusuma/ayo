<x-layouts.operator title="Ringkasan Eksekutif — AYO" active-menu="eksekutif-ringkasan">
    <div class="max-w-7xl mx-auto">
        
        {{-- HEADER --}}
        <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-primary-600 flex items-center justify-center text-white shadow-lg shadow-primary-600/30">
                        <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    </div>
                    Ringkasan Eksekutif
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 ml-1">
                    Command Center Musrenbang Tahun Anggaran <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>
                </p>
            </div>
            <a href="{{ route('eksekutif.analisis') }}" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 text-sm font-bold transition shadow-lg shadow-indigo-600/20">
                <i data-lucide="sparkles" class="w-4 h-4"></i> Analisis AI
            </a>
        </div>

        {{-- KPI CARDS (2x2 Grid) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-8">
            
            {{-- Card 1: Total Usulan --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm hover:shadow-md transition group">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Total Usulan</p>
                        <h3 class="text-4xl font-extrabold text-slate-900 dark:text-white">{{ number_format($totalUsulan, 0, ',', '.') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 flex items-center gap-1.5">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> Dari seluruh wilayah
                        </p>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400 group-hover:scale-110 transition-transform">
                        <i data-lucide="file-text" class="w-7 h-7"></i>
                    </div>
                </div>
            </div>
            
            {{-- Card 2: Total Anggaran --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm hover:shadow-md transition group">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Estimasi Anggaran</p>
                        <h3 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white whitespace-nowrap">
                            <span class="text-xl text-slate-400 font-medium">Rp</span> {{ number_format($totalAnggaran, 0, ',', '.') }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 flex items-center gap-1.5">
                            <i data-lucide="wallet" class="w-3.5 h-3.5"></i> Akumulasi usulan warga
                        </p>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400 group-hover:scale-110 transition-transform">
                        <i data-lucide="banknote" class="w-7 h-7"></i>
                    </div>
                </div>
            </div>

            {{-- Card 3: Kepatuhan SLA --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm hover:shadow-md transition group">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Kepatuhan SLA</p>
                        <h3 class="text-4xl font-extrabold text-slate-900 dark:text-white">{{ $kepatuhanSla }}%</h3>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center text-amber-600 dark:text-amber-400 group-hover:scale-110 transition-transform">
                        <i data-lucide="check-circle" class="w-7 h-7"></i>
                    </div>
                </div>
                {{-- Progress Bar --}}
                <div class="w-full bg-slate-100 dark:bg-white/5 h-2.5 rounded-full overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-1000 {{ $kepatuhanSla >= 80 ? 'bg-emerald-500' : ($kepatuhanSla >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $kepatuhanSla }}%"></div>
                </div>
            </div>

            {{-- Card 4: Rekap Kota --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm hover:shadow-md transition group">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Masuk Rekap Kota</p>
                        <h3 class="text-4xl font-extrabold text-slate-900 dark:text-white">{{ number_format($rekapKota, 0, ',', '.') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 flex items-center gap-1.5">
                            <i data-lucide="building-2" class="w-3.5 h-3.5"></i> Usulan diterima akhir
                        </p>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-purple-50 dark:bg-purple-500/10 flex items-center justify-center text-purple-600 dark:text-purple-400 group-hover:scale-110 transition-transform">
                        <i data-lucide="archive" class="w-7 h-7"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- MIDDLE SECTION (Top Isu & Visi Misi) --}}
        <div class="flex flex-col gap-6 mb-8">
            
            {{-- Top 5 Isu Prioritas --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-orange-100 dark:bg-orange-500/20 flex items-center justify-center text-orange-600 dark:text-orange-400">
                            <i data-lucide="flame" class="w-4 h-4"></i>
                        </div>
                        Top 5 Isu Prioritas
                    </h2>
                    <a href="{{ route('eksekutif.semua-isu') }}" class="text-[11px] font-bold text-primary-600 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300 flex items-center gap-1 transition">
                        Lihat Semua <i data-lucide="arrow-right" class="w-3 h-3"></i>
                    </a>
                </div>
                
                <div class="space-y-5">
                    @forelse($topIsu as $index => $isu)
                        @php
                            $persen = $totalUsulan > 0 ? round(($isu->total / $totalUsulan) * 100, 1) : 0;
                        @endphp
                        <div>
                            <div class="flex items-start gap-4">
                                {{-- Badge Nomor --}}
                                <span class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-400 flex items-center justify-center text-sm font-bold flex-shrink-0 mt-0.5">
                                    {{ $index + 1 }}
                                </span>
                                
                                {{-- Konten Kanan --}}
                                <div class="flex-1 min-w-0">
                                    {{-- Teks Isu sekarang bisa wrap ke bawah --}}
                                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-200 leading-snug mb-1">
                                        {{ $isu->nama_item_snapshot }}
                                    </div>
                                    
                                    {{-- Baris untuk Angka dan Persentase --}}
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5">
                                        <span>{{ $isu->total }} Usulan</span>
                                        <span class="text-primary-600 dark:text-primary-400">{{ $persen }}%</span>
                                    </div>

                                    {{-- Progress Bar --}}
                                    <div class="w-full bg-slate-100 dark:bg-white/5 h-2 rounded-full overflow-hidden">
                                        <div class="h-full bg-gradient-to-r from-primary-400 to-primary-600 rounded-full" style="width: {{ $persen }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-8">
                            <i data-lucide="inbox" class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-2"></i>
                            <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada data isu prioritas.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Visi Misi Alignment --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                            <i data-lucide="target" class="w-4 h-4"></i>
                        </div>
                        Keselarasan Visi & Misi
                    </h2>
                </div>
                
                <div class="space-y-4">
                    @forelse($visiMisiStats as $stat)
                        <div class="p-4 rounded-xl border border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02] hover:bg-white dark:hover:bg-white/[0.04] transition">
                            <div class="flex items-start gap-3">
                                <div class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-200 leading-snug">{{ $stat->visi }}</div>
                                    <div class="text-xs text-slate-500 mt-1"><strong class="text-slate-700 dark:text-slate-300">{{ $stat->total }}</strong> Usulan terkait</div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-8 bg-slate-50 dark:bg-white/[0.02] rounded-xl border border-dashed border-slate-200 dark:border-white/10">
                            <i data-lucide="tag" class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-2"></i>
                            <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Belum ada data keselarasan.</p>
                            <p class="text-xs text-slate-500 mt-1 max-w-xs mx-auto">Pastikan kategori usulan sudah di-<em>tagging</em> ke Visi & Misi di menu Pengaturan Bappeda.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- QUICK ACTIONS --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <a href="{{ route('eksekutif.peta') }}" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm hover:border-primary-500 hover:shadow-md transition group flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400 group-hover:scale-110 transition-transform flex-shrink-0">
                    <i data-lucide="map" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white">Peta Spasial</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Lihat sebaran per wilayah.</p>
                </div>
            </a>
            
            <a href="{{ route('eksekutif.sla') }}" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm hover:border-primary-500 hover:shadow-md transition group flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center text-amber-600 dark:text-amber-400 group-hover:scale-110 transition-transform flex-shrink-0">
                    <i data-lucide="clock" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white">Kinerja SLA</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Pantau SKPD yang lambat.</p>
                </div>
            </a>

            <a href="{{ route('eksekutif.analisis') }}" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm hover:border-primary-500 hover:shadow-md transition group flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-purple-50 dark:bg-purple-500/10 flex items-center justify-center text-purple-600 dark:text-purple-400 group-hover:scale-110 transition-transform flex-shrink-0">
                    <i data-lucide="brain-circuit" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white">Analisis AI</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Kualitas & klaster isu.</p>
                </div>
            </a>
        </div>

    </div>
</x-layouts.operator>