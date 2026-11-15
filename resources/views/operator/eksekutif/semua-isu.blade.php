<x-layouts.operator title="Semua Isu Prioritas — AYO" active-menu="eksekutif">
    <div class="max-w-5xl mx-auto space-y-6 pb-12">
        
        {{-- Header --}}
        <div class="mb-6">
            <a href="{{ route('eksekutif.ringkasan') }}" class="inline-flex items-center gap-2 text-sm font-bold text-slate-500 hover:text-primary-600 transition mb-4">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Ringkasan
            </a>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Semua Isu Prioritas Warga
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">
                Pemeringkatan seluruh isu pembangunan yang diusulkan masyarakat pada Tahun Anggaran {{ $tahunAktif }}. Total ada <strong>{{ number_format($totalUsulan, 0, ',', '.') }}</strong> usulan warga.
            </p>
        </div>

        {{-- Tabel Isu --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase text-center w-20">Rank</th>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase">Nama Isu / Item Kamus</th>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase text-center w-36">Jumlah</th>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase text-center w-32">Persentase</th>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase text-center w-32">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @forelse($semuaIsu as $index => $isu)
                            @php
                                // Hitung persentase
                                $persen = $totalUsulan > 0 ? round(($isu->total / $totalUsulan) * 100, 1) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-black text-xs {{ ($semuaIsu->currentPage() == 1 && $index < 3) ? 'bg-primary-100 text-primary-700 border border-primary-300' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $semuaIsu->firstItem() + $index }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white leading-snug">
                                        {{ $isu->nama_item_snapshot }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-sm font-bold border border-indigo-200">
                                        {{ $isu->total }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    {{-- Tampilan Persentase dengan progress bar kecil --}}
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="text-sm font-bold text-slate-700 dark:text-slate-300">{{ $persen }}%</span>
                                        <div class="w-16 h-1.5 bg-slate-100 dark:bg-white/10 rounded-full overflow-hidden">
                                            <div class="h-full bg-indigo-500 rounded-full" style="width: {{ $persen }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <a href="{{ route('eksekutif.detail-isu', urlencode($isu->nama_item_snapshot)) }}" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-primary-600 bg-primary-50 hover:bg-primary-100 rounded-lg transition">
                                        Sebaran <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-500">
                                    Belum ada data isu usulan warga untuk tahun ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($semuaIsu->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                    {{ $semuaIsu->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.operator>