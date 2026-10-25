<x-layouts.operator title="Konsep {{ label_kelurahan() }} — AYO" active-menu="konsep">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Konsep {{ label_kelurahan() }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Konsep pembangunan dari {{ label_kelurahan_lower() }} di lingkup {{ label_wilayah() }} {{ auth()->user()->wilayah?->nama }}.
        </p>
    </div>

    @if ($konsep->isEmpty())
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                <i data-lucide="book-open" class="w-8 h-8 text-slate-400"></i>
            </div>
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Belum ada konsep</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ label_kelurahan() }} belum menyusun konsep pembangunan tahun ini.</p>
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

                    $conceptBadgeClass = match ($k->status) {
                        'DIVERIFIKASI_BAPPEDA' => 'bg-emerald-600 text-white',
                        'DISEPAKATI_FORUM' => 'bg-blue-600 text-white',
                        'DITOLAK' => 'bg-red-600 text-white',
                        'DRAFT' => 'bg-slate-600 text-white',
                        default => 'bg-slate-600 text-white',
                    };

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

                <a href="{{ route('operator.kecamatan.konsep.detail', $k->id) }}"
                   class="group bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 hover:border-primary-300 dark:hover:border-primary-500/30 hover:shadow-lg transition block">

                    <div class="flex items-start justify-between gap-3 mb-3 flex-wrap">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                                <i data-lucide="book-open" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-900 dark:text-white text-sm truncate">{{ $k->wilayah?->nama }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-500">Tahun Siklus {{ $k->tahun_siklus }}</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="inline-flex items-center text-[10px] font-semibold {{ $conceptBadgeClass }} px-2.5 py-1 rounded-full whitespace-nowrap shadow-sm">
                                {{ str_replace('_', ' ', $k->status) }}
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
                            {{ $k->kampung->count() }} konsep {{ label_kampung_lower() }}
                        </span>
                        <span class="inline-flex items-center gap-1 font-medium text-slate-400 dark:text-slate-500 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition">
                            Lihat detail
                            <span class="transition-transform group-hover:translate-x-0.5">→</span>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

</x-layouts.operator>