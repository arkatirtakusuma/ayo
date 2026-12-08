<x-layouts.operator title="Analisis Kampung — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="eksekutif-analisis">
    <div class="max-w-7xl mx-auto space-y-6 pb-12">
        
        <div class="mb-8">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-600 flex items-center justify-center text-white shadow-lg shadow-purple-600/30">
                    <i data-lucide="brain-circuit" class="w-5 h-5"></i>
                </div>
                Analisis AI Perencanaan
            </h1>
            <div class="flex items-center gap-3 mt-2 ml-1">
                <p class="text-sm text-slate-500 dark:text-slate-400">Evaluasi kualitas perencanaan dan penerjemahan aspirasi warga pada Tahun {{ $tahunAktif }}</p>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 dark:bg-white/5 text-[10px] font-bold text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-white/10">
                    <i data-lucide="clock" class="w-3 h-3"></i> Terakhir: {{ $terakhirDiperbarui ? $terakhirDiperbarui->diffForHumans() : 'Belum Ada' }}
                </span>
            </div>
        </div>

        @include('operator.eksekutif._tabs')

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <div class="flex items-start justify-between mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="home" class="w-5 h-5 text-rose-500"></i>
                        Analisis Kualitas Konsep {{ label_kampung() }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">
                        AI menilai seberapa detail isian kampung dan seberapa nyambung dengan tema kelurahan.
                    </p>
                </div>
            </div>

            @if($kualitasKampung->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="bg-slate-50 dark:bg-white/5 rounded-xl p-4 border border-slate-200 dark:border-white/10 text-center">
                        <div class="text-[10px] font-bold text-slate-500 uppercase mb-1">Rata-Rata Kualitas Isian</div>
                        <div class="text-4xl font-extrabold {{ $rataKualitasKampung >= 70 ? 'text-emerald-600' : ($rataKualitasKampung >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $rataKualitasKampung }}%</div>
                    </div>
                    <div class="bg-rose-50 dark:bg-rose-500/10 rounded-xl p-4 border border-rose-200 dark:border-rose-500/20 text-center">
                        <div class="text-[10px] font-bold text-rose-700 dark:text-rose-400 uppercase mb-1">Perlu Perbaikan (Skor < 60)</div>
                        <div class="text-4xl font-extrabold text-rose-700 dark:text-rose-300">{{ $kampungAsalAsalan }}</div>
                        <div class="text-[10px] text-rose-600 dark:text-rose-400 mt-1">Kampung terindikasi isian asal-asalan</div>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10 max-h-[500px]">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10 sticky top-0">
                            <tr>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase">{{ label_kampung() }} / {{ label_kelurahan() }}</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">Kualitas</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">Keselarasan</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase">Catatan AI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach($kualitasKampung as $kampung)
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <td class="px-4 py-3">
                                        <div class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $kampung->kampung }}</div>
                                        <div class="text-[10px] text-slate-500">Kel. {{ $kampung->kelurahan }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-block px-2 py-1 rounded text-xs font-bold {{ $kampung->skor_kualitas >= 70 ? 'bg-emerald-100 text-emerald-700' : ($kampung->skor_kualitas >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                            {{ $kampung->skor_kualitas }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-block px-2 py-1 rounded text-xs font-bold {{ $kampung->skor_keselarasan >= 70 ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $kampung->skor_keselarasan }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-xs text-slate-600 dark:text-slate-400 italic">"{{ $kampung->catatan }}"</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-12 text-center bg-slate-50 dark:bg-white/[0.02] rounded-xl border border-dashed border-slate-200 dark:border-white/10">
                    <div class="w-16 h-16 bg-slate-100 dark:bg-white/5 text-slate-400 rounded-full flex items-center justify-center mb-4">
                        <i data-lucide="home" class="w-8 h-8"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Belum Ada Data</h3>
                    <p class="text-sm text-slate-500 mt-1 max-w-md">Belum ada data kampung yang dianalisis. Minta Admin menjalankan command analisis terlebih dahulu.</p>
                </div>
            @endif
        </div>
    </div>
</x-layouts.operator>