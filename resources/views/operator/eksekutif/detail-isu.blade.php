<x-layouts.operator title="Detail Sebaran Isu — AYO" active-menu="eksekutif-ringkasan">
    <div class="max-w-5xl mx-auto">
        
        {{-- Header --}}
        <div class="mb-6">
            <a href="{{ route('eksekutif.semua-isu') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary-600 dark:text-slate-400 dark:hover:text-primary-400 transition mb-3">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Semua Isu
            </a>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Sebaran Wilayah</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Detail pengusul untuk isu <strong class="text-slate-800 dark:text-slate-200">"{{ $namaIsu }}"</strong></p>
        </div>

        {{-- Ringkasan Isu --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center text-primary-600 dark:text-primary-400 flex-shrink-0">
                    <i data-lucide="file-text" class="w-6 h-6"></i>
                </div>
                <div>
                    <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Total Usulan Isu Ini</div>
                    <div class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $totalIsu }}</div>
                </div>
            </div>
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400 flex-shrink-0">
                    <i data-lucide="map-pin" class="w-6 h-6"></i>
                </div>
                <div>
                    <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tersebar di</div>
                    <div class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $sebaranWilayah->count() }} Wilayah</div>
                </div>
            </div>
        </div>

        {{-- Card Tabel Sebaran --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider w-16 text-center">No</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Wilayah ({{ label_kelurahan() }} / {{ label_wilayah() }})</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-center w-32">Usulan</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-center w-48">Persentase dari Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @forelse($sebaranWilayah as $index => $wilayah)
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded bg-slate-100 dark:bg-white/10 text-xs font-bold text-slate-600 dark:text-slate-400">
                                        {{ $index + 1 }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $wilayah->wilayah->nama ?? '-' }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $wilayah->wilayah->induk->nama ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-white/5 text-slate-700 dark:text-slate-300 text-xs font-bold">
                                        {{ $wilayah->total }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm font-bold text-slate-900 dark:text-white w-12 text-right">{{ $wilayah->persen }}%</span>
                                        <div class="flex-1 bg-slate-100 dark:bg-white/5 h-2 rounded-full overflow-hidden">
                                            <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $wilayah->persen }}%"></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-slate-500">
                                    Belum ada data wilayah untuk isu ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.operator>