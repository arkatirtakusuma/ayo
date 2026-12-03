<div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="border-b border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Nama Dataset</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Satuan</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Sumber Default</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Jumlah Data</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center w-48">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($datasets as $ds)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="py-3 px-4">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400 text-[10px] font-bold rounded">
                                LOKAL
                            </span>
                            <span class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $ds->nama }}</span>
                        </div>
                        @if($ds->definisi)
                            <div class="text-[11px] text-slate-500 mt-1 line-clamp-2">{{ $ds->definisi }}</div>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-center text-sm text-slate-600 dark:text-slate-400">
                        {{ $ds->satuan ?? '-' }}
                    </td>
                    <td class="py-3 px-4 text-center text-sm text-slate-600 dark:text-slate-400">
                        {{ $ds->sumber_keterangan_default ?? '-' }}
                    </td>
                    <td class="py-3 px-4 text-center">
                        @if($ds->nilais_count > 0)
                            <span class="px-2 py-1 bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 text-[10px] font-bold rounded-full">
                                {{ $ds->nilais_count }} Baris
                            </span>
                        @else
                            <span class="px-2 py-1 bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-400 text-[10px] font-bold rounded-full">
                                Kosong
                            </span>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-center">
                        <div class="inline-flex items-center gap-1">
                            <a href="{{ route('operator.bappeda.sektoral.dataset-detail', $ds->id) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400 dark:hover:bg-primary-500/20 transition">
                                <i data-lucide="bar-chart-2" class="w-3 h-3"></i> Detail
                            </a>
                            <button type="button"
                                    data-action="edit"
                                    data-id="{{ $ds->id }}"
                                    data-nama="{{ $ds->nama }}"
                                    data-satuan="{{ $ds->satuan }}"
                                    data-definisi="{{ $ds->definisi }}"
                                    data-sumber-keterangan-default="{{ $ds->sumber_keterangan_default }}"
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-400 dark:hover:bg-amber-500/20 transition">
                                <i data-lucide="pencil" class="w-3 h-3"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('operator.bappeda.sektoral.dataset-lokal.hapus', $ds->id) }}" class="inline-block" onsubmit="return confirm('Hapus dataset lokal ini? Tindakan ini tidak bisa dibatalkan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-red-50 text-red-700 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20 transition">
                                    <i data-lucide="trash-2" class="w-3 h-3"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-10 text-center text-slate-500 italic">Belum ada dataset lokal. Klik "Buat Dataset Lokal" untuk memulai.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4 border-t border-slate-200 dark:border-white/5">
        {{ $datasets->links() }}
    </div>
</div>