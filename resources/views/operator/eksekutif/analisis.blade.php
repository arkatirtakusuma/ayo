<x-layouts.operator title="Analisis AI — AYO" activeMenu="eksekutif-analisis">
    <div class="max-w-7xl mx-auto space-y-6">
        
        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-600 flex items-center justify-center text-white shadow-lg shadow-purple-600/30">
                    <i data-lucide="brain-circuit" class="w-5 h-5"></i>
                </div>
                Analisis AI Perencanaan
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 ml-1">
                Evaluasi kualitas perencanaan dan penerjemahan aspirasi warga pada Tahun {{ $tahunAktif }}
            </p>
        </div>

        {{-- SECTION 1: KUALITAS PERENCANAAN (Tidak Berubah) --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <div class="flex items-start justify-between mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="target" class="w-5 h-5 text-purple-500"></i>
                        Kualitas Perencanaan (Form 1 vs Form 2)
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Mengukur relevansi teks usulan warga terhadap Konsep/Tema Kelurahan menggunakan AI Semantic Search.</p>
                </div>
            </div>

            @if($totalDievaluasi > 0)
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-slate-50 dark:bg-white/5 rounded-xl p-4 text-center border border-slate-200 dark:border-white/10">
                        <div class="text-[10px] font-bold text-slate-500 uppercase mb-2">Skor Rata-Rata</div>
                        <div class="text-4xl font-extrabold {{ $avgSkor >= 80 ? 'text-emerald-600' : ($avgSkor >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $avgSkor }}%</div>
                        <div class="text-[10px] text-slate-500 mt-1">Dari {{ $totalDievaluasi }} usulan</div>
                    </div>
                    <div class="bg-emerald-50 dark:bg-emerald-500/10 rounded-xl p-4 border border-emerald-200 dark:border-emerald-500/20 text-center">
                        <div class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase mb-2">Sangat Relevan</div>
                        <div class="text-3xl font-extrabold text-emerald-700 dark:text-emerald-300">{{ $sangatRelevan }}</div>
                        <div class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-1">{{ $persenSangat }}% dari total</div>
                    </div>
                    <div class="bg-amber-50 dark:bg-amber-500/10 rounded-xl p-4 border border-amber-200 dark:border-amber-500/20 text-center">
                        <div class="text-[10px] font-bold text-amber-700 dark:text-amber-400 uppercase mb-2">Cukup Relevan</div>
                        <div class="text-3xl font-extrabold text-amber-700 dark:text-amber-300">{{ $cukup }}</div>
                        <div class="text-[10px] text-amber-600 dark:text-amber-400 mt-1">{{ $persenCukup }}% dari total</div>
                    </div>
                    <div class="bg-red-50 dark:bg-red-500/10 rounded-xl p-4 border border-red-200 dark:border-red-500/20 text-center">
                        <div class="text-[10px] font-bold text-red-700 dark:text-red-400 uppercase mb-2">Kurang Relevan</div>
                        <div class="text-3xl font-extrabold text-red-700 dark:text-red-300">{{ $kurang }}</div>
                        <div class="text-[10px] text-red-600 dark:text-red-400 mt-1">{{ $persenKurang }}% dari total</div>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-3">Detail Skor per Kelurahan</h3>
                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                                <tr>
                                    <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase">Kelurahan</th>
                                    <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase">Kecamatan</th>
                                    <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center">Dievaluasi</th>
                                    <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center">Skor Rata-Rata</th>
                                    <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center">Kategori</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                @foreach($perKelurahan as $kel)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                        <td class="px-4 py-3 text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $kel->kelurahan }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-400">{{ $kel->kecamatan }}</td>
                                        <td class="px-4 py-3 text-center text-xs font-bold text-slate-700 dark:text-slate-300">{{ $kel->total_dievaluasi }}</td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="text-sm font-extrabold {{ $kel->avg_skor >= 80 ? 'text-emerald-600' : ($kel->avg_skor >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $kel->avg_skor }}%</span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if($kel->kategori === 'SANGAT_RELEVAN')
                                                <span class="px-2 py-1 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400">Sangat Relevan</span>
                                            @elseif($kel->kategori === 'CUKUP')
                                                <span class="px-2 py-1 rounded text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400">Cukup</span>
                                            @else
                                                <span class="px-2 py-1 rounded text-[10px] font-bold bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400">Kurang</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-12 text-center bg-slate-50 dark:bg-white/[0.02] rounded-xl border border-dashed border-slate-200 dark:border-white/10">
                    <div class="w-16 h-16 bg-slate-100 dark:bg-white/5 text-slate-400 rounded-full flex items-center justify-center mb-4">
                        <i data-lucide="sparkles" class="w-8 h-8"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Belum Ada Analisis</h3>
                    <p class="text-sm text-slate-500 mt-1 max-w-md">Data relevansi Form 1 vs Form 2 belum tersedia. Minta Koordinator Bappeda untuk menjalankan analisis di menu <strong>Kualitas Perencanaan</strong> terlebih dahulu.</p>
                </div>
            @endif
        </div>

        {{-- SECTION 2: PENERJEMAHAN ASPIRASI AI (TAMPILAN BARU) --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <div class="flex items-start justify-between mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="compass" class="w-5 h-5 text-indigo-500"></i>
                        Penerjemahan Aspirasi Warga ke Misi RPJMD
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">
                        AI mencocokkan teks usulan dengan Definisi Operasional & Keywords Misi. Total {{ number_format($totalUsulanAll) }} usulan warga.
                    </p>
                </div>
            </div>

            <div class="space-y-4">
                @foreach($misiStats as $misi)
                    <div class="p-4 rounded-xl border border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                        <div class="flex items-start justify-between gap-4 mb-2">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <i data-lucide="target" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider mb-1">Misi</div>
                                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200 leading-snug">{{ $misi->nama }}</div>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-xl font-extrabold text-blue-600 dark:text-blue-400">{{ $misi->persen_ai }}%</div>
                                <div class="text-[10px] text-slate-500">{{ $misi->total_usulan_ai }} usulan</div>
                            </div>
                        </div>
                        <div class="w-full bg-slate-200 dark:bg-white/10 h-2 rounded-full overflow-hidden mt-1">
                            <div class="h-full bg-gradient-to-r from-blue-400 to-blue-600 rounded-full" style="width: {{ min(100, $misi->persen_ai) }}%"></div>
                        </div>
                    </div>
                @endforeach

                {{-- Card Khusus: Belum Terpetakan --}}
                @if($usulanBelumTerpetakan > 0)
                    <div class="p-4 rounded-xl border border-dashed border-amber-300 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/5 mt-6">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider mb-1">Belum Terpetakan</div>
                                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200 leading-snug">
                                        Usulan yang belum memiliki kecocokan teks dengan Misi manapun.
                                    </div>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-xl font-extrabold text-amber-600 dark:text-amber-400">{{ $persenBelumTerpetakan }}%</div>
                                <div class="text-[10px] text-slate-500">{{ $usulanBelumTerpetakan }} usulan</div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

    </div>
</x-layouts.operator>