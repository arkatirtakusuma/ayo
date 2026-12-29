<x-layouts.operator title="Pergerakan Wilayah — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="dashboard-bappeda">
    <div class="mb-8 flex flex-col md:flex-row md:items-start justify-between gap-4" x-data="{ openModal: false }">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Pergerakan Usulan per {{ label_wilayah() }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Distribusi estimasi anggaran berdasarkan kewenangan pelaksana pada Tahun Anggaran <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.
            </p>
        </div>
        <button @click="openModal = true" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
            <i data-lucide="printer" class="w-4 h-4"></i> Cetak Laporan
        </button>

        {{-- Modal Cetak --}}
        <div x-show="openModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/80 backdrop-blur-sm" style="display: none;">
            <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-sm p-6 border border-slate-200 dark:border-white/10" @click.outside="openModal = false">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-4">Laporan Pergerakan Wilayah</h3>
                <form method="GET" target="_blank" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Pilih Tahun Anggaran</label>
                        <select name="tahun" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500">
                            @for($i = date('Y') - 2; $i <= date('Y') + 2; $i++)
                                <option value="{{ $i }}" {{ $i == $tahunAktif ? 'selected' : '' }}>{{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                    
                    <div class="p-3 bg-blue-50 dark:bg-blue-500/10 rounded-lg text-xs text-blue-700 dark:text-blue-300">
                        <i data-lucide="info" class="w-4 h-4 inline-block mb-0.5"></i> Laporan terdiri dari 2 file: Narasi (Portrait) untuk dibaca, dan Lampiran Tabel (Landscape).
                    </div>

                    <div class="flex flex-col gap-2">
                        <button type="submit" formaction="{{ route('dashboard.print.pergerakan-narasi') }}" class="w-full px-4 py-2 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-sm transition">
                            Cetak Narasi (Portrait)
                        </button>
                        <button type="submit" formaction="{{ route('dashboard.print.pergerakan-lampiran') }}" class="w-full px-4 py-2 text-sm font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 dark:text-slate-300 dark:bg-white/5 dark:hover:bg-white/10 rounded-lg shadow-sm transition">
                            Cetak Lampiran Tabel (Landscape)
                        </button>
                    </div>
                    
                    <div class="text-center pt-2">
                        <button type="button" @click="openModal = false" class="text-xs text-slate-500 hover:text-slate-800 dark:hover:text-white">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- KPI CARDS (Clean Style) --}}
    <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr_2fr] gap-4 mb-8">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="files" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[10px] text-slate-500 dark:text-slate-400 font-bold mb-0.5 uppercase tracking-wider">TOTAL USULAN</div>
                    <div class="text-xl font-bold text-slate-900 dark:text-white truncate">{{ number_format($globalStats['totalUsulan']) }}</div>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="users" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mb-1 uppercase tracking-wider">TOTAL ESTIMASI ANGGARAN</div>
                    <div class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white truncate">
                        <span class="text-sm font-medium">Rp</span> {{ number_format($globalStats['totalEstimasi'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="wallet" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mb-1 uppercase tracking-wider">TOTAL ALOKASI ANGGARAN (FORM)</div>
                    <div class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white truncate">
                        <span class="text-sm font-medium">Rp</span> {{ number_format($globalStats['totalPagu'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TABEL PERGERAKAN PER KECAMATAN --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="map" class="w-5 h-5 text-orange-500"></i> Pergerakan per {{ label_wilayah() }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $perKecamatan->total() }} {{ label_wilayah_lower() }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">{{ label_wilayah() }}</th>
                        <th class="text-right px-6 py-3 font-semibold">Total Usulan</th>
                        <th class="text-right px-6 py-3 font-semibold">Estimasi Anggaran (Rp)</th>
                        <th class="text-right px-6 py-3 font-semibold">Alokasi Anggaran (Rp)</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($perKecamatan as $kec)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                            <td class="px-6 md:px-8 py-3"><a href="{{ route('dashboard.kecamatan', $kec->id) }}" class="font-semibold text-slate-900 dark:text-white hover:text-primary-600">{{ $kec->nama }}</a></td>
                            <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kec->total_usulan) }}</td>
                            <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kec->total_anggaran_usulan ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($kec->total_anggaran_disetujui ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 md:px-8 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('dashboard.kecamatan', $kec->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 transition"><i data-lucide="eye" class="w-3.5 h-3.5"></i> Detail</a>
                                    <a href="{{ route('dashboard.print.form3', $kec->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition"><i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 3</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">Belum ada data kecamatan untuk tahun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($perKecamatan->hasPages())
            <div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">{{ $perKecamatan->links() }}</div>
        @endif
    </div>
</x-layouts.operator>