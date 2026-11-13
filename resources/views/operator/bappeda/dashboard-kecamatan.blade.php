<x-layouts.operator title="Detail Kecamatan {{ $kecamatan->nama }} — AYO" activeMenu="dashboard-bappeda">
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-primary-600 transition mb-4 bg-white dark:bg-white/5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Dashboard
        </a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Kecamatan {{ $kecamatan->nama }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Rincian pergerakan usulan per Kelurahan pada Tahun <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        @forelse($perKelurahan as $kel)
            <a href="{{ route('dashboard.kelurahan', $kel->id) }}" class="group block bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 hover:border-primary-500 hover:shadow-xl transition-all duration-300 relative overflow-hidden">
                <div class="absolute -right-4 -top-4 w-20 h-20 bg-primary-500/5 rounded-full group-hover:scale-150 transition-transform"></div>
                
                <div class="flex items-start justify-between mb-4 relative z-10">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-slate-50 to-slate-100 dark:from-white/5 dark:to-white/10 flex items-center justify-center group-hover:from-primary-500 group-hover:to-primary-600 transition-all shadow-sm">
                        <i data-lucide="map-pin" class="w-6 h-6 text-slate-400 group-hover:text-white transition"></i>
                    </div>
                    <div class="bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300 text-[10px] font-bold px-2 py-1 rounded-md group-hover:bg-primary-100 group-hover:text-primary-700 transition">
                        Lihat Kategori
                    </div>
                </div>
                
                <div class="relative z-10">
                    <h4 class="text-xl font-bold text-slate-900 dark:text-white mb-4 group-hover:text-primary-600 transition">{{ $kel->nama }}</h4>
                    
                    <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-white/5">
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase mb-0.5">Total Usulan</p>
                            <p class="text-2xl font-extrabold text-slate-800 dark:text-white">{{ number_format($kel->total_usulan) }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-bold text-slate-400 uppercase mb-0.5">Anggaran</p>
                            <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($kel->total_anggaran ?? 0, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            </a>
        @empty
            <div class="col-span-full py-12 text-center bg-white dark:bg-[#16171C] rounded-2xl border border-dashed border-slate-300 dark:border-white/10">
                <i data-lucide="map-pin-off" class="w-12 h-12 text-slate-300 dark:text-slate-600 mx-auto mb-3"></i>
                <h3 class="text-lg font-bold text-slate-700 dark:text-slate-300">Tidak ada data kelurahan</h3>
                <p class="text-sm text-slate-500 mt-1">Belum ada usulan atau kelurahan terdaftar di kecamatan ini.</p>
            </div>
        @endforelse
    </div>
</x-layouts.operator>