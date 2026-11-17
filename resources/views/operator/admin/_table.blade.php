<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
        <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
            <tr>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Nama Wilayah</th>
                <th class="px-4 py-3">Level</th>
                <th class="px-4 py-3">Induk Wilayah</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @forelse($wilayah as $w)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-3 font-mono text-xs">{{ $w->kode }}</td>
                    <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $w->nama }}</td>
                    <td class="px-4 py-3">
                        @if($w->level === 'KECAMATAN')
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 dark:bg-blue-500/10 dark:text-blue-400">
                                {{ label_wilayah() }}
                            </span>
                        @elseif($w->level === 'KELURAHAN')
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-400">
                                {{ label_kelurahan() }}
                            </span>
                        @else
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-500/10 dark:text-amber-400">
                                {{ label_kampung() }}
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $w->induk?->nama ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <span class="text-xs font-semibold {{ $w->aktif ? 'text-emerald-600' : 'text-red-500' }}">
                            {{ $w->aktif ? 'Aktif' : 'Non-Aktif' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex justify-end gap-2 items-center">
                            {{-- Tombol Toggle Status --}}
                            <form method="POST" action="{{ route('operator.bappeda.wilayah.toggle', $w->id) }}" class="inline-block m-0 p-0">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2 py-1 text-[10px] font-semibold rounded bg-slate-100 hover:bg-slate-200 dark:bg-white/10 dark:hover:bg-white/20 transition" title="Ubah Status">
                                    {{ $w->aktif ? 'Non-aktifkan' : 'Aktifkan' }}
                                </button>
                            </form>

                            {{-- ✅ TOMBOL EDIT (Anti Bug Kutip dengan data-wilayah) --}}
                            <button type="button" 
                                    data-wilayah="{{ json_encode($w) }}"
                                    @click="openEditModal(JSON.parse($el.dataset.wilayah))" 
                                    class="p-1.5 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-500/10 rounded transition" 
                                    title="Edit">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path></svg>
                            </button>
                            
                            {{-- Tombol Hapus --}}
                            <form method="POST" action="{{ route('operator.bappeda.wilayah.destroy', $w->id) }}" onsubmit="return confirm('Yakin ingin menghapus data ini?');" class="inline-block m-0 p-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 rounded transition" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">Data tidak ditemukan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($wilayah->hasPages())
    <div class="p-4 border-t border-slate-200 dark:border-white/5">
        {{ $wilayah->appends(request()->query())->links() }}
    </div>
@endif