<x-layouts.operator title="Indeks Isu Prioritas — AYO" active-menu="eksekutif">
    {{-- Background koran --}}
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
        
        <div class="max-w-5xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl p-6 md:p-10">
            
            {{-- Tombol Kembali --}}
            <div class="mb-6 border-b border-slate-300 dark:border-slate-700 pb-4">
                <a href="{{ route('eksekutif.ringkasan') }}" class="inline-flex items-center gap-1.5 text-xs font-bold font-sans tracking-widest uppercase text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Laporan Utama
                </a>
            </div>

            {{-- Header Artikel --}}
            <header class="text-center mb-10">
                <h1 class="text-3xl md:text-5xl font-black font-serif text-slate-900 dark:text-white tracking-tighter uppercase mb-4 leading-tight">
                    Indeks Isu Prioritas Warga
                </h1>
                <p class="text-sm font-serif italic text-slate-600 dark:text-slate-400 max-w-3xl mx-auto">
                    Pemeringkatan seluruh isu pembangunan yang diusulkan masyarakat pada Tahun Anggaran {{ $tahunAktif }}. 
                    Total terdapat <strong>{{ number_format($totalUsulan, 0, ',', '.') }}</strong> aspirasi yang tercatat dalam sistem.
                </p>
            </header>

            {{-- Tabel Gaya Koran --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        {{-- Garis Atas & Bawah Tebal --}}
                        <tr class="border-y-2 border-slate-900 dark:border-slate-300">
                            <th class="py-3 px-2 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-center w-16">Rank</th>
                            <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest">Isu Pembangunan</th>
                            <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-center w-32">Jumlah</th>
                            <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-center w-40">Persentase</th>
                            <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-right w-32">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($semuaIsu as $index => $isu)
                            @php
                                $persen = $totalUsulan > 0 ? round(($isu->total / $totalUsulan) * 100, 1) : 0;
                                $rank = $semuaIsu->firstItem() + $index;
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition-colors group">
                                {{-- Rank --}}
                                <td class="py-4 px-2 text-center">
                                    <span class="text-2xl font-black font-serif text-slate-300 dark:text-slate-700 group-hover:text-slate-900 dark:group-hover:text-white transition-colors">
                                        {{ $rank }}
                                    </span>
                                </td>
                                
                                {{-- Nama Isu --}}
                                <td class="py-4 px-4">
                                    <div class="text-base font-bold font-serif text-slate-900 dark:text-white leading-snug">
                                        {{ $isu->nama_item_snapshot }}
                                    </div>
                                </td>
                                
                                {{-- Jumlah --}}
                                <td class="py-4 px-4 text-center">
                                    <span class="text-lg font-bold font-serif text-slate-900 dark:text-white">
                                        {{ $isu->total }}
                                    </span>
                                </td>
                                
                                {{-- Persentase (Bar Monokrom) --}}
                                <td class="py-4 px-4">
                                    <div class="flex flex-col items-center gap-1.5">
                                        <span class="text-xs font-bold font-sans text-slate-600 dark:text-slate-400">{{ $persen }}%</span>
                                        <div class="w-24 h-1.5 bg-slate-200 dark:bg-slate-700 w-full">
                                            {{-- Warna hitam pekat untuk bar --}}
                                            <div class="h-full bg-slate-900 dark:bg-white" style="width: {{ $persen }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                
                                {{-- Aksi --}}
                                <td class="py-4 px-4 text-right">
                                    <a href="{{ route('eksekutif.detail-isu', urlencode($isu->nama_item_snapshot)) }}" 
                                       class="inline-flex items-center gap-1 text-[11px] font-bold font-sans uppercase tracking-widest text-slate-900 dark:text-white border-b border-transparent hover:border-slate-900 dark:hover:border-white transition-all pb-0.5">
                                        Sebaran &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-500 font-serif italic">
                                    Belum ada data isu usulan warga untuk tahun ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Gaya Koran --}}
            @if($semuaIsu->hasPages())
                <div class="mt-8 pt-6 border-t-2 border-slate-900 dark:border-slate-300 flex justify-center">
                    {{ $semuaIsu->links() }}
                </div>
            @endif

        </div>
    </div>
</x-layouts.operator>