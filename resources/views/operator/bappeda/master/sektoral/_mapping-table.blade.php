<div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="border-b border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest w-1/3">Kategori Item</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Dataset Terpetakan</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center w-32">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($kategoris as $kat)
                @php
                    $katMappings = $mappings->get($kat->id) ?? collect();
                    $mappingData = $katMappings->map(function($m) {
                        return [
                            'id' => $m->id,
                            'dataset_id' => $m->sektoral_dataset_id,
                            'dataset_nama' => $m->dataset->nama ?? 'Unknown',
                            'relevansi' => $m->relevansi,
                            'catatan' => $m->catatan
                        ];
                    })->values();
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="py-3 px-4">
                        <div class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $kat->nama_kategori }}</div>
                        <div class="text-[10px] text-slate-500 font-mono mt-1">{{ $kat->kode_kategori ?? 'Tanpa Kode' }}</div>
                    </td>
                    <td class="py-3 px-4">
                        <div class="flex flex-wrap gap-1">
                            @forelse($katMappings as $map)
                                @php
                                    $color = $map->relevansi >= 80 ? 'emerald' : ($map->relevansi >= 50 ? 'amber' : 'slate');
                                @endphp
                                <span class="px-2 py-1 bg-{{ $color }}-100 text-{{ $color }}-700 dark:bg-{{ $color }}-500/20 dark:text-{{ $color }}-400 text-[10px] font-bold rounded border border-{{ $color }}-200 dark:border-{{ $color }}-500/30" title="{{ $map->catatan }}">
                                    {{ $map->dataset->nama ?? 'Unknown' }} ({{ $map->relevansi }})
                                </span>
                            @empty
                                <span class="text-xs text-slate-400 italic">Belum ada pemetaan</span>
                            @endforelse
                        </div>
                    </td>
                    <td class="py-3 px-4 text-center">
                        <button @click="openModal({{ $kat->id }}, '{{ addslashes($kat->nama_kategori) }}', {{ json_encode($mappingData) }})" class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400 dark:hover:bg-primary-500/20 transition">
                            <i data-lucide="settings" class="w-3 h-3"></i> Kelola
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="py-10 text-center text-slate-500 italic">Tidak ada kategori yang cocok dengan pencarian.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4 border-t border-slate-200 dark:border-white/5">
        {{ $kategoris->links() }}
    </div>
</div>