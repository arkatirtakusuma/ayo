<x-layouts.operator title="Verifikasi Konsep — AYO" active-menu="konsep">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Verifikasi Konsep</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Konsep {{ label_kelurahan_lower() }} yang sudah diverifikasi {{ label_wilayah_lower() }} — menunggu verifikasi final Bappeda.
        </p>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Perlu Verifikasi', 'value' => $stats['perlu_verifikasi'], 'icon' => 'clock', 'color' => 'amber', 'trend' => 'Menunggu tindakan Bappeda', 'alert' => $stats['perlu_verifikasi'] > 0],
                ['label' => 'Sudah Final', 'value' => $stats['final'], 'icon' => 'check-circle-2', 'color' => 'emerald', 'trend' => 'Terverifikasi Bappeda'],
                ['label' => 'Perbaikan Aktif', 'value' => $stats['perbaikan_aktif'], 'icon' => 'edit', 'color' => 'blue', 'trend' => 'Permintaan dari Bappeda'],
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
        <a href="{{ route('operator.bappeda.konsep', ['tab' => 'perlu_verifikasi']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'perlu_verifikasi' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Perlu Verifikasi ({{ $stats['perlu_verifikasi'] }})
        </a>
        <a href="{{ route('operator.bappeda.konsep', ['tab' => 'final']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'final' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Sudah Final ({{ $stats['final'] }})
        </a>
        <a href="{{ route('operator.bappeda.konsep', ['tab' => 'semua']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'semua' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Semua
        </a>
    </div>

    {{-- List --}}
    @if ($konsep->isEmpty())
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                <i data-lucide="check-circle-2" class="w-8 h-8 text-emerald-400"></i>
            </div>
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Tidak ada yang perlu diverifikasi</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">Semua konsep {{ label_kelurahan_lower() }} sudah final atau belum diajukan.</p>
        </div>
    @else
        <div class="grid md:grid-cols-2 gap-4">
            @foreach ($konsep as $k)
                @php
                    $permintaanAktif = $k->permintaanPerbaikan
                        ->whereIn('status', [
                            \App\Enums\StatusPermintaanKonsep::MENUNGGU,
                            \App\Enums\StatusPermintaanKonsep::SEDANG_DIPERBAIKI,
                            \App\Enums\StatusPermintaanKonsep::DIPERBAIKI,
                        ])
                        ->sortByDesc('diminta_pada')
                        ->first();

                    $badgeClass = $k->status->badgeClass();

                    $permintaanLabel = null;
                    $permintaanBadgeClass = '';
                    $permintaanIcon = '';
                    if ($permintaanAktif) {
                        [$permintaanLabel, $permintaanBadgeClass, $permintaanIcon] = match ($permintaanAktif->status) {
                            \App\Enums\StatusPermintaanKonsep::MENUNGGU => ['Menunggu Perbaikan', 'bg-amber-500 text-white', 'alert-circle'],
                            \App\Enums\StatusPermintaanKonsep::SEDANG_DIPERBAIKI => ['Sedang Diperbaiki', 'bg-sky-500 text-white', 'edit'],
                            \App\Enums\StatusPermintaanKonsep::DIPERBAIKI => ['Perlu Verifikasi', 'bg-purple-600 text-white', 'check-circle-2'],
                            default => [null, '', ''],
                        };
                    }
                @endphp
                <a href="{{ route('operator.bappeda.konsep.detail', $k->id) }}"
                   class="group bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 hover:border-primary-300 dark:hover:border-primary-500/30 hover:shadow-lg transition block">

                    <div class="flex items-start justify-between gap-3 mb-3 flex-wrap">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                                <i data-lucide="book-open" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-900 dark:text-white text-sm truncate">{{ $k->wilayah?->nama }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-500">
                                    {{ label_wilayah() }} {{ $k->wilayah?->induk?->nama }}
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="inline-flex items-center text-[10px] font-semibold {{ $badgeClass }} px-2.5 py-1 rounded-full whitespace-nowrap shadow-sm">
                                {{ $k->status->label() }}
                            </span>
                            @if ($permintaanLabel)
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold {{ $permintaanBadgeClass }} px-2.5 py-1 rounded-full whitespace-nowrap shadow-sm">
                                    <i data-lucide="{{ $permintaanIcon }}" class="w-3 h-3"></i>
                                    {{ $permintaanLabel }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-3 mb-3">
                        {{ $k->tema_utama ?: '— Belum diisi —' }}
                    </p>

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500 dark:text-slate-500">
                            {{ $k->kampung->count() }} konsep {{ label_kampung_lower() }} ·
                            diverifikasi {{ $k->verifikatorKecamatan?->name ?? label_wilayah() }}
                        </span>
                        <span class="inline-flex items-center gap-1 font-medium text-slate-400 dark:text-slate-500 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition">
                            Lihat detail <span class="transition-transform group-hover:translate-x-0.5">→</span>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>

        @if ($konsep->hasPages())
            <div class="mt-4">{{ $konsep->appends(request()->query())->links() }}</div>
        @endif
    @endif

</x-layouts.operator>