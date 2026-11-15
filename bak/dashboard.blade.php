<x-layouts.operator title="Dashboard Bappeda — AYO" activeMenu="dashboard-bappeda">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Dashboard Monitoring Bappeda</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pergerakan usulan Musrenbang pada Tahun Anggaran <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.</p>
    </div>

    {{-- Ringkasan KPI --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden group">
            <div class="absolute -right-10 -top-10 w-40 h-40 bg-white/10 rounded-full blur-2xl group-hover:scale-150 transition-transform"></div>
            <div class="relative z-10 flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-blue-100 uppercase tracking-widest mb-1">Total Usulan Masuk</p>
                    <h3 class="text-5xl font-extrabold">{{ number_format($totalUsulan) }}</h3>
                </div>
                <div class="w-16 h-16 rounded-2xl bg-white/20 backdrop-blur flex items-center justify-center">
                    <i data-lucide="files" class="w-8 h-8 text-white"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-emerald-500 to-teal-600 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden group">
            <div class="absolute -right-10 -top-10 w-40 h-40 bg-white/10 rounded-full blur-2xl group-hover:scale-150 transition-transform"></div>
            <div class="relative z-10 flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-emerald-100 uppercase tracking-widest mb-1">Total Anggaran (Form 2)</p>
                    <h3 class="text-4xl font-extrabold whitespace-nowrap"><span class="text-2xl font-medium">Rp</span> {{ number_format($totalAnggaran, 0, ',', '.') }}</h3>
                </div>
                <div class="w-16 h-16 rounded-2xl bg-white/20 backdrop-blur flex items-center justify-center">
                    <i data-lucide="wallet" class="w-8 h-8 text-white"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        
        {{-- KIRI: Sebaran Status --}}
        <div class="lg:col-span-1 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl p-6 shadow-sm h-fit">
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-6 flex items-center gap-2">
                <i data-lucide="pie-chart" class="w-5 h-5 text-primary-500"></i>
                Status Usulan
            </h3>
            <div class="space-y-4">
                @foreach($statusCounts as $status => $count)
                    <div>
                        <div class="flex justify-between items-center text-xs mb-1">
                            <span class="text-slate-600 dark:text-slate-400 font-medium">{{ str_replace('_', ' ', $status) }}</span>
                            <span class="font-bold text-slate-900 dark:text-white">{{ $count }}</span>
                        </div>
                        <div class="w-full bg-slate-100 dark:bg-white/5 h-1.5 rounded-full overflow-hidden">
                            <div class="h-full bg-primary-500 rounded-full" style="width: {{ $totalUsulan > 0 ? ($count / $totalUsulan) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- KANAN: Per Kecamatan (Grid Kartu) --}}
        <div class="lg:col-span-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                <i data-lucide="map" class="w-5 h-5 text-orange-500"></i>
                Pergerakan per Kecamatan
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($perKecamatan as $kec)
                    <a href="{{ route('dashboard.kecamatan', $kec->id) }}" class="group block bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 hover:border-primary-500 hover:shadow-lg transition-all duration-300 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-16 h-16 bg-gradient-to-br from-primary-500/10 to-transparent rounded-bl-full"></div>
                        <div class="flex justify-between items-start mb-4">
                            <div class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-white/5 flex items-center justify-center group-hover:bg-primary-50 transition">
                                <i data-lucide="building-2" class="w-5 h-5 text-slate-400 group-hover:text-primary-600 transition"></i>
                            </div>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-slate-300 group-hover:text-primary-500 group-hover:translate-x-1 transition-all"></i>
                        </div>
                        <h4 class="text-lg font-bold text-slate-900 dark:text-white mb-1 group-hover:text-primary-600 transition">{{ $kec->nama }}</h4>
                        <div class="flex items-center justify-between mt-4">
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase">Usulan</p>
                                <p class="text-xl font-extrabold text-slate-800 dark:text-white">{{ number_format($kec->total_usulan) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] font-bold text-slate-400 uppercase">Anggaran</p>
                                <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($kec->total_anggaran ?? 0, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.operator>