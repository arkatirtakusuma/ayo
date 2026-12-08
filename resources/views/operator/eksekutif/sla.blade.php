<x-layouts.operator title="Kinerja SLA — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="eksekutif-sla">
    <div class="max-w-7xl mx-auto">
        
        {{-- Header --}}
        <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center text-white shadow-lg shadow-amber-500/30">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                    </div>
                    Kinerja SLA Birokrasi
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 ml-1">
                    Pantau kepatuhan batas waktu (SLA) penanganan usulan pada Tahun {{ $tahunAktif }}
                </p>
            </div>
        </div>

        {{-- Stat Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
            <div class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-red-100 dark:bg-red-500/20 flex items-center justify-center text-red-600 dark:text-red-400">
                        <i data-lucide="alert-circle" class="w-4 h-4"></i>
                    </div>
                    <span class="text-xs font-bold text-red-800 dark:text-red-300 uppercase tracking-wider">Lewat SLA</span>
                </div>
                <div class="text-4xl font-extrabold text-red-700 dark:text-red-400">{{ $totalOverdue }}</div>
                <div class="text-xs text-red-600 dark:text-red-300 mt-2">Usulan terbengkalai</div>
            </div>
            
            <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center text-amber-600 dark:text-amber-400">
                        <i data-lucide="timer" class="w-4 h-4"></i>
                    </div>
                    <span class="text-xs font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wider">Mendekati SLA</span>
                </div>
                <div class="text-4xl font-extrabold text-amber-700 dark:text-amber-400">{{ $hampirOverdue }}</div>
                <div class="text-xs text-amber-600 dark:text-amber-300 mt-2">Sisa waktu &lt; 3 hari</div>
            </div>

            <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                    </div>
                    <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wider">On Track</span>
                </div>
                <div class="text-4xl font-extrabold text-emerald-700 dark:text-emerald-400">{{ $onTrack }}</div>
                <div class="text-xs text-emerald-600 dark:text-emerald-300 mt-2">Dalam batas waktu aman</div>
            </div>
        </div>

        {{-- LAYOUT ATAS BAWAH --}}
        <div class="flex flex-col gap-6">
            
            {{-- 1. Panel Atas: SKPD Paling Lambat --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Instansi Paling Lambat</h2>
                        <p class="text-xs text-slate-500">Berdasarkan jumlah usulan lewat SLA (Menunggu Tanggapan).</p>
                    </div>
                </div>
                
                {{-- Grid untuk SKPD --}}
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @forelse($skpdSlow as $skpd)
                        <div class="flex items-center justify-between p-4 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/5">
                            <div class="min-w-0 pr-2">
                                <div class="text-sm font-bold text-slate-800 dark:text-slate-200 truncate">{{ $skpd->skpd->nama }}</div>
                                <div class="text-xs text-red-500 font-semibold mt-0.5">{{ $skpd->total }} Usulan Mangkrak</div>
                            </div>
                            
                            {{-- Tombol Nudge --}}
                            @if(in_array(auth()->user()->role, [\App\Enums\Role::EKSEKUTIF, \App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN]))
                                <form action="{{ route('eksekutif.sla.nudge', $skpd->id) }}" method="POST" onsubmit="return confirm('Kirim notifikasi peringatan ke seluruh operator {{ $skpd->skpd->nama }}?');">
                                    @csrf
                                    <button type="submit" class="p-2 bg-red-100 hover:bg-red-200 dark:bg-red-500/20 dark:hover:bg-red-500/30 text-red-600 dark:text-red-400 rounded-lg transition flex-shrink-0" title="Kirim Peringatan (Nudge)">
                                        <i data-lucide="bell-ring" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                        @empty
                        <div class="col-span-full flex flex-col items-center justify-center py-12 text-center bg-slate-50 dark:bg-white/[0.02] rounded-xl border border-dashed border-slate-200 dark:border-white/10">
                            <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 rounded-full flex items-center justify-center mb-4 shadow-sm">
                                <i data-lucide="thumbs-up" class="w-8 h-8"></i>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Luar Biasa!</h3>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Tidak ada SKPD yang mangkrak saat ini.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- 2. Panel Bawah: Daftar Usulan Lewat SLA --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Usulan Lewat SLA</h2>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-white dark:bg-[#16171C] border-b border-slate-200 dark:border-white/10">
                            <tr>
                                <th class="px-5 py-3 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Usulan</th>
                                <th class="px-5 py-3 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Wilayah</th>
                                <th class="px-5 py-3 text-[11px] font-bold text-slate-500 uppercase tracking-wider text-right">Keterlambatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @forelse($overdue as $u)
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <td class="px-5 py-4">
                                        <div class="text-xs font-mono font-bold text-primary-600 mb-1">{{ $u->kode_ayo }}</div>
                                        <div class="text-sm font-semibold text-slate-800 dark:text-slate-200 line-clamp-2">{{ $u->nama_item_snapshot }}</div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ $u->wilayah->nama ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-500">{{ $u->wilayah->induk->nama ?? '-' }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        @php
                                            $daysLate = \Carbon\Carbon::parse($u->sla_deadline)->diffInDays(now());
                                        @endphp
                                        <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400">
                                            +{{ $daysLate }} Hari
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-10 text-center text-slate-500">
                                        Tidak ada usulan yang lewat SLA saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($overdue->hasPages())
                    <div class="p-4 border-t border-slate-200 dark:border-white/10">
                        {{ $overdue->links() }}
                    </div>
                @endif
            </div>

        </div>

    </div>
</x-layouts.operator>