<div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="border-b border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Judul Tabel BPS</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Subjek</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Terakhir Sync</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center w-64">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($mappings as $m)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="py-3 px-4">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400 text-[10px] font-bold rounded">BPS</span>
                            <span class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $m->table_title }}</span>
                        </div>
                        <div class="text-[10px] text-slate-500 font-mono mt-1">ID Tabel: {{ $m->table_id }}</div>
                    </td>
                    <td class="py-3 px-4 text-center text-sm text-slate-600 dark:text-slate-400">
                        {{ $m->subject_name ?? '-' }}
                    </td>
                    <td class="py-3 px-4 text-center">
                        @if($m->last_synced_at)
                            <span class="text-xs text-emerald-600 font-semibold">{{ $m->last_synced_at->format('d/m/y H:i') }}</span>
                        @else
                            <span class="text-xs text-slate-400 italic">Belum pernah</span>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-center">
                        <div class="inline-flex gap-1.5">
                            <form method="POST" action="{{ route('operator.bappeda.sektoral.bps.sync', $m->id) }}" onsubmit="return confirm('Sync data tabel BPS ini sekarang?')" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 transition">
                                    <i data-lucide="refresh-cw" class="w-3 h-3"></i> Sync
                                </button>
                            </form>
                            @if($m->sektoral_dataset_id)
                                <a href="{{ route('operator.bappeda.sektoral.dataset-detail', $m->sektoral_dataset_id) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400 transition">
                                    <i data-lucide="eye" class="w-3 h-3"></i> Detail
                                </a>
                            @endif
                            <form method="POST" action="{{ route('operator.bappeda.sektoral.bps.hapus', $m->id) }}" onsubmit="return confirm('Hapus dataset BPS ini? Semua data nilai terkait akan dihapus permanen.')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition">
                                    <i data-lucide="trash-2" class="w-3 h-3"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-10 text-center text-slate-500 italic">Belum ada tabel BPS yang ditambahkan. Klik "Tambah Dataset BPS" untuk mulai.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4 border-t border-slate-200 dark:border-white/5">
        {{ $mappings->links() }}
    </div>
</div>