<div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="border-b border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Nama Dataset</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Satuan</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Jumlah Data</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center w-32">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($datasets as $ds)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="py-3 px-4">
                        <div class="flex items-center gap-2 flex-wrap">
                            @if($ds->sumber === 'LOKAL')
                                <span class="px-2 py-0.5 bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400 text-[10px] font-bold rounded">
                                    LOKAL
                                </span>
                            @else
                                <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 text-[10px] font-bold rounded">
                                    API
                                </span>
                            @endif
                            <span class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $ds->nama }}</span>
                        </div>
                        <div class="text-[10px] text-slate-500 font-mono mt-1">{{ $ds->id_api_satudata ?? 'Tanpa ID API' }}</div>
                    </td>
                    <td class="py-3 px-4 text-center text-sm text-slate-600 dark:text-slate-400">
                        {{ $ds->satuan ?? '-' }}
                    </td>
                    <td class="py-3 px-4 text-center">
                        @if($ds->nilais_count > 0)
                            <span class="px-2 py-1 bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 text-[10px] font-bold rounded-full">
                                {{ $ds->nilais_count }} Baris
                            </span>
                        @else
                            <span class="px-2 py-1 bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400 text-[10px] font-bold rounded-full">
                                Kosong
                            </span>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-center">
                        <div class="inline-flex gap-1.5">
                            <a href="{{ route('operator.bappeda.sektoral.dataset-detail', $ds->id) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400 dark:hover:bg-primary-500/20 transition">
                                <i data-lucide="bar-chart-2" class="w-3 h-3"></i> Detail
                            </a>
                            @if($ds->id_api_satudata)
                                <form method="POST" action="{{ route('operator.bappeda.sektoral.dataset.sync', $ds->id) }}" onsubmit="return confirm('Sync dataset \'{{ addslashes($ds->nama) }}\' dari API Satu Data? Data manual tidak akan tertimpa.')" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20 transition" title="Sync dari API">
                                        <i data-lucide="refresh-cw" class="w-3 h-3"></i> Sync
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-10 text-center text-slate-500 italic">Tidak ada dataset yang cocok dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    
    <div class="p-4 border-t border-slate-200 dark:border-white/5">
        {{ $datasets->links() }}
    </div>
</div>