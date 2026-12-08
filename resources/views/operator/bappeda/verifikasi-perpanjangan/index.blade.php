<x-layouts.operator title="Verifikasi Perpanjangan SLA — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="verifikasi-perpanjangan">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Verifikasi Perpanjangan SLA</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Pengajuan perpanjangan SLA dari SKPD — perlu diputuskan Bappeda.
        </p>
    </div>

    {{-- Stat --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Menunggu',  'value' => $counts['menunggu'],  'icon' => 'clock',          'color' => 'amber',   'alert' => $counts['menunggu'] > 0],
                ['label' => 'Disetujui', 'value' => $counts['disetujui'], 'icon' => 'check-circle-2', 'color' => 'emerald'],
                ['label' => 'Ditolak',   'value' => $counts['ditolak'],   'icon' => 'x-circle',       'color' => 'rose'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-8 h-8 rounded-lg bg-{{ $card['color'] }}-500/10 flex items-center justify-center">
                        <i data-lucide="{{ $card['icon'] }}" class="w-4 h-4 text-{{ $card['color'] }}-600 dark:text-{{ $card['color'] }}-400"></i>
                    </div>
                    @if (!empty($card['alert']))
                        <span class="w-2 h-2 rounded-full bg-{{ $card['color'] }}-500 animate-pulse"></span>
                    @endif
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $card['value'] }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-500 mt-0.5">{{ $card['label'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Tab --}}
    @php
        $tabs = [
            'MENUNGGU'  => ['label' => 'Menunggu',  'count' => $counts['menunggu']],
            'DISETUJUI' => ['label' => 'Disetujui', 'count' => $counts['disetujui']],
            'DITOLAK'   => ['label' => 'Ditolak',   'count' => $counts['ditolak']],
            'semua'     => ['label' => 'Semua',     'count' => $counts['menunggu'] + $counts['disetujui'] + $counts['ditolak']],
        ];
    @endphp
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-3 mb-4 flex gap-2">
        @foreach ($tabs as $key => $tab)
            <a href="{{ route('operator.bappeda.verifikasi-perpanjangan', ['status' => $key]) }}"
               class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $status === $key ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
                {{ $tab['label'] }}@if (!is_null($tab['count'])) ({{ $tab['count'] }})@endif
            </a>
        @endforeach
    </div>

    {{-- List --}}
    @if ($perpanjangan->isEmpty())
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                <i data-lucide="clock" class="w-8 h-8 text-amber-400"></i>
            </div>
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Tidak ada pengajuan</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada pengajuan perpanjangan pada kategori ini.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($perpanjangan as $item)
                @php
                    $penerusan   = $item->penerusan;
                    $usulan      = $penerusan?->usulan;
                    $skpd        = $penerusan?->skpd;
                    $isPending   = $item->disetujui === null;
                    $namaPengaju = $item->pengaju?->name ?? '-';
                    $namaPemutus = $item->disetujui_oleh ? ($pemutus[$item->disetujui_oleh] ?? '-') : null;
                    $color       = $isPending ? 'amber' : ($item->disetujui ? 'emerald' : 'rose');
                @endphp
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden border-l-4 border-l-{{ $color }}-500">
                    {{-- Header: kode + status + judul --}}
                    <div class="p-4 border-b border-slate-100 dark:border-white/5 flex items-start justify-between gap-3 flex-wrap">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1 flex-wrap">
                                <span class="font-mono text-xs text-slate-900 dark:text-white">{{ $usulan?->kode_ayo ?? '-' }}</span>
                                <span class="text-[10px] font-semibold bg-{{ $color }}-100 dark:bg-{{ $color }}-500/15 text-{{ $color }}-800 dark:text-{{ $color }}-300 px-2 py-0.5 rounded-full">
                                    {{ $isPending ? 'MENUNGGU' : ($item->disetujui ? 'DISETUJUI' : 'DITOLAK') }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">
                                "{{ $usulan?->judul ?? '(usulan tidak ditemukan)' }}"
                            </p>
                        </div>
                    </div>

                    {{-- Meta grid: pengaju, skpd, diajukan --}}
                    <div class="p-4 bg-slate-50 dark:bg-white/[0.02] grid md:grid-cols-3 gap-3 text-xs">
                        <div>
                            <div class="text-slate-500 mb-0.5">Pengaju</div>
                            <div class="text-slate-900 dark:text-white font-medium">{{ $namaPengaju }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500 mb-0.5">SKPD</div>
                            <div class="text-slate-900 dark:text-white">{{ $skpd?->nama ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500 mb-0.5">Diajukan pada</div>
                            <div class="text-slate-900 dark:text-white">{{ $item->diajukan_pada?->format('d M Y, H:i') ?? '-' }}</div>
                        </div>
                    </div>

                    {{-- Content: alasan + catatan --}}
                    <div class="p-4">
                        <div class="mb-2">
                            <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider">Alasan Pengajuan</span>
                            <p class="text-sm text-slate-700 dark:text-slate-300">{{ $item->alasan }}</p>
                        </div>
                        @if ($item->catatan_bappeda)
                            <div class="mt-2 pt-2 border-t border-slate-100 dark:border-white/5">
                                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider">Catatan Bappeda</span>
                                <p class="text-sm text-slate-700 dark:text-slate-300">{{ $item->catatan_bappeda }}</p>
                                @if ($namaPemutus)
                                    <p class="text-[10px] text-slate-500 mt-1">Diputuskan oleh {{ $namaPemutus }}</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Form keputusan (hanya jika pending) --}}
                    @if ($isPending)
                        <div class="p-4 border-t border-slate-200 dark:border-white/5">
                            <details>
                                <summary class="cursor-pointer text-sm font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300 inline-flex items-center gap-1.5">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                    Putuskan Pengajuan Ini
                                </summary>
                                <form method="POST" action="{{ route('operator.bappeda.verifikasi-perpanjangan.proses', $item->id) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <div class="grid md:grid-cols-2 gap-2">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="keputusan" value="DISETUJUI" class="sr-only peer" required>
                                            <div class="rounded-lg border-2 border-slate-200 dark:border-white/10 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 dark:peer-checked:bg-emerald-500/10 p-3 text-center transition">
                                                <i data-lucide="check-circle-2" class="w-5 h-5 mx-auto text-emerald-600 mb-1"></i>
                                                <div class="text-xs font-semibold text-slate-900 dark:text-white">Setujui</div>
                                                <div class="text-[10px] text-slate-500">SLA diperpanjang</div>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="keputusan" value="DITOLAK" class="sr-only peer">
                                            <div class="rounded-lg border-2 border-slate-200 dark:border-white/10 peer-checked:border-rose-500 peer-checked:bg-rose-50 dark:peer-checked:bg-rose-500/10 p-3 text-center transition">
                                                <i data-lucide="x-circle" class="w-5 h-5 mx-auto text-rose-600 mb-1"></i>
                                                <div class="text-xs font-semibold text-slate-900 dark:text-white">Tolak</div>
                                                <div class="text-[10px] text-slate-500">SLA tidak berubah</div>
                                            </div>
                                        </label>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                            Catatan Keputusan <span class="text-red-500">*</span>
                                        </label>
                                        <textarea name="catatan" rows="3" required minlength="10" maxlength="1000"
                                                  class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500"
                                                  placeholder="Jelaskan alasan keputusan...">{{ old('catatan') }}</textarea>
                                    </div>
                                    <button type="submit" class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition">
                                        Kirim Keputusan
                                    </button>
                                </form>
                            </details>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($perpanjangan->hasPages())
            <div class="mt-4">{{ $perpanjangan->appends(request()->query())->links() }}</div>
        @endif
    @endif

</x-layouts.operator>