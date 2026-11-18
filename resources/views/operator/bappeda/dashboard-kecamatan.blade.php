<x-layouts.operator title="Detail {{ label_wilayah() }} {{ $kecamatan->nama }} — AYO" activeMenu="dashboard-bappeda">
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-primary-600 transition mb-4 bg-white dark:bg-white/5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Dashboard
        </a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">{{ label_wilayah() }} {{ $kecamatan->nama }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Rincian pergerakan usulan per {{ label_kelurahan() }} pada Tahun <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.</p>
    </div>

    {{-- KPI CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        {{-- Card Total Usulan (1/5) --}}
        <div class="lg:col-span-1 md:col-span-1 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-lg relative overflow-hidden group">
            <div class="absolute -right-6 -top-6 w-24 h-24 bg-white/10 rounded-full blur-xl group-hover:scale-150 transition-transform"></div>
            <div class="relative z-10 flex flex-col justify-between h-full">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-blue-100 uppercase tracking-widest mb-1">Total Usulan</p>
                        <h3 class="text-3xl font-extrabold leading-tight">{{ number_format($totalUsulan) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-white/20 backdrop-blur flex items-center justify-center flex-shrink-0">
                        <i data-lucide="files" class="w-5 h-5 text-white"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card Anggaran Diusulkan (2/5) --}}
        <div class="lg:col-span-2 md:col-span-1 bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-5 text-white shadow-lg relative overflow-hidden group">
            <div class="absolute -right-6 -top-6 w-24 h-24 bg-white/10 rounded-full blur-xl group-hover:scale-150 transition-transform"></div>
            <div class="relative z-10 flex flex-col justify-between h-full">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-amber-100 uppercase tracking-widest mb-1">Anggaran Diusulkan</p>
                        <h3 class="text-2xl sm:text-3xl font-extrabold whitespace-nowrap overflow-hidden text-ellipsis mt-1">
                            <span class="text-lg font-medium">Rp</span> {{ number_format($totalAnggaranUsulan, 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-white/20 backdrop-blur flex items-center justify-center flex-shrink-0">
                        <i data-lucide="calculator" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card Anggaran Disetujui (2/5) --}}
        <div class="lg:col-span-2 md:col-span-2 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl p-5 text-white shadow-lg relative overflow-hidden group">
            <div class="absolute -right-6 -top-6 w-24 h-24 bg-white/10 rounded-full blur-xl group-hover:scale-150 transition-transform"></div>
            <div class="relative z-10 flex flex-col justify-between h-full">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-emerald-100 uppercase tracking-widest mb-1">Anggaran Disetujui</p>
                        <h3 class="text-2xl sm:text-3xl font-extrabold whitespace-nowrap overflow-hidden text-ellipsis mt-1">
                            <span class="text-lg font-medium">Rp</span> {{ number_format($totalAnggaranDisetujui, 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-white/20 backdrop-blur flex items-center justify-center flex-shrink-0">
                        <i data-lucide="wallet" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TABEL --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="map-pin" class="w-5 h-5 text-orange-500"></i> Pergerakan per {{ label_kelurahan() }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $perKelurahan->total() }} {{ label_kelurahan_lower() }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">{{ label_kelurahan() }}</th>
                        <th class="text-right px-6 py-3 font-semibold">Usulan</th>
                        <th class="text-right px-6 py-3 font-semibold">Diusulkan (Rp)</th>
                        <th class="text-right px-6 py-3 font-semibold">Disetujui (Rp)</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($perKelurahan as $kel)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                            <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">
                                <a href="{{ route('dashboard.kelurahan', $kel->id) }}" class="hover:text-primary-600 transition">{{ $kel->nama }}</a>
                            </td>
                            <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kel->total_usulan) }}</td>
                            <td class="px-6 py-3 text-right font-mono text-slate-500 whitespace-nowrap">{{ number_format($kel->total_anggaran_usulan ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400 whitespace-nowrap">{{ number_format($kel->total_anggaran_disetujui ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 md:px-8 py-3 text-right">
                                <a href="{{ route('dashboard.kelurahan', $kel->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">Belum ada {{ label_kelurahan_lower() }} terdaftar atau belum ada usulan untuk tahun ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($perKelurahan->hasPages())
            <div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">{{ $perKelurahan->links() }}</div>
        @endif
    </div>
</x-layouts.operator>