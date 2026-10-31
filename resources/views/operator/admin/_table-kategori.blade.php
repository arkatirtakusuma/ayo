<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
        <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
            <tr>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Nama Kategori</th>
                <th class="px-4 py-3 text-center">Jumlah Item</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @forelse($kategoris as $kat)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-3 font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $kat->kode_kategori ?? '-' }}</td>
                    <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $kat->nama_kategori }}</td>
                    
                    {{-- Kolom Jumlah Item --}}
                    <td class="px-4 py-3 text-center">
                        <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full bg-slate-100 dark:bg-white/10 text-xs font-bold text-slate-700 dark:text-slate-300">
                            {{ $kat->items_count }} Item
                        </span>
                    </td>

                    <td class="px-4 py-3">
                        <span class="text-xs font-semibold {{ $kat->aktif ? 'text-emerald-600' : 'text-red-500' }}">
                            {{ $kat->aktif ? 'Aktif' : 'Non-Aktif' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex justify-end gap-2 items-center">
                            {{-- Tombol Detail --}}
                            <a href="{{ route('operator.bappeda.kategori.show', $kat->id) }}" class="p-1.5 text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-white/10 rounded transition" title="Lihat Item Kamus">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </a>

                            <form method="POST" action="{{ route('operator.bappeda.kategori.toggle', $kat->id) }}" class="inline-block m-0 p-0">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2 py-1 text-[10px] font-semibold rounded bg-slate-100 hover:bg-slate-200 dark:bg-white/10 dark:hover:bg-white/20 transition">
                                    {{ $kat->aktif ? 'Off' : 'On' }}
                                </button>
                            </form>
                            
                            <form method="POST" action="{{ route('operator.bappeda.kategori.destroy', $kat->id) }}" onsubmit="return confirm('Yakin ingin menghapus kategori ini?');" class="inline-block m-0 p-0">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 rounded transition" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada data kategori.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($kategoris->hasPages())
    <div class="p-4 border-t border-slate-200 dark:border-white/5">{{ $kategoris->appends(request()->query())->links() }}</div>
@endif