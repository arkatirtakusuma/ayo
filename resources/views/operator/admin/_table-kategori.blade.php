<div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
        <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
            <tr>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-center w-20">Kode</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Nama Kategori</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-center w-32">Item Kamus</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Sasaran RPJMD</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-center w-24">Status</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-right w-36">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @forelse($kategoris as $kat)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                    <td class="px-4 py-4 text-center">
                        <span class="inline-flex items-center justify-center px-2 py-1 rounded bg-slate-100 dark:bg-white/10 text-xs font-bold text-slate-700 dark:text-slate-300 font-mono">
                            {{ $kat->kode_kategori }}
                        </span>
                    </td>
                    <td class="px-4 py-4">
                        <a href="{{ route('operator.bappeda.kategori.show', $kat->id) }}" class="text-sm font-semibold text-slate-900 dark:text-white hover:text-primary-600 transition">
                            {{ $kat->nama_kategori }}
                        </a>
                    </td>
                    <td class="px-4 py-4 text-center">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-400 text-xs font-bold">
                            {{ $kat->items_count }} Item
                        </span>
                    </td>
                    
                    {{-- KOLOM SASARAN --}}
                    <td class="px-4 py-4">
                        <div class="flex flex-col gap-3">
                            {{-- 1. Bagian Utama --}}
                            @if($kat->visiMisi)
                                <div>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] uppercase tracking-wider font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-400 mb-1">
                                        Utama
                                    </span>
                                    <div class="text-xs font-medium text-slate-700 dark:text-slate-300 leading-relaxed">
                                        {{ $kat->visiMisi->kode ? $kat->visiMisi->kode . ' - ' : '' }}{{ $kat->visiMisi->nama }}
                                    </div>
                                </div>
                            @else
                                <div>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] uppercase tracking-wider font-bold bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400 mb-1">
                                        Utama
                                    </span>
                                    <div class="text-[10px] text-slate-400 italic">Belum di-tag</div>
                                </div>
                            @endif

                            {{-- 2. Bagian Lainnya (Jika Ada) --}}
                            @if($kat->sasaranSekunder && $kat->sasaranSekunder->count() > 0)
                                <div>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] uppercase tracking-wider font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400 mb-1">
                                        Lainnya
                                    </span>
                                    <div class="flex flex-col gap-1">
                                        @foreach($kat->sasaranSekunder as $sekunder)
                                            <div class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                                                {{ $sekunder->kode ? $sekunder->kode . ' - ' : '' }}{{ $sekunder->nama }}
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </td>

                    <td class="px-4 py-4 text-center">
                        @if($kat->aktif)
                            <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400">Aktif</span>
                        @else
                            <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400">Nonaktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-4 text-right space-x-1 whitespace-nowrap">
                        {{-- 1. Tombol View/Detail (Mata) --}}
                        <a href="{{ route('operator.bappeda.kategori.show', $kat->id) }}" class="inline-block text-blue-500 hover:text-blue-700 transition" title="Lihat Detail Kategori">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </a>

                        {{-- 2. Tombol Edit (Pensil) --}}
                        <button type="button" @click="openEditModal({{ json_encode($kat) }})" class="p-1.5 text-primary-500 hover:text-primary-700 transition" title="Edit Kategori">
                            <i data-lucide="pencil" class="w-4 h-4"></i>
                        </button>

                        {{-- 3. Tombol Toggle Aktif (Power) --}}
                        <form action="{{ route('operator.bappeda.kategori.toggle', $kat->id) }}" method="POST" class="inline-block">
                            @csrf @method('PATCH')
                            <button type="submit" class="p-1.5 {{ $kat->aktif ? 'text-amber-500 hover:text-amber-700' : 'text-emerald-500 hover:text-emerald-700' }} transition" title="{{ $kat->aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                <i data-lucide="{{ $kat->aktif ? 'power' : 'power-circle' }}" class="w-4 h-4"></i>
                            </button>
                        </form>

                        {{-- 4. Tombol Hapus (Tempat Sampah) --}}
                        <form action="{{ route('operator.bappeda.kategori.destroy', $kat->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus kategori ini?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="p-1.5 text-red-500 hover:text-red-700 transition" title="Hapus">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada data kategori.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($kategoris->hasPages())
    <div class="p-4 border-t border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
        {{ $kategoris->links() }}
    </div>
@endif