<x-layouts.operator title="Detail {{ label_kampung() }} {{ $kampung->nama }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="dashboard-bappeda">
    <div class="flex items-center gap-2 mb-6 text-sm font-semibold text-slate-500 flex-wrap">
        <a href="{{ route('dashboard') }}" class="hover:text-primary-600 transition">Dashboard</a> <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kecamatan', $kecamatan->id) }}" class="hover:text-primary-600 transition">{{ $kecamatan->nama }}</a> <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kelurahan', $kelurahan->id) }}" class="hover:text-primary-600 transition">{{ $kelurahan->nama }}</a> <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <span class="text-slate-800 dark:text-slate-200">{{ $kampung->nama }}</span>
    </div>

    <div class="mb-6">
        <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ label_kampung() }} {{ $kampung->nama }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Rincian usulan berdasarkan Kategori pada Tahun <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.</p>
    </div>

    {{-- KPI CARDS (Clean Style) --}}
    <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr_2fr] gap-4 mb-8">
        {{-- Card 1: Total Usulan --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="files" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[10px] text-slate-500 dark:text-slate-400 font-bold mb-0.5 uppercase tracking-wider">TOTAL USULAN</div>
                    <div class="text-xl font-bold text-slate-900 dark:text-white truncate">{{ number_format($totalUsulan) }}</div>
                </div>
            </div>
        </div>

        {{-- Card 2: Total Estimasi Anggaran --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="users" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mb-1 uppercase tracking-wider">TOTAL ESTIMASI ANGGARAN</div>
                    <div class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white truncate">
                        <span class="text-sm font-medium">Rp</span> {{ number_format($totalAnggaranUsulan ?? 0, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 3: Total Alokasi Anggaran Disetujui --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="wallet" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mb-1 uppercase tracking-wider">TOTAL ALOKASI ANGGARAN (FORM)</div>
                    <div class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white truncate">
                        <span class="text-sm font-medium">Rp</span> {{ number_format($totalAnggaranDisetujui ?? 0, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    {{-- TABEL KATEGORI KAMUS (Tanpa Tab, Langsung Tampil) --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        
        {{-- HEADER TABEL --}}
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="layers" class="w-5 h-5 text-primary-500"></i> Sebaran Kategori Kamus
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $perKategori->total() }} Kategori</p>
        </div>

        {{-- TABEL KATEGORI --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">Kategori Kamus</th>
                        <th class="text-right px-6 py-3 font-semibold">Jumlah Usulan</th>
                        <th class="text-right px-6 py-3 font-semibold">Estimasi Anggaran (Rp)</th>
                        <th class="text-right px-6 py-3 font-semibold">Alokasi Anggaran (Rp)</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($perKategori as $kat)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                            <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">{{ $kat->nama_kategori }}</td>
                            <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kat->total_usulan) }}</td>
                            <td class="px-6 py-3 text-right font-mono text-slate-500 whitespace-nowrap">{{ number_format($kat->total_anggaran_usulan ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400 whitespace-nowrap">{{ number_format($kat->total_anggaran_disetujui ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 md:px-8 py-3 text-right">
                                {{-- Langsung ke daftar usulan spesifik kategori di kampung ini --}}
                                <a href="{{ route('dashboard.kategori-kamus-kampung', ['kampung' => $kampung->id, 'kategori' => $kat->id_kategori ?? 'null']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition">
                                    <i data-lucide="list" class="w-3.5 h-3.5"></i> Lihat Usulan
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">Belum ada kategori kamus untuk kampung ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($perKategori->hasPages())
            <div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">{{ $perKategori->links() }}</div>
        @endif
    </div>
</x-layouts.operator>