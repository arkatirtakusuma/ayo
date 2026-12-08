<x-layouts.operator title="Verifikasi Konsep — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="konsep">

    {{-- ============================================================
         v17.1: Verifikasi Konsep dalam bentuk TABEL
         - Stat cards & filter tabs TETAP dipertahankan
         - List grid card → tabel 7 kolom yang padat & scannable
         - Tema Utama dirender sebagai preview teks (strip tags + limit)
         - Badge status konsep + badge permintaan perbaikan (jika ada)
         ============================================================ --}}

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    {{-- Header --}}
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

    {{-- Info alur --}}
    <div class="mt-4 mb-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-lg p-3">
        <div class="flex items-start gap-2">
            <i data-lucide="info" class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
            <div class="text-xs text-blue-800 dark:text-blue-300">
                <strong>Alur verifikasi:</strong>
                Konsep yang muncul di sini sudah disetujui forum {{ label_kelurahan_lower() }} dan diverifikasi {{ label_wilayah() }}.
                Klik <strong>Verifikasi Final</strong> untuk menyetujui, atau buka detail untuk meminta perbaikan jika ada yang kurang.
            </div>
        </div>
    </div>

    {{-- Filter tab --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-3 mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('operator.bappeda.konsep', ['tab' => 'perlu_verifikasi']) }}"
           class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'perlu_verifikasi' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Perlu Verifikasi ({{ $stats['perlu_verifikasi'] }})
        </a>
        <a href="{{ route('operator.bappeda.konsep', ['tab' => 'final']) }}"
           class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'final' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Sudah Final ({{ $stats['final'] }})
        </a>
        <a href="{{ route('operator.bappeda.konsep', ['tab' => 'semua']) }}"
           class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'semua' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Semua ({{ $totalSemua }})
        </a>
    </div>

    {{-- Table --}}
    @if ($konsep->isEmpty())
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                <i data-lucide="check-circle-2" class="w-8 h-8 text-emerald-400"></i>
            </div>
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">
                {{ $tab === 'final' ? 'Belum ada konsep final' : 'Tidak ada yang perlu diverifikasi' }}
            </h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                @if ($tab === 'final')
                    Konsep yang sudah diverifikasi final Bappeda akan muncul di sini.
                @elseif ($tab === 'semua')
                    Belum ada konsep yang diajukan di tahun siklus ini.
                @else
                    Semua konsep {{ label_kelurahan_lower() }} sudah final atau belum diajukan.
                @endif
            </p>
        </div>
    @else
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ label_kelurahan() }}</th>
                            <th class="px-4 py-3 text-center">TA</th>
                            <th class="px-4 py-3">Tema Utama</th>
                            <th class="px-4 py-3 text-center">{{ label_kampung() }}</th>
                            <th class="px-4 py-3">Diverifikasi {{ label_wilayah() }}</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($konsep as $k)
                            @php
                                // Permintaan perbaikan yang masih berjalan
                                $permintaanAktif = $k->permintaanPerbaikan
                                    ->whereIn('status', [
                                        \App\Enums\StatusPermintaanKonsep::MENUNGGU,
                                        \App\Enums\StatusPermintaanKonsep::SEDANG_DIPERBAIKI,
                                        \App\Enums\StatusPermintaanKonsep::DIPERBAIKI,
                                    ])
                                    ->sortByDesc('diminta_pada')
                                    ->first();

                                // Preview tema utama (HTML → teks bersih, dipotong)
                                $temaPreview = \Illuminate\Support\Str::limit(
                                    trim(preg_replace('/\s+/', ' ', strip_tags($k->tema_utama ?? ''))),
                                    120
                                );

                                // Tentukan aksi
                                $isReviewFix = $permintaanAktif
                                    && $permintaanAktif->status === \App\Enums\StatusPermintaanKonsep::DIPERBAIKI;
                                $canVerify = $k->status === \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN
                                    && ! $permintaanAktif;
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                                {{-- Kelurahan + Kemantren --}}
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900 dark:text-white">
                                        {{ $k->wilayah?->nama ?? '—' }}
                                    </div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-500 mt-0.5">
                                        {{ label_wilayah() }} {{ $k->wilayah?->induk?->nama ?? '—' }}
                                    </div>
                                </td>

                                {{-- Tahun Siklus --}}
                                <td class="px-4 py-3 text-center">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                        {{ $k->tahun_siklus }}
                                    </span>
                                </td>

                                {{-- Tema Utama (preview) --}}
                                <td class="px-4 py-3">
                                    <div class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed line-clamp-2 max-w-sm">
                                        {{ $temaPreview ?: '— Belum diisi —' }}
                                    </div>
                                </td>

                                {{-- Jumlah Kampung --}}
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center min-w-[26px] h-6 px-2 rounded-full bg-slate-100 dark:bg-white/5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                        {{ $k->kampung->count() }}
                                    </span>
                                </td>

                                {{-- Diverifikasi Kemantren --}}
                                <td class="px-4 py-3 text-xs">
                                    <div class="text-slate-700 dark:text-slate-300">
                                        {{ $k->verifikatorKecamatan?->name ?? '—' }}
                                    </div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-500 mt-0.5">
                                        {{ $k->diverifikasi_kecamatan_pada?->format('d M Y, H:i') ?? '—' }}
                                    </div>
                                </td>

                                {{-- Status --}}
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center text-[10px] font-semibold {{ $k->status->badgeClass() }} px-2.5 py-1 rounded-full whitespace-nowrap">
                                        {{ $k->status->label() }}
                                    </span>
                                    @if ($permintaanAktif)
                                        @php
                                            [$pLabel, $pClass, $pIcon] = match ($permintaanAktif->status) {
                                                \App\Enums\StatusPermintaanKonsep::MENUNGGU => ['Menunggu ' . label_kelurahan(), 'bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-400', 'clock'],
                                                \App\Enums\StatusPermintaanKonsep::SEDANG_DIPERBAIKI => ['Sedang Diperbaiki', 'bg-sky-100 dark:bg-sky-500/20 text-sky-700 dark:text-sky-400', 'edit'],
                                                \App\Enums\StatusPermintaanKonsep::DIPERBAIKI => ['Perbaikan Perlu Review', 'bg-purple-100 dark:bg-purple-500/20 text-purple-700 dark:text-purple-400', 'check-circle-2'],
                                                default => [null, '', ''],
                                            };
                                        @endphp
                                        @if ($pLabel)
                                            <div class="mt-1">
                                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold {{ $pClass }} px-2 py-0.5 rounded-full whitespace-nowrap">
                                                    <i data-lucide="{{ $pIcon }}" class="w-3 h-3"></i>
                                                    {{ $pLabel }}
                                                </span>
                                            </div>
                                        @endif
                                    @endif
                                </td>

                                {{-- Aksi --}}
                                <td class="px-4 py-3 text-right">
                                    @if ($isReviewFix)
                                        <a href="{{ route('operator.bappeda.konsep.detail', $k->id) }}"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-amber-500 hover:bg-amber-600 px-3 py-1.5 rounded-lg transition shadow-sm">
                                            <i data-lucide="shield-check" class="w-3 h-3"></i>
                                            Review Perbaikan
                                        </a>
                                    @elseif ($canVerify)
                                        <a href="{{ route('operator.bappeda.konsep.detail', $k->id) }}"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 rounded-lg transition shadow-sm">
                                            <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                                            Verifikasi Final
                                        </a>
                                    @else
                                        <a href="{{ route('operator.bappeda.konsep.detail', $k->id) }}"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-slate-600 dark:text-slate-400 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 px-3 py-1.5 rounded-lg transition">
                                            <i data-lucide="eye" class="w-3 h-3"></i>
                                            Lihat
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pagination --}}
        @if ($konsep->hasPages())
            <div class="mt-4">{{ $konsep->appends(request()->query())->links() }}</div>
        @endif
    @endif
</x-layouts.operator>