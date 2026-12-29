<x-layouts.operator title="Detail Kategori Anggaran {{ $judul }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="dashboard-bappeda">
    <div class="flex items-center gap-2 mb-6 text-sm font-semibold text-slate-500 flex-wrap">
        <a href="{{ route('dashboard') }}" class="hover:text-primary-600 transition">Dashboard</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kategori-anggaran-global', $kodeKategori) }}" class="hover:text-primary-600 transition">Kategori Anggaran: {{ $judul }}</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kategori-anggaran-kecamatan', ['kode' => $kodeKategori, 'id' => $kecamatan->id]) }}" class="hover:text-primary-600 transition">{{ $kecamatan->nama }}</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <span class="text-slate-800 dark:text-slate-200">{{ $kelurahan->nama }}</span>
    </div>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ $judul }} — {{ $kelurahan->nama }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Rekapitulasi Kategori Anggaran per {{ label_kampung() }} pada Tahun Anggaran <strong>{{ $tahunAktif }}</strong>.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        {{-- Card Total Usulan (Proporsi 1/5) --}}
        <div class="lg:col-span-1 md:col-span-1 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="copy" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-0.5">Total Usulan</p>
                <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ number_format($totalUsulan) }}</h3>
            </div>
        </div>

        {{-- Card Total Estimasi Anggaran (Proporsi 2/5) --}}
        <div class="lg:col-span-2 md:col-span-1 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-orange-50 dark:bg-orange-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="users" class="w-6 h-6 text-orange-500 dark:text-orange-400"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-0.5">Total Estimasi Anggaran</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white whitespace-nowrap overflow-hidden text-ellipsis">
                    <span class="text-base font-semibold">Rp</span> {{ number_format($totalEstimasi, 0, ',', '.') }}
                </h3>
            </div>
        </div>

        {{-- Card Total Alokasi Anggaran / Pagu Disetujui (Proporsi 2/5) --}}
        <div class="lg:col-span-2 md:col-span-2 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="wallet" class="w-6 h-6 text-emerald-500 dark:text-emerald-400"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-0.5">Total Alokasi Anggaran (Form)</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white whitespace-nowrap overflow-hidden text-ellipsis">
                    <span class="text-base font-semibold">Rp</span> {{ number_format($totalDisetujui, 0, ',', '.') }}
                </h3>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2"><i data-lucide="home" class="w-5 h-5 text-orange-500"></i> Daftar {{ label_kampung() }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $perKampung->total() }} {{ label_kampung_lower() }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">{{ label_kampung() }}</th>
                        <th class="text-right px-6 py-3 font-semibold">Jumlah Usulan</th>
                        <th class="text-right px-6 py-3 font-semibold">Estimasi Anggaran (Rp)</th>
                        <th class="text-right px-6 py-3 font-semibold">Alokasi Anggaran (Rp)</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($perKampung as $kam)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                            <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">{{ $kam->nama }}</td>
                            <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kam->total_usulan) }}</td>
                            <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kam->total_estimasi, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($kam->total_disetujui, 0, ',', '.') }}</td>
                            <td class="px-6 md:px-8 py-3 text-right">
                                <a href="{{ route('dashboard.kategori-anggaran-kampung', ['kode' => $kodeKategori, 'id' => $kam->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition"><i data-lucide="list" class="w-3.5 h-3.5"></i> Lihat Usulan</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">Belum ada usulan pada kategori anggaran ini di {{ label_kampung_lower() }} ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($perKampung->hasPages())<div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">{{ $perKampung->links() }}</div>@endif
    </div>
</x-layouts.operator>