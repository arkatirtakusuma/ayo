<div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="border-b border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Produsen Data</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Status Prioritas</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Jumlah Dataset</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center">Status Sync</th>
                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-center w-48">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($opds as $opd)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="py-3 px-4">
                        <a href="{{ route('operator.bappeda.sektoral.datasets', $opd->id) }}" class="text-sm font-bold text-slate-600 dark:text-slate-400 hover:underline">
                            {{ $opd->nama }}
                        </a>
                        <div class="text-[10px] text-slate-500 font-mono mt-1">{{ $opd->id_api_satudata ?? 'Belum ada ID API' }}</div>
                    </td>
                    <td class="py-3 px-4 text-center">
                        @if($opd->is_prioritas)
                            <span class="px-2 py-1 bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 text-[10px] font-bold rounded-full uppercase tracking-widest">Prioritas</span>
                        @else
                            <span class="px-2 py-1 bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400 text-[10px] font-bold rounded-full uppercase tracking-widest">Non-Prioritas</span>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-center">
                        <a href="{{ route('operator.bappeda.sektoral.datasets', $opd->id) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-400 hover:bg-primary-100 dark:hover:bg-primary-500/20 transition text-xs font-bold">
                            {{ number_format($opd->datasets_count ?? 0, 0, ',', '.') }} dataset
                        </a>
                    </td>
                    <td class="py-3 px-4 text-center">
                        @if($opd->diambil_pada)
                            <span class="text-[10px] text-emerald-600 font-semibold">
                                <i data-lucide="check" class="w-3 h-3 inline"></i> 
                                {{ $opd->diambil_pada->format('d/m/y H:i') }}
                            </span>
                        @else
                            <span class="text-[10px] text-slate-400 italic">Belum Sinkronisasi</span>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <button type="button" 
                                    data-action="toggle-priority" 
                                    data-url="{{ route('operator.bappeda.sektoral.toggle', $opd->id) }}"
                                    class="text-[10px] font-semibold px-2 py-1 rounded border {{ $opd->is_prioritas ? 'border-amber-300 text-amber-600 hover:bg-amber-50' : 'border-primary-300 text-primary-600 hover:bg-primary-50' }}">
                                {{ $opd->is_prioritas ? 'Batal Prioritas' : 'Set Prioritas' }}
                            </button>
                            
                            @if($opd->id_api_satudata)
                            <form method="POST" action="{{ route('operator.bappeda.sektoral.sync') }}" class="m-0">
                                @csrf
                                <input type="hidden" name="opd_id" value="{{ $opd->id }}">
                                <button type="submit" class="text-[10px] font-semibold px-2 py-1 rounded border border-slate-300 text-slate-600 hover:bg-slate-100" title="Sync Hanya OPD Ini">
                                    Sync
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-10 text-center text-slate-500 italic">Tidak ada data produsen data yang cocok dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    
    <!-- Pagination -->
    <div class="p-4 border-t border-slate-200 dark:border-white/5">
        {{ $opds->links() }}
    </div>
</div>