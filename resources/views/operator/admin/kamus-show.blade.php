<x-layouts.operator title="Detail Item Kamus — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="kamus">

    {{-- ============ BACK LINKS ============ --}}
    <div class="mb-4 flex items-center justify-between gap-2 flex-wrap">
        <a href="{{ route('operator.bappeda.kamus.index') }}"
           class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Manajemen Kamus</span>
        </a>
        <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $item->tahun_kamus]) }}"
           class="inline-flex items-center gap-1.5 text-sm font-medium text-primary-700 dark:text-primary-400 bg-primary-50 dark:bg-primary-500/10 hover:bg-primary-100 dark:hover:bg-primary-500/20 px-3 py-1.5 rounded-lg transition">
            <i data-lucide="list" class="w-3.5 h-3.5"></i>
            <span>Kamus <strong>{{ $item->tahun_kamus }}</strong></span>
            <i data-lucide="arrow-right" class="w-3 h-3 opacity-60"></i>
        </a>
    </div>

    {{-- ============ HEADER ============ --}}
    <div class="mb-6 flex items-start justify-between gap-3 flex-wrap">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                {{ $item->nama_item }}
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Kode: <span class="font-mono font-semibold">{{ $item->kode }}</span>
                · Tahun: <strong>{{ $item->tahun_kamus }}</strong>
                @if ($item->kategori)
                    · {{ $item->kategori->kode_kategori }} - {{ $item->kategori->nama_kategori }}
                @endif
            </p>
        </div>
        <div class="flex gap-2 flex-wrap">
            @if ($item->kode_konsep)
                <a href="{{ route('operator.bappeda.kamus-tahun.timeline', $item->id) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 dark:bg-white/5 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 px-3 py-2 text-sm font-semibold transition">
                    <i data-lucide="history" class="w-4 h-4"></i> Timeline
                </a>
            @endif
            <a href="{{ route('operator.bappeda.kamus.edit', $item->id) }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm shadow-primary-600/30">
                <i data-lucide="pencil" class="w-4 h-4"></i> Edit
            </a>
        </div>
    </div>

    {{-- ============ AUTO DIFF WARNING (Phase 4) ============ --}}
    @if ($item->auto_diff_warning)
        @php
            $warning = json_decode($item->auto_diff_warning, true);
            $warningDiffs = $warning['diffs'] ?? [];
        @endphp
        <div class="mb-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                <div class="flex-1">
                    <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                        Item ini disimpan sebagai TETAP meski ada perubahan material
                    </h3>
                    <p class="text-xs text-amber-700 dark:text-amber-400 mt-1 mb-2">
                        Administrator memilih "Tetap TETAP" saat menyimpan perubahan berikut.
                    </p>
                    @if (!empty($warningDiffs))
                        <div class="space-y-1">
                            @foreach ($warningDiffs as $field => $d)
                                <div class="text-[11px] bg-white dark:bg-[#16171C] rounded-lg p-2 border border-amber-200 dark:border-amber-500/20">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200 mb-0.5">
                                        {{ ucwords(str_replace('_', ' ', $field)) }}
                                    </div>
                                    <div class="text-red-600 dark:text-red-400">
                                        <strong>Lama:</strong> {{ is_string($d['old'] ?? null) ? \Illuminate\Support\Str::limit($d['old'], 100) : ($d['old'] ?? '(kosong)') }}
                                    </div>
                                    <div class="text-emerald-600 dark:text-emerald-400">
                                        <strong>Baru:</strong> {{ is_string($d['new'] ?? null) ? \Illuminate\Support\Str::limit($d['new'], 100) : ($d['new'] ?? '(kosong)') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ============ MAIN GRID ============ --}}
    <div class="grid lg:grid-cols-3 gap-4">

        {{-- ============ KOLOM KIRI (2/3) ============ --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- ===== BOX 1: DEFINISI OPERASIONAL ===== --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                    Definisi Operasional
                </h2>
                <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content">
                    {!! $item->definisi_operasional ?: '<span class="text-slate-400 italic">Belum diisi</span>' !!}
                </div>
            </div>

            {{-- ===== BOX 2: SYARAT & KETENTUAN ===== --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                    Syarat & Ketentuan
                </h2>
                <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content">
                    {!! $item->syarat_ketentuan ?: '<span class="text-slate-400 italic">Belum diisi</span>' !!}
                </div>
            </div>

            {{-- ===== BOX 3: KEWENANGAN & SATUAN ===== --}}
            @php
                $krit = $item->kriteria->first();
                $kewenanganVal = $krit?->kewenangan_hasil?->value;
                $skpdPelaksana = $krit?->skpdPelaksana;
                $hasSkpd       = $kewenanganVal === 'SKPD' && $skpdPelaksana;
                $satuan        = $item->satuan ?? '';
            @endphp
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                    Kewenangan & Satuan
                </h2>

                <div class="grid grid-cols-2 {{ $hasSkpd ? 'sm:grid-cols-3' : '' }} gap-3">
                    {{-- Kewenangan --}}
                    <div class="bg-slate-50 dark:bg-white/[0.02] rounded-lg p-3 border border-slate-100 dark:border-white/5">
                        <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-500 font-semibold mb-1">Kewenangan</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                            {{ $kewenanganVal ?? '—' }}
                        </div>
                    </div>

                    {{-- Satuan --}}
                    <div class="bg-slate-50 dark:bg-white/[0.02] rounded-lg p-3 border border-slate-100 dark:border-white/5">
                        <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-500 font-semibold mb-1">Satuan</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                            {{ $satuan !== '' ? $satuan : '—' }}
                        </div>
                    </div>

                    {{-- SKPD Pelaksana (hanya kalau kewenangan = SKPD) --}}
                    @if ($hasSkpd)
                        <div class="col-span-2 sm:col-span-1 bg-slate-50 dark:bg-white/[0.02] rounded-lg p-3 border border-slate-100 dark:border-white/5">
                            <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-500 font-semibold mb-1">SKPD Pelaksana</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white truncate" title="{{ $skpdPelaksana->nama }}">
                                {{ $skpdPelaksana->nama }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ===== BOX 4: HARGA ===== --}}
            @php
                $hargaMin = $item->harga_satuan_min !== null ? (float) $item->harga_satuan_min : null;
                $hargaMax = $item->harga_satuan_max !== null ? (float) $item->harga_satuan_max : null;

                $hargaRange = null;
                if ($hargaMin !== null && $hargaMax !== null && $hargaMin != $hargaMax) {
                    $hargaRange = 'Rp ' . number_format($hargaMin, 0, ',', '.') . ' – Rp ' . number_format($hargaMax, 0, ',', '.')
                        . ($satuan !== '' ? ' / ' . $satuan : '');
                } elseif ($hargaMin !== null) {
                    $hargaRange = 'Rp ' . number_format($hargaMin, 0, ',', '.') . ($satuan !== '' ? ' / ' . $satuan : '');
                } elseif ($hargaMax !== null) {
                    $hargaRange = 'Rp ' . number_format($hargaMax, 0, ',', '.') . ($satuan !== '' ? ' / ' . $satuan : '');
                }
            @endphp
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                    Harga
                </h2>

                {{-- Harga Min | Harga Max (2 kolom sejajar) --}}
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-slate-50 dark:bg-white/[0.02] rounded-lg p-3 border border-slate-100 dark:border-white/5">
                        <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-500 font-semibold mb-1">Harga Min</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                            @if ($hargaMin !== null)
                                Rp {{ number_format($hargaMin, 0, ',', '.') }}
                            @else
                                <span class="text-slate-400 italic font-normal text-xs">Belum diisi</span>
                            @endif
                        </div>
                    </div>

                    <div class="bg-slate-50 dark:bg-white/[0.02] rounded-lg p-3 border border-slate-100 dark:border-white/5">
                        <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-500 font-semibold mb-1">Harga Max</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                            @if ($hargaMax !== null)
                                Rp {{ number_format($hargaMax, 0, ',', '.') }}
                            @else
                                <span class="text-slate-400 italic font-normal text-xs">Belum diisi</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Ringkasan Range (kalau ada) --}}
                @if ($hargaRange)
                    <div class="mt-3 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-lg p-3 flex items-center gap-2">
                        <i data-lucide="tag" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0"></i>
                        <div>
                            <div class="text-[10px] uppercase tracking-wider text-emerald-700 dark:text-emerald-400 font-semibold">Ringkasan</div>
                            <div class="text-sm font-bold text-emerald-800 dark:text-emerald-300">{{ $hargaRange }}</div>
                        </div>
                    </div>
                @endif

                {{-- Harga Satuan Teks (di bawah min/max) --}}
                @if ($item->harga_satuan_teks)
                    <div class="mt-3 pt-3 border-t border-slate-100 dark:border-white/5">
                        <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-500 font-semibold mb-1">
                            Harga Satuan Teks (Alternatif)
                        </div>
                        <div class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line">{{ $item->harga_satuan_teks }}</div>
                    </div>
                @endif
            </div>

            {{-- ===== BOX 1.5: KEYWORDS (BARU) ===== --}}
            @if ($item->keywords)
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3 flex items-center gap-2">
                        <i data-lucide="tags" class="w-4 h-4 text-emerald-500"></i> Keywords (Pencarian AI)
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach(explode(',', $item->keywords) as $kw)
                            @if(trim($kw) !== '')
                                <span class="px-2.5 py-1 bg-slate-50 dark:bg-white/5 text-slate-700 dark:text-slate-300 text-xs font-medium rounded-lg border border-slate-200 dark:border-white/10">
                                    {{ trim($kw) }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- ============ KOLOM KANAN (1/3) ============ --}}
        <div class="lg:col-span-1 space-y-4">

            {{-- STATUS & KATEGORI --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Info</h2>
                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">Kategori</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right text-xs font-medium">
                            {{ $item->kategori?->nama_kategori ?? '—' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">Status Perubahan</dt>
                        <dd class="text-right">
                            @php
                                $statusColor = match ($item->status_perubahan) {
                                    'BARU'    => 'emerald',
                                    'BERUBAH' => 'amber',
                                    'TETAP'   => 'slate',
                                    default   => 'slate',
                                };
                            @endphp
                            <span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-full
                                         bg-{{ $statusColor }}-100 dark:bg-{{ $statusColor }}-500/20
                                         text-{{ $statusColor }}-700 dark:text-{{ $statusColor }}-400">
                                {{ $item->status_perubahan }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">Aktif</dt>
                        <dd class="text-right">
                            @if ($item->aktif)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400">Aktif</span>
                            @else
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-400">Nonaktif</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- STATISTIK PENGGUNAAN --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Penggunaan</h2>
                <div class="space-y-3">
                    <div class="flex items-baseline justify-between">
                        <span class="text-xs text-slate-500 dark:text-slate-500">Total Usulan</span>
                        <span class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($totalPenggunaan) }}</span>
                    </div>
                    <div class="flex items-baseline justify-between">
                        <span class="text-xs text-slate-500 dark:text-slate-500">Tahun {{ $item->tahun_kamus }}</span>
                        <span class="text-lg font-semibold text-primary-600 dark:text-primary-400">{{ number_format($penggunaanTahunIni) }}</span>
                    </div>
                </div>
            </div>

            {{-- META --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Meta</h2>
                <dl class="space-y-3 text-xs">

                    {{-- Kode Konsep --}}
                    <div>
                        <dt class="text-slate-500 dark:text-slate-500 mb-0.5">Kode Konsep</dt>
                        <dd class="font-mono text-[10px] text-slate-700 dark:text-slate-300 break-all">
                            {{ $item->kode_konsep ?? '—' }}
                        </dd>
                    </div>

                    {{-- Tahun Sebelumnya (list multi-tahun) --}}
                    <div>
                        <dt class="text-slate-500 dark:text-slate-500 mb-1.5 font-semibold">Tahun Sebelumnya:</dt>
                        <dd>
                            @if (($versiLampau ?? collect())->isEmpty())
                                <span class="text-slate-400 dark:text-slate-500 italic text-[11px]">
                                    Belum ada versi di tahun sebelumnya
                                </span>
                            @else
                                <div class="space-y-1">
                                    @foreach ($versiLampau as $v)
                                        <a href="{{ route('operator.bappeda.kamus.show', $v->id) }}"
                                           class="flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg bg-slate-50 dark:bg-white/5 hover:bg-slate-100 dark:hover:bg-white/10 transition group">
                                            <div class="flex items-center gap-1.5 min-w-0 flex-1">
                                                <span class="text-[11px] font-bold text-primary-600 dark:text-primary-400 flex-shrink-0">
                                                    {{ $v->tahun_kamus }}
                                                </span>
                                                @php
                                                    $sColor = match ($v->status_perubahan) {
                                                        'BARU'    => 'emerald',
                                                        'BERUBAH' => 'amber',
                                                        'TETAP'   => 'slate',
                                                        default   => 'slate',
                                                    };
                                                @endphp
                                                <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded-full flex-shrink-0
                                                             bg-{{ $sColor }}-100 dark:bg-{{ $sColor }}-500/20
                                                             text-{{ $sColor }}-700 dark:text-{{ $sColor }}-400">
                                                    {{ $v->status_perubahan }}
                                                </span>
                                                <span class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                                                    {{ $v->nama_item }}
                                                </span>
                                            </div>
                                            <i data-lucide="arrow-right" class="w-3 h-3 text-slate-400 opacity-60 group-hover:opacity-100 group-hover:text-primary-600 flex-shrink-0"></i>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </dd>
                    </div>

                    {{-- Timestamps --}}
                    <div>
                        <dt class="text-slate-500 dark:text-slate-500 mb-0.5">Dibuat</dt>
                        <dd class="text-slate-700 dark:text-slate-300">{{ $item->created_at->format('d M Y, H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-500 mb-0.5">Terakhir Diubah</dt>
                        <dd class="text-slate-700 dark:text-slate-300">{{ $item->updated_at->format('d M Y, H:i') }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

</x-layouts.operator>