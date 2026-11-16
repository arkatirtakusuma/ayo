<x-layouts.operator title="Detail Kelurahan {{ $kelurahan->nama }} — AYO" activeMenu="dashboard-bappeda">
    @php
        $isKonsepFinal = $konsep && $konsep->status === \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA;
        $bolehCetakForm1 = $isKonsepFinal;
        $tooltipForm1 = !$konsep
            ? 'Belum ada Konsep ' . label_kelurahan() . ' untuk TA ' . $tahunAktif
            : (!$isKonsepFinal ? 'Form 1 hanya bisa dicetak setelah Konsep disetujui final oleh Bappeda' : 'Cetak Form 1');
    @endphp

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 mb-6 text-sm font-semibold text-slate-500 flex-wrap">
        <a href="{{ route('dashboard') }}" class="hover:text-primary-600 transition">Dashboard</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kecamatan', $kecamatan->id) }}" class="hover:text-primary-600 transition">{{ $kecamatan->nama }}</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <span class="text-slate-800 dark:text-slate-200">{{ $kelurahan->nama }}</span>
    </div>

    {{-- Judul --}}
    <div class="mb-6">
        <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ label_kelurahan() }} {{ $kelurahan->nama }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Rincian usulan berdasarkan Kategori pada Tahun
            <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.
        </p>
    </div>

    {{-- KPI Cards: Usulan kecil (1/3), Anggaran besar (2/3) --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="md:col-span-1 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-1">Total Usulan</p>
                <h3 class="text-4xl font-extrabold text-slate-900 dark:text-white">{{ number_format($totalUsulan) }}</h3>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400 flex-shrink-0">
                <i data-lucide="file-text" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="md:col-span-2 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-1">Total Anggaran</p>
                <h3 class="text-3xl sm:text-4xl font-extrabold text-emerald-600 dark:text-emerald-400 whitespace-nowrap overflow-hidden text-ellipsis">
                    <span class="text-xl text-emerald-500/70 font-medium">Rp</span> {{ number_format($totalAnggaran, 0, ',', '.') }}
                </h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400 flex-shrink-0">
                <i data-lucide="wallet" class="w-6 h-6"></i>
            </div>
        </div>
    </div>

    {{-- Tombol Cetak Form 1, 2.1, 2.2 --}}
    <div class="flex flex-wrap items-center gap-2 mb-6">
        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 mr-1">Cetak:</span>

        {{-- Form 1 --}}
        @if($bolehCetakForm1)
            <a href="{{ route('dashboard.print.form1', $kelurahan->id) }}" target="_blank"
               title="{{ $tooltipForm1 }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition">
                <i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 1
            </a>
        @else
            <span title="{{ $tooltipForm1 }}"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 dark:bg-white/5 text-slate-400 dark:text-slate-600 cursor-not-allowed opacity-60">
                <i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 1
            </span>
        @endif

        {{-- Form 2.1 --}}
        <a href="{{ route('dashboard.print.form2', $kelurahan->id) }}" target="_blank"
           title="Cetak Form 2.1 (Usulan Wilayah & PD)"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white transition">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 2.1
        </a>

        {{-- Form 2.2 --}}
        <a href="{{ route('dashboard.print.form2-2', $kelurahan->id) }}" target="_blank"
           title="Cetak Form 2.2 (Luar Pagu & Luar Kamus)"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white transition">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 2.2
        </a>
    </div>

    {{-- ========== TABEL SEBARAN KATEGORI ========== --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="tags" class="w-5 h-5 text-primary-500"></i>
                Sebaran Usulan per Kategori
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $perKategori->total() }} Kategori</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">Nama Kategori</th>
                        <th class="text-right px-6 py-3 font-semibold">Jumlah Usulan</th>
                        <th class="text-right px-6 py-3 font-semibold">Persentase</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Total Anggaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($perKategori as $kat)
                        @php
                            $persen = $totalUsulan > 0 ? round(($kat->total_usulan / $totalUsulan) * 100, 1) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                            <td class="px-6 md:px-8 py-4">
                                <span class="font-bold text-slate-900 dark:text-white">{{ $kat->nama_kategori }}</span>
                            </td>
                            <td class="px-6 py-4 text-right font-mono text-slate-700 dark:text-slate-300">
                                {{ number_format($kat->total_usulan) }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono text-slate-500">
                                {{ $persen }}%
                            </td>
                            <td class="px-6 md:px-8 py-4 text-right font-mono text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                                Rp {{ number_format($kat->total_anggaran, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center">
                                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 dark:bg-white/5 mb-3">
                                    <i data-lucide="inbox" class="w-6 h-6 text-slate-400"></i>
                                </div>
                                <p class="text-sm font-bold text-slate-900 dark:text-white">Belum Ada Usulan</p>
                                <p class="text-xs text-slate-500 mt-1">{{ label_kelurahan() }} ini belum menerima usulan pada tahun ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($perKategori->hasPages())
            <div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">
                {{ $perKategori->links() }}
            </div>
        @endif
    </div>
</x-layouts.operator>