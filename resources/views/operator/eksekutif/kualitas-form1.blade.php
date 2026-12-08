<x-layouts.operator title="Kualitas Perencanaan Form 1 — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="eksekutif">
    <div class="max-w-7xl mx-auto space-y-6 pb-12">
        <div class="flex justify-between items-end">
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Kualitas Perencanaan (Form 1)</h1>
                <p class="text-sm text-slate-500 mt-1">Peringkat Kelurahan berdasarkan kelengkapan dokumen dan relevansi AI.</p>
            </div>
        </div>

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="bg-slate-50 dark:bg-white/[0.02] border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase">Peringkat</th>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase">Kelurahan</th>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase">Skor Akhir</th>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase">Relevansi AI</th>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase">Kelengkapan Teks</th>
                            <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase">Kampung</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach($kualitas as $index => $k)
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-bold text-sm
                                        {{ $index == 0 ? 'bg-amber-100 text-amber-700' : ($index == 1 ? 'bg-slate-200 text-slate-700' : ($index == 2 ? 'bg-orange-100 text-orange-700' : 'bg-slate-50 text-slate-500')) }}">
                                        {{ $index + 1 }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $k->kelurahan }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $k->kecamatan }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-lg font-black text-primary-600">{{ $k->skor_akhir }}%</div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-bold">
                                        {{ $k->skor_relevansi }}%
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-full bg-slate-200 rounded-full h-2.5 max-w-[100px]">
                                            <div class="bg-blue-600 h-2.5 rounded-full" style="width: {{ $k->skor_teks }}%"></div>
                                        </div>
                                        <span class="text-xs font-medium">{{ $k->skor_teks }}%</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-slate-700 dark:text-slate-300">
                                    {{ $k->jml_kampung }} Kampung
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.operator>