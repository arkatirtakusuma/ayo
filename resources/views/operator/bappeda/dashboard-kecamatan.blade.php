<x-layouts.operator title="Detail Kecamatan {{ $kecamatan->nama }} — AYO" activeMenu="dashboard-bappeda">
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-primary-600 transition mb-4">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Dashboard
        </a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Kecamatan {{ $kecamatan->nama }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Rincian pergerakan usulan per Kelurahan pada Tahun {{ $tahunAktif }}.</p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Pergerakan Usulan per Kelurahan</h1>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 dark:bg-white/5 border-b border-slate-200 dark:border-white/10">
                    <tr>
                        <th class="px-4 py-3 text-slate-500 uppercase text-xs">Kelurahan</th>
                        <th class="px-4 py-3 text-slate-500 uppercase text-xs text-center">Total Usulan</th>
                        <th class="px-4 py-3 text-slate-500 uppercase text-xs text-right">Total Anggaran (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($perKelurahan as $kel)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $kel->nama }}</td>
                            <td class="px-4 py-3 text-center font-bold">{{ number_format($kel->total_usulan) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format($kel->total_anggaran ?? 0, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-slate-500 italic">
                                Tidak ada data kelurahan di bawah kecamatan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.operator>