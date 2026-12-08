<x-layouts.operator title="Antrean SKPD — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="antrean">
    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Antrean Usulan</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            {{ auth()->user()->skpd?->nama }} · {{ $penerusan->total() }} usulan menunggu tanggapan
        </p>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Menunggu', 'value' => $stats['menunggu'], 'icon' => 'inbox', 'color' => 'blue', 'trend' => 'Belum ditanggapi'],
                ['label' => 'Hampir SLA', 'value' => $stats['hampir_sla'], 'icon' => 'clock', 'color' => 'amber', 'trend' => '≤ 2 hari', 'alert' => $stats['hampir_sla'] > 0],
                ['label' => 'Lewat SLA', 'value' => $stats['lewat_sla'], 'icon' => 'alert-triangle', 'color' => 'red', 'trend' => 'Perlu tindakan', 'alert' => $stats['lewat_sla'] > 0],
                ['label' => 'Ditindaklanjuti', 'value' => $stats['ditindaklanjuti'], 'icon' => 'check-circle-2', 'color' => 'emerald', 'trend' => 'Total'],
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
                <div class="text-[10px] text-slate-400 dark:text-slate-600 mt-2">{{ $card['trend'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Filter tab --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-3 mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('operator.skpd.antrean') }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'semua' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Semua ({{ $penerusan->total() }})
        </a>
        <a href="{{ route('operator.skpd.antrean', ['tab' => 'menunggu']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'menunggu' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Menunggu ({{ $stats['menunggu'] }})
        </a>
        <a href="{{ route('operator.skpd.antrean', ['tab' => 'lewat_sla']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'lewat_sla' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Lewat SLA ({{ $stats['lewat_sla'] }})
        </a>
    </div>

    {{-- List --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        @if ($penerusan->isEmpty())
            <div class="p-12 text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                    <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
                </div>
                <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Tidak ada usulan</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada usulan yang perlu ditanggapi.</p>
            </div>
        @else
            <table class="w-full">
                <thead class="bg-slate-50 dark:bg-white/[0.02] border-b border-slate-200 dark:border-white/5">
                    <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 font-semibold">
                        <th class="px-4 py-3">Kode Usulan</th>
                        <th class="px-4 py-3">Usulan</th>
                        <th class="px-4 py-3">Asal</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">SLA</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach ($penerusan as $p)
                        @php
                            $sisa = $p->sla_deadline ? (int) ceil(now()->diffInDays($p->sla_deadline, false)) : null;
                            $slaColor = $sisa === null ? 'slate' : ($sisa < 0 ? 'red' : ($sisa <= 2 ? 'amber' : 'emerald'));
                            $slaText = $sisa === null ? '—' : ($sisa < 0 ? 'Lewat ' . abs($sisa) . ' hari' : $sisa . ' hari');
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs text-slate-900 dark:text-white">{{ $p->usulan?->kode_ayo }}</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">Diteruskan {{ $p->tanggal_terus->format('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-3 max-w-md">
                                <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">"{{ $p->usulan?->permasalahan }}"</p>
                                <p class="text-[10px] text-slate-500 mt-1">{{ $p->usulan?->lokasi_pekerjaan_teks ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs text-slate-700 dark:text-slate-300">{{ $p->usulan?->wilayah?->nama }}</div>
                                <div class="text-[10px] text-slate-500">{{ $p->usulan?->wilayah?->induk?->nama }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($p->usulan?->itemKamus)
                                    <div class="text-xs text-slate-700 dark:text-slate-300">{{ $p->usulan->itemKamus->kategori?->nama_kategori }}</div>
                                @else
                                    <span class="inline-flex items-center text-[11px] font-medium bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-500/20 px-2 py-1 rounded">
                                        Manual
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <div class="w-1.5 h-1.5 rounded-full bg-{{ $slaColor }}-500"></div>
                                    <span class="text-xs font-medium text-{{ $slaColor }}-600 dark:text-{{ $slaColor }}-400">{{ $slaText }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('operator.skpd.detail', $p->id) }}" class="inline-flex bg-white dark:bg-white/5 hover:bg-primary-600 hover:text-white dark:hover:bg-primary-600 text-slate-700 dark:text-slate-300 text-xs font-medium px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10 hover:border-primary-600 transition">
                                    Tanggapi
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($penerusan->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-white/5">
                    {{ $penerusan->appends(request()->query())->links() }}
                </div>
            @endif
        @endif
    </div>

</x-layouts.operator>