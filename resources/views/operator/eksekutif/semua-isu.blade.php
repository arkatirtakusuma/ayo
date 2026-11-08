<x-layouts.operator title="Semua Isu Prioritas — AYO" active-menu="eksekutif-ringkasan">
    <div class="max-w-5xl mx-auto">
        
        {{-- Header --}}
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="{{ route('eksekutif.ringkasan') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary-600 dark:text-slate-400 dark:hover:text-primary-400 transition mb-3">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Ringkasan
                </a>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Semua Isu Prioritas</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Daftar seluruh usulan warga berdasarkan frekuensi terbanyak di Tahun {{ $tahunAktif }}.
                </p>
            </div>
        </div>

        {{-- Card Tabel --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider w-16 text-center">No</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Nama Item / Isu</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-center w-32">Frekuensi</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-center w-32">Persentase</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @forelse($semuaIsu as $index => $isu)
                            @php
                                $persen = $totalUsulan > 0 ? round(($isu->total / $totalUsulan) * 100, 1) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded bg-slate-100 dark:bg-white/10 text-xs font-bold text-slate-600 dark:text-slate-400">
                                        {{ $semuaIsu->firstItem() + $index }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $isu->nama_item_snapshot }}</div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-white/5 text-slate-700 dark:text-slate-300 text-xs font-bold">
                                        {{ $isu->total }} Usulan
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-primary-50 dark:bg-primary-500/10 text-primary-700 dark:text-primary-400 text-xs font-bold">
                                        {{ $persen }}%
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('eksekutif.detail-isu', urlencode($isu->nama_item_snapshot)) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-primary-600 bg-primary-50 hover:bg-primary-100 dark:text-primary-400 dark:bg-primary-500/10 dark:hover:bg-primary-500/20 rounded-lg transition">
                                        Detail Sebaran <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                    Belum ada data usulan pada tahun ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($semuaIsu->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                    {{ $semuaIsu->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.operator>