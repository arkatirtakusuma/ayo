<x-layouts.operator title="Arsip Musrenbang {{ label_wilayah_induk() }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="rekap-kota">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Arsip Musrenbang {{ label_wilayah_induk() }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar usulan yang sudah diputuskan pada Forum Musrenbang {{ label_wilayah_induk() }} Tahun {{ $tahunAktif }}.</p>
    </div>

    @if ($rekap->isEmpty())
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center shadow-sm">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                <i data-lucide="archive" class="w-8 h-8 text-slate-400"></i>
            </div>
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Arsip Kosong</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada usulan yang diputuskan di Forum Musrenbang.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($rekap as $item)
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3 flex-wrap border-b border-slate-100 dark:border-white/5 pb-3 mb-3">
                        <div>
                            <div class="flex items-center gap-2 mb-1 flex-wrap">
                                <span class="font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $item->kode_ayo_snapshot }}</span>
                                <span class="text-[10px] font-bold bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-400 px-2 py-0.5 rounded uppercase">
                                    {{ $item->hasil_musrenbang_kota->label() ?? 'SELESAI' }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-700 dark:text-slate-300">"{{ $item->teks_usulan_snapshot }}"</p>
                        </div>
                    </div>
                    <div class="grid md:grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-slate-500">SKPD Asal:</span>
                            <span class="text-slate-900 dark:text-white font-medium">{{ $item->skpdAsal?->nama ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500">Diputuskan Pada:</span>
                            <span class="text-slate-900 dark:text-white">{{ $item->diputuskan_musrenbang_pada ? $item->diputuskan_musrenbang_pada->format('d M Y, H:i') : '-' }}</span>
                        </div>
                    </div>
                    @if($item->catatan_musrenbang_kota)
                        <div class="mt-3 p-3 bg-slate-50 dark:bg-white/5 rounded-lg border border-slate-200 dark:border-white/10">
                            <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1 block">Catatan Forum</span>
                            <p class="text-sm text-slate-700 dark:text-slate-300">{{ $item->catatan_musrenbang_kota }}</p>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        @if ($rekap->hasPages())
            <div class="mt-4">{{ $rekap->appends(request()->query())->links() }}</div>
        @endif
    @endif
</x-layouts.operator>