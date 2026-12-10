<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
        <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
            <tr>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Nama Item Kamus</th>
                <th class="px-4 py-3">Kategori</th>
                <th class="px-4 py-3 text-center">Penggunaan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @forelse($items as $item)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-3 font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $item->kode }}</td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-slate-900 dark:text-white">{{ $item->nama_item }}</div>
                        
                        {{-- TAMBAHAN: INFO KEWENANGAN & SKPD (Mengikuti logika kamus-show) --}}
                        @php
                            $krit = $item->kriteria->first();
                            $kewenanganVal = $krit?->kewenangan_hasil?->value;
                            $skpdPelaksana = $krit?->skpdPelaksana;
                        @endphp
                        
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1">
                            <span class="font-semibold">Kewenangan:</span> 
                            @if ($kewenanganVal === 'SKPD')
                                SKPD - {{ $skpdPelaksana?->singkatan ?? $skpdPelaksana?->nama ?? 'Belum ditentukan' }}
                            @elseif ($kewenanganVal === 'KELURAHAN')
                                {{ label_kelurahan() }}
                            @elseif ($kewenanganVal === 'KECAMATAN')
                                {{ label_wilayah() }}
                            @elseif ($kewenanganVal)
                                {{ $kewenanganVal }}
                            @else
                                -
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3 text-xs">{{ $item->kategori?->nama_kategori ?? '-' }}</td>
                    
                    {{-- Kolom Penggunaan --}}
                    <td class="px-4 py-3 text-center">
                        @if($item->usulan_count > 0)
                            <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                                {{ $item->usulan_count }} Usulan
                            </span>
                        @else
                            <span class="text-xs text-slate-400">-</span>
                        @endif
                    </td>

                    <td class="px-4 py-3">
                        <div class="flex flex-col gap-1">
                            <span class="text-xs font-semibold {{ $item->aktif ? 'text-emerald-600' : 'text-red-500' }}">
                                {{ $item->aktif ? 'Aktif' : 'Non-Aktif' }}
                            </span>
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-400 w-fit">
                                {{ $item->status_perubahan }}
                            </span>
                        </div>
                    </td>
                    
                    <td class="px-4 py-3 text-right">
                        <div class="flex justify-end gap-2 items-center">
                            {{-- Detail --}}
                            <a href="{{ route('operator.bappeda.kamus.show', $item->id) }}" class="p-1.5 text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-white/10 rounded transition" title="Lihat Detail">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </a>
                            
                            @if (! ($isReadonly ?? false))
                                {{-- Edit --}}
                                <a href="{{ route('operator.bappeda.kamus.edit', $item->id) }}" class="p-1.5 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-500/10 rounded transition" title="Edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path></svg>
                                </a>

                                {{-- Hapus --}}
                                <form method="POST" action="{{ route('operator.bappeda.kamus.destroy', $item->id) }}" onsubmit="return confirm('Yakin ingin menghapus item ini?');" class="inline-block m-0 p-0">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 rounded transition" title="Hapus">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                    </button>
                                </form>
                            @else
                                <span class="text-[10px] text-slate-400 italic">Terkunci</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Data item kamus tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($items->hasPages())
    <div class="p-4 border-t border-slate-200 dark:border-white/5">{{ $items->appends(request()->query())->links() }}</div>
@endif