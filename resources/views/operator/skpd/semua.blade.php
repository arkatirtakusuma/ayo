<x-layouts.operator title="Semua Usulan SKPD — AYO" active-menu="semua">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Semua Usulan Masuk</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar seluruh usulan yang diteruskan ke SKPD Anda.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="files" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($stats['total'], 0, ',', '.') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Usulan Diterima</div>
            </div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="clock" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($stats['menunggu'], 0, ',', '.') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Menunggu Tanggapan</div>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-white/5">
            <form method="GET" action="{{ route('operator.skpd.semua') }}" class="flex flex-wrap gap-3">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode atau permasalahan..." class="flex-1 min-w-[200px] rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                <select name="status" class="w-48 rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    <option value="">Semua Status</option>
                    <option value="MENUNGGU" {{ $status == 'MENUNGGU' ? 'selected' : '' }}>MENUNGGU</option>
                    <option value="DITINDAKLANJUTI" {{ $status == 'DITINDAKLANJUTI' ? 'selected' : '' }}>DITINDAKLANJUTI</option>
                    <option value="DITOLAK" {{ $status == 'DITOLAK' ? 'selected' : '' }}>DITOLAK</option>
                </select>
                <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg text-sm font-semibold">Filter</button>
                @if($search || $status)
                    <a href="{{ route('operator.skpd.semua') }}" class="text-sm text-slate-500 hover:text-slate-800 dark:hover:text-white px-2 py-2">Reset</a>
                @endif
            </form>
        </div>

        <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
            <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
                <tr>
                    <th class="px-4 py-3">Kode AYO</th>
                    <th class="px-4 py-3">Permasalahan</th>
                    <th class="px-4 py-3">Status Tanggapan</th>
                    <th class="px-4 py-3">Tgl Diteruskan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                @forelse($penerusan as $p)
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $p->usulan->kode_ayo }}</td>
                        <td class="px-4 py-3 max-w-xs truncate">{{ $p->usulan->permasalahan }}</td>
                        <td class="px-4 py-3">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-white/10">{{ $p->status_tanggapan->value }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ $p->tanggal_terus->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('operator.skpd.detail', $p->id) }}" class="text-xs font-semibold text-primary-600 hover:underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada usulan.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($penerusan->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-white/5">{{ $penerusan->links() }}</div>
        @endif
    </div>
</x-layouts.operator>