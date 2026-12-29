<x-layouts.operator title="Detail Kelurahan {{ $kelurahan->nama }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="dashboard-bappeda">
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

    {{-- PEMBUNGKUS TABEL DENGAN TAB --}}
    <div x-data="{ tab: 'wilayah' }" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        
        {{-- HEADER TABEL & TAB SWITCHER --}}
        <div class="px-6 py-3 md:px-8 pt-5 border-b border-slate-200 dark:border-white/10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-2 md:mb-0">
                <i data-lucide="map-pin" class="w-5 h-5 text-orange-500"></i> Pergerakan Usulan
            </h3>
            
            {{-- Tombol Tab --}}
            <div class="flex items-center gap-1 bg-slate-100 dark:bg-white/5 p-1 rounded-xl self-start">
                <button @click="tab = 'wilayah'" :class="tab === 'wilayah' ? 'bg-white dark:bg-slate-700 text-primary-600 dark:text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'" class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all">
                    Sebaran Wilayah
                </button>
                <button @click="tab = 'kamus'" :class="tab === 'kamus' ? 'bg-white dark:bg-slate-700 text-primary-600 dark:text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'" class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all">
                    Sebaran Kategori Kamus
                </button>
            </div>
        </div>

        {{-- TABEL 1: SEBARAN WILAYAH (KAMPUNG) --}}
        <div x-show="tab === 'wilayah'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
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
                                <td class="px-6 py-3 text-right font-mono">{{ number_format($kam->total_usulan) }}</td>
                                <td class="px-6 py-3 text-right font-mono text-slate-500 whitespace-nowrap">{{ number_format($kam->total_anggaran_usulan ?? 0, 0, ',', '.') }}</td>
                                <td class="px-6 py-3 text-right font-mono text-emerald-600 whitespace-nowrap">{{ number_format($kam->total_anggaran_disetujui ?? 0, 0, ',', '.') }}</td>
                                <td class="px-6 md:px-8 py-3 text-right">
                                    <a href="{{ route('dashboard.kampung', $kam->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">Belum ada data kampung.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($perKampung->hasPages())<div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">{{ $perKampung->links() }}</div>@endif
        </div>

        {{-- TABEL 2: SEBARAN KATEGORI KAMUS --}}
        <div x-show="tab === 'kamus'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">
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
                                <td class="px-6 py-3 text-right font-mono">{{ number_format($kat->total_usulan) }}</td>
                                <td class="px-6 py-3 text-right font-mono text-slate-500 whitespace-nowrap">{{ number_format($kat->total_anggaran_usulan ?? 0, 0, ',', '.') }}</td>
                                <td class="px-6 py-3 text-right font-mono text-emerald-600 whitespace-nowrap">{{ number_format($kat->total_anggaran_disetujui ?? 0, 0, ',', '.') }}</td>
                                <td class="px-6 md:px-8 py-3 text-right">
                                    <a href="{{ route('dashboard.kategori-kamus-kelurahan', ['kelurahan' => $kelurahan->id, 'kategori' => $kat->id_kategori ?? 'null']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition">
                                        <i data-lucide="list" class="w-3.5 h-3.5"></i> Lihat Sebaran
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">Belum ada kategori kamus.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.operator>