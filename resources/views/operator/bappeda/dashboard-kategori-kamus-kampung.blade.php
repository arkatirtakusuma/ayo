<x-layouts.operator title="Kategori {{ $namaKategori }} - {{ $kelurahan->nama }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="dashboard-bappeda">
    <div class="mb-6">
        <a href="{{ route('dashboard.kategori-kamus-kecamatan', ['kecamatan' => $kecamatan->id, 'kategori' => $kategoriId]) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-primary-600 transition mb-4 bg-white dark:bg-white/5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke {{ label_wilayah() }}
        </a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Kategori: {{ $namaKategori }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ label_kelurahan() }} {{ $kelurahan->nama }} · Tahun {{ $tahunAktif }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr_2fr] gap-4 mb-6">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="text-[10px] text-slate-500 font-bold mb-0.5 uppercase">Total Usulan</div>
            <div class="text-xl font-bold text-slate-900 dark:text-white">{{ number_format($totalUsulan) }}</div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="text-[10px] text-slate-500 font-bold mb-0.5 uppercase">Estimasi Anggaran</div>
            <div class="text-xl font-bold text-slate-900 dark:text-white">Rp {{ number_format($totalEstimasi, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="text-[10px] text-slate-500 font-bold mb-0.5 uppercase">Anggaran Disetujui</div>
            <div class="text-xl font-bold text-emerald-600">Rp {{ number_format($totalDisetujui, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                <tr class="text-[11px] uppercase tracking-wider text-slate-500">
                    <th class="text-left px-6 py-3">{{ label_kampung() }}</th>
                    <th class="text-right px-6 py-3">Usulan</th>
                    <th class="text-right px-6 py-3">Estimasi (Rp)</th>
                    <th class="text-right px-6 py-3">Disetujui (Rp)</th>
                    <th class="text-right px-6 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                @forelse($perKampung as $kam)
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                        <td class="px-6 py-3 font-semibold text-slate-900 dark:text-white">{{ $kam->nama }}</td>
                        <td class="px-6 py-3 text-right font-mono">{{ number_format($kam->total_usulan) }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kam->total_estimasi, 0, ',', '.') }}</td>
                        <td class="px-6 py-3 text-right font-mono text-emerald-600">{{ number_format($kam->total_disetujui, 0, ',', '.') }}</td>
                        <td class="px-6 py-3 text-right">
                            <a href="{{ route('dashboard.kategori-kamus-kampung', ['kampung' => $kam->id, 'kategori' => $kategoriId]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 text-white hover:bg-primary-700">
                                Detail <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">Belum ada usulan untuk kategori ini.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($perKampung->hasPages())<div class="px-6 py-4 border-t border-slate-200">{{ $perKampung->links() }}</div>@endif
    </div>
</x-layouts.operator>