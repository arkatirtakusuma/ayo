<x-layouts.operator title="Dashboard Bappeda — AYO" activeMenu="dashboard-bappeda">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Dashboard Monitoring Bappeda</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pergerakan usulan Musrenbang pada Tahun {{ $tahunAktif }}.</p>
    </div>

    {{-- Ringkasan KPI --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="files" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($totalUsulan) }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Usulan Masuk</div>
            </div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="wallet" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">Rp {{ number_format($totalAnggaran, 0, ',', '.') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Anggaran (Form 2)</div>
            </div>
        </div>
    </div>

    {{-- Status Pergerakan --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- Kiri: Sebaran Status --}}
        <div class="lg:col-span-1 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Sebaran Status Usulan</h3>
            <div class="space-y-3">
                @foreach($statusCounts as $status => $count)
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-slate-600 dark:text-slate-400">{{ str_replace('_', ' ', $status) }}</span>
                        <span class="font-bold text-slate-900 dark:text-white bg-slate-100 dark:bg-white/10 px-2 py-0.5 rounded">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Kanan: Per Kecamatan --}}
        <div class="lg:col-span-2 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Pergerakan Usulan per Kecamatan</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 dark:bg-white/5 border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-3 py-2 text-slate-500 uppercase text-xs">Kecamatan</th>
                            <th class="px-3 py-2 text-slate-500 uppercase text-xs text-center">Total Usulan</th>
                            <th class="px-3 py-2 text-slate-500 uppercase text-xs text-right">Total Anggaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach($perKecamatan as $kec)
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-3 py-3 font-medium">
                                    {{-- ✅ JADIKAN LINK --}}
                                    <a href="{{ route('dashboard.kecamatan', $kec->id) }}" class="text-primary-600 hover:text-primary-800 hover:underline">
                                        {{ $kec->nama }}
                                    </a>
                                </td>
                                <td class="px-3 py-3 text-center font-bold">{{ number_format($kec->total_usulan) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-emerald-600 dark:text-emerald-400">
                                    Rp {{ number_format($kec->total_anggaran ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.operator>