<x-layouts.operator title="Detail Kelurahan {{ $kelurahan->nama }} — AYO" activeMenu="dashboard-bappeda">
    
    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 mb-6 text-sm font-semibold text-slate-500">
        <a href="{{ route('dashboard') }}" class="hover:text-primary-600 transition">Dashboard</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kecamatan', $kecamatan->id) }}" class="hover:text-primary-600 transition">{{ $kecamatan->nama }}</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <span class="text-slate-800 dark:text-slate-200">{{ $kelurahan->nama }}</span>
    </div>

    {{-- Judul Halaman --}}
    <div class="mb-6">
        <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Kelurahan {{ $kelurahan->nama }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Rincian usulan berdasarkan Kategori pada Tahun <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.</p>
    </div>

    {{-- ✅ KPI Cards Dipindah ke Bawah Judul --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-1">Total Usulan Masuk</p>
                <h3 class="text-4xl font-extrabold text-slate-900 dark:text-white">{{ number_format($totalUsulan) }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400">
                <i data-lucide="file-text" class="w-6 h-6"></i>
            </div>
        </div>
        
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-1">Total Anggaran</p>
                <h3 class="text-3xl sm:text-4xl font-extrabold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                    <span class="text-xl text-emerald-500/70 font-medium">Rp</span> {{ number_format($totalAnggaran, 0, ',', '.') }}
                </h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                <i data-lucide="wallet" class="w-6 h-6"></i>
            </div>
        </div>
    </div>

    {{-- Bar Chart Kategori --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl p-6 md:p-8 shadow-sm">
        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-8 flex items-center gap-2">
            <i data-lucide="tags" class="w-5 h-5 text-primary-500"></i>
            Sebaran Usulan per Kategori
        </h3>
        
        <div class="space-y-8">
            @forelse($perKategori as $index => $kat)
                @php
                    // Hitung persentase untuk bar visual
                    $persen = $totalUsulan > 0 ? round(($kat->total_usulan / $totalUsulan) * 100, 1) : 0;
                    
                    // Warna bar bergantian agar tidak membosankan
                    $colors = ['bg-blue-500', 'bg-emerald-500', 'bg-amber-500', 'bg-indigo-500', 'bg-rose-500', 'bg-teal-500'];
                    $barColor = $colors[$index % count($colors)];
                @endphp
                
                <div class="group">
                    {{-- Header Baris (Teks & Angka) --}}
                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-2 mb-3">
                        <div class="flex items-center gap-3">
                            <span class="text-2xl font-black text-slate-300 dark:text-slate-700 w-8">{{ $index + 1 }}</span>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-slate-200 group-hover:text-primary-600 transition">{{ $kat->nama_kategori }}</h4>
                        </div>
                        <div class="flex items-center gap-6 ml-11 md:ml-0">
                            <div class="text-right">
                                <span class="text-xl font-extrabold text-slate-900 dark:text-white">{{ number_format($kat->total_usulan) }}</span>
                                <span class="text-sm font-semibold text-slate-500">Usulan ({{ $persen }}%)</span>
                            </div>
                            <div class="text-right min-w-[140px]">
                                <span class="text-base font-bold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($kat->total_anggaran, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                    
                    {{-- ✅ PROGRESS BAR DIBUAT LEBIH TINGGI & DOMINAN --}}
                    <div class="w-full bg-slate-100 dark:bg-white/5 h-5 sm:h-6 rounded-full overflow-hidden ml-11 md:ml-11 md:w-[calc(100%-2.75rem)] shadow-inner">
                        <div class="h-full rounded-full {{ $barColor }} relative group-hover:opacity-90 transition-opacity" style="width: {{ $persen }}%">
                            {{-- Efek kilau di dalam bar --}}
                            <div class="absolute inset-0 bg-white/20 w-1/3 h-full transform -skew-x-12 translate-x-[-100%] group-hover:animate-[shimmer_1s_infinite]"></div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-12">
                    <div class="w-16 h-16 bg-slate-100 dark:bg-white/5 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Belum Ada Usulan</h3>
                    <p class="text-sm text-slate-500 mt-1">Kelurahan ini belum menerima usulan pada tahun ini.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.operator>