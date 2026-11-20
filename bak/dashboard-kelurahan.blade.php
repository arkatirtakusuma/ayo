<x-layouts.operator title="Detail Kelurahan {{ $kelurahan->nama }} — AYO" activeMenu="dashboard-bappeda">
    @php
        $isKonsepFinal = $konsep && $konsep->status === \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA;
        $bolehCetakForm1 = $isKonsepFinal;
        $tooltipForm1 = !$konsep ? 'Belum ada Konsep ' . label_kelurahan() . ' untuk TA ' . $tahunAktif : (!$isKonsepFinal ? 'Form 1 hanya bisa dicetak setelah Konsep disetujui final oleh Bappeda' : 'Cetak Form 1');
    @endphp

    <div class="flex items-center gap-2 mb-6 text-sm font-semibold text-slate-500 flex-wrap">
        <a href="{{ route('dashboard') }}" class="hover:text-primary-600 transition">Dashboard</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kecamatan', $kecamatan->id) }}" class="hover:text-primary-600 transition">{{ $kecamatan->nama }}</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <span class="text-slate-800 dark:text-slate-200">{{ $kelurahan->nama }}</span>
    </div>

    <div class="mb-6">
        <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ label_kelurahan() }} {{ $kelurahan->nama }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Rincian pergerakan usulan per {{ strtolower(label_kampung()) }} pada Tahun <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.</p>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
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

    {{-- Tombol Cetak (Sama seperti aslinya) --}}
    <div class="flex flex-wrap items-center gap-2 mb-6">
        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 mr-1">Cetak:</span>
        @if($bolehCetakForm1)
            <a href="{{ route('dashboard.print.form1', $kelurahan->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 text-white"><i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 1</a>
        @else
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 text-slate-400 opacity-60"><i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 1</span>
        @endif
        <a href="{{ route('dashboard.print.form2', $kelurahan->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-600 text-white"><i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 2.1</a>
        <a href="{{ route('dashboard.print.form2-2', $kelurahan->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-indigo-600 text-white"><i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 2.2</a>
    </div>

    {{-- TABEL PER KAMPUNG --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2"><i data-lucide="map-pin" class="w-5 h-5 text-orange-500"></i> Pergerakan per {{ label_kampung() }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $perKampung->total() }} {{ strtolower(label_kampung()) }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">{{ label_kampung() }}</th>
                        <th class="text-right px-6 py-3 font-semibold">Usulan</th>
                        <th class="text-right px-6 py-3 font-semibold">Diusulkan (Rp)</th>
                        <th class="text-right px-6 py-3 font-semibold">Disetujui (Rp)</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($perKampung as $kam)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                            <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">
                                <a href="{{ route('dashboard.kampung', $kam->id) }}" class="hover:text-primary-600 transition">{{ $kam->nama }}</a>
                            </td>
                            <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kam->total_usulan) }}</td>
                            <td class="px-6 py-3 text-right font-mono text-slate-500 whitespace-nowrap">{{ number_format($kam->total_anggaran_usulan ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400 whitespace-nowrap">{{ number_format($kam->total_anggaran_disetujui ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 md:px-8 py-3 text-right">
                                <a href="{{ route('dashboard.kampung', $kam->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 text-white"><i data-lucide="eye" class="w-3.5 h-3.5"></i> Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">Belum ada {{ strtolower(label_kampung()) }} terdaftar atau belum ada usulan untuk tahun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($perKampung->hasPages())<div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">{{ $perKampung->links() }}</div>@endif
    </div>
</x-layouts.operator>