<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
        <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
            <tr>
                <th class="px-4 py-3">Kode & Nama Item</th>
                <th class="px-4 py-3">Hierarki SIPD</th>
                <th class="px-4 py-3">Kewenangan</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @forelse($items as $item)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-3">
                        <div class="font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $item->kode_ayo }}</div>
                        <div class="font-medium text-slate-900 dark:text-white">{{ $item->nama_item }}</div>
                        <div class="flex gap-1 mt-1">
                            <span class="text-xs font-semibold {{ $item->aktif ? 'text-emerald-600' : 'text-red-500' }}">
                                {{ $item->aktif ? 'Aktif' : 'Non-Aktif' }}
                            </span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-white/10">
                                {{ $item->status_perubahan }}
                            </span>
                        </div>
                    </td>
                    
                    {{-- Hierarki SIPD --}}
                    <td class="px-4 py-3 text-[11px] leading-tight space-y-0.5">
                        @php
                    $kategori = $item->kategori;
                    $subKegiatan = $kategori?->subKegiatan;
                    $kegiatan = $subKegiatan?->kegiatan;
                    $program = $kegiatan?->program;
                    $bidang = $program?->bidangUrusan;
                @endphp
                
                @if($bidang)
                    <div class="text-slate-500"><strong>BU:</strong> {{ $bidang->nama }}</div>
                @endif
                @if($program)
                    <div class="text-slate-500"><strong>Prog:</strong> {{ $program->nama }}</div>
                @endif
                @if($kegiatan)
                    <div class="text-slate-500"><strong>Keg:</strong> {{ $kegiatan->nama }}</div>
                @endif
                @if($kategori)
                    <div class="text-primary-600 dark:text-primary-400 font-semibold mt-1">Kat: {{ $kategori->nama_kategori }}</div>
                @else
                    <div class="text-red-500">Kategori tidak ditemukan</div>
                @endif
                    </td>

                    {{-- Kewenangan (Dari relasi kriteria) --}}
                    <td class="px-4 py-3 text-xs">
                        @forelse($item->kriteria as $krit)
                            <span class="inline-block mb-1 px-2 py-0.5 rounded text-[10px] font-bold
                                {{ $krit->kewenangan === 'KELURAHAN' ? 'bg-amber-100 text-amber-800' : ($krit->kewenangan === 'KECAMATAN' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800') }}">
                                {{ $krit->kewenangan }}
                            </span>
                        @empty
                            <span class="text-slate-400 italic">Belum diatur</span>
                        @endforelse
                    </td>

                    <td class="px-4 py-3 text-right">
                        <div class="flex justify-end gap-1 items-center">
                            {{-- Tombol View --}}
                            <a href="{{ route('operator.bappeda.kamus.show', $item->id) }}" class="p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-white/10 rounded transition" title="Lihat Detail">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </a>
                            
                            {{-- Tombol Edit --}}
                            <a href="{{ route('operator.bappeda.kamus.edit', $item->id) }}" class="p-1.5 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-500/10 rounded transition" title="Edit">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path></svg>
                            </a>

                            {{-- Tombol Delete --}}
                            <form method="POST" action="{{ route('operator.bappeda.kamus.destroy', $item->id) }}" onsubmit="return confirm('Yakin ingin menghapus item ini?');" class="inline-block m-0 p-0">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 rounded transition" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Data item kamus tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($items->hasPages())
    <div class="p-4 border-t border-slate-200 dark:border-white/5">
        {{ $items->appends(request()->query())->links() }}
    </div>
@endif