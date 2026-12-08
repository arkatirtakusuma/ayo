<x-layouts.operator title="Log Sinkronisasi Sektoral — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Riwayat Sinkronisasi</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Catatan aktivitas penarikan data dari Satu Data Jogja.</p>
        </div>
        <a href="{{ route('operator.bappeda.sektoral.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-white/5 hover:bg-slate-200 px-4 py-2 text-sm font-semibold transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
        </a>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                    <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Waktu</th>
                    <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Status</th>
                    <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Pesan</th>
                    <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-right">Durasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($logs as $log)
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                        <td class="py-3 px-4 text-sm text-slate-700 dark:text-slate-300">
                            {{ $log->created_at->format('d M Y H:i:s') }}
                        </td>
                        <td class="py-3 px-4">
                            @if($log->status === 'SUCCESS')
                                <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-[10px] font-bold rounded-full">SUCCESS</span>
                            @elseif($log->status === 'FAILED')
                                <span class="px-2 py-1 bg-red-100 text-red-700 text-[10px] font-bold rounded-full">FAILED</span>
                            @else
                                <span class="px-2 py-1 bg-amber-100 text-amber-700 text-[10px] font-bold rounded-full">{{ $log->status }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-sm text-slate-600 dark:text-slate-400">
                            {{ $log->pesan }}
                        </td>
                        <td class="py-3 px-4 text-sm text-slate-600 dark:text-slate-400 text-right">
                            {{ $log->durasi_ms ? round($log->durasi_ms / 1000, 2) . ' s' : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-10 text-center text-slate-500 italic">Belum ada riwayat sinkronisasi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div class="mt-4">
        {{ $logs->links() }}
    </div>
</x-layouts.operator>