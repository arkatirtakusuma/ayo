<x-layouts.operator title="Konsep {{ label_kelurahan() }} TA {{ $tahun }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="konsep">

    {{-- Load Tom Select via CDN --}}
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">

    @push('styles')
    <style>
        /* Styling Tom Select (Menyesuaikan Light/Dark Mode) */
        .ts-wrapper.single .ts-control {
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
            border-radius: 0.5rem !important;
            padding: 0.5rem 0.75rem !important;
            min-height: 38px;
            font-size: 0.875rem !important;
            box-shadow: none !important;
        }
        html.dark .ts-wrapper.single .ts-control {
            background-color: #0F1014 !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
        }
        .ts-wrapper.focus .ts-control {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2) !important;
        }
        .ts-wrapper.single .ts-control .item { color: #0f172a !important; }
        html.dark .ts-wrapper.single .ts-control .item { color: #ffffff !important; }
        
        /* Dropdown Container */
        .ts-dropdown {
            background-color: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 0.5rem !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1) !important;
            z-index: 9999 !important;
            margin-top: 4px !important;
        }
        html.dark .ts-dropdown {
            background-color: #16171C !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        .ts-dropdown .option { color: #334155 !important; padding: 8px 12px !important; }
        html.dark .ts-dropdown .option { color: #cbd5e1 !important; }
        .ts-dropdown .option:hover, .ts-dropdown .option.active {
            background-color: #eff6ff !important; color: #1d4ed8 !important;
        }
        html.dark .ts-dropdown .option:hover, html.dark .ts-dropdown .option.active {
            background-color: rgba(59, 130, 246, 0.2) !important; color: #ffffff !important;
        }
    </style>
    @endpush

    @php
        $permintaanMenungguVerifikasi = $konsep
            ? $konsep->permintaanPerbaikan
                ->where('status', \App\Enums\StatusPermintaanKonsep::DIPERBAIKI)
                ->sortByDesc('selesai_pada')
                ->first()
            : null;

        $badgeType = null;
        $badgeText = '';
        $badgeIcon = '';
        $badgeTitle = '';

        if ($isLocked && $isTahunAktif && $periodeAktif) {
            $badgeType = 'locked';
            $lockReason = match ($konsep->status->value) {
                'DISEPAKATI_FORUM' => $permintaanMenungguVerifikasi
                    ? 'Verifikasi Perbaikan ' . label_wilayah()
                    : 'Menunggu Verifikasi ' . label_wilayah(),
                'DIVERIFIKASI_KECAMATAN' => $permintaanMenungguVerifikasi
                    ? 'Verifikasi Perbaikan Bappeda'
                    : 'Menunggu Verifikasi Bappeda',
                'DIVERIFIKASI_BAPPEDA' => 'Final Disetujui',
                default => 'Menunggu Verifikasi',
            };
            $badgeText = 'Terkunci — ' . $lockReason;
            $badgeIcon = 'lock';
            $badgeTitle = $lockReason;
        } elseif (! $isTahunAktif) {
            $badgeType = 'archive';
            $badgeText = 'Arsip Tahun ' . $tahun;
            $badgeIcon = 'archive';
            $badgeTitle = 'Hanya bisa dilihat';
        } elseif (! $periodeAktif) {
            $badgeType = 'closed';
            $badgeText = 'Siklus Belum Dibuka / Ditutup';
            $badgeIcon = 'calendar-x';
            $badgeTitle = 'Siklus tahun ini belum dibuka atau sudah ditutup';
        }
    @endphp

    {{-- ============ BREADCRUMB ============ --}}
    <a href="{{ route('operator.kelurahan.konsep') }}"
       class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 mb-3">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        Kembali ke Daftar Konsep
    </a>

    @if ($isTahunAktif && ! $periodeAktif)
        <div class="mb-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-3 flex items-start gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
            <p class="text-xs text-amber-800 dark:text-amber-300">
                <strong>Periode perencanaan {{ $tahun }} belum dibuka atau sudah ditutup.</strong>
                Form readonly — Anda hanya bisa melihat data lama. Hubungi Bappeda untuk membuka siklus.
            </p>
        </div>
    @elseif (! $isTahunAktif)
        <div class="mb-4 bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl p-3 flex items-start gap-2">
            <i data-lucide="archive" class="w-4 h-4 text-slate-600 dark:text-slate-400 flex-shrink-0 mt-0.5"></i>
            <p class="text-xs text-slate-700 dark:text-slate-300">
                <strong>Menampilkan konsep tahun {{ $tahun }} (arsip).</strong>
                Tahun aktif saat ini adalah <strong>{{ $tahunAktif }}</strong>.
                <a href="{{ route('operator.kelurahan.konsep') }}" class="underline hover:no-underline">Kembali ke daftar</a>.
            </p>
        </div>
    @endif

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif

    @if (session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)
                <div>• {{ $e }}</div>
            @endforeach
        </x-alert>
    @endif

    {{-- ============ HEADER + BADGE ============ --}}
    <div class="mb-6 flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                Konsep {{ label_kelurahan() }} {{ auth()->user()->wilayah?->nama }} TA {{ $tahun }}
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Tema Utama, Konsep Pembangunan, dan Lokasi Prioritas {{ label_kelurahan() }} {{ auth()->user()->wilayah?->nama }}.
            </p>
        </div>
        @if ($badgeType === 'locked')
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-500/30 text-xs font-semibold"
                  title="{{ $badgeTitle }}">
                <i data-lucide="{{ $badgeIcon }}" class="w-3.5 h-3.5"></i>
                {{ $badgeText }}
            </span>
        @elseif ($badgeType === 'archive')
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-white/10 text-xs font-semibold"
                  title="{{ $badgeTitle }}">
                <i data-lucide="{{ $badgeIcon }}" class="w-3.5 h-3.5"></i>
                {{ $badgeText }}
            </span>
        @elseif ($badgeType === 'closed')
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-white/10 text-xs font-semibold"
                  title="{{ $badgeTitle }}">
                <i data-lucide="{{ $badgeIcon }}" class="w-3.5 h-3.5"></i>
                {{ $badgeText }}
            </span>
        @endif
    </div>

    {{-- ============ BANNER STATUS ============ --}}
    @if ($konsep && $konsep->status === \App\Enums\StatusKonsep::DRAFT)
        <div class="bg-blue-100 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4 mb-6">
            <div class="flex items-start gap-3">
                <i data-lucide="info" class="w-5 h-5 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                <div class="flex-1">
                    <h3 class="text-sm font-semibold text-blue-900 dark:text-blue-200">
                        {{ $isTahunAktif ? 'Konsep masih berstatus Draft' : 'Draft tidak selesai dari tahun ' . $tahun }}
                    </h3>
                    <p class="text-xs text-blue-700 dark:text-blue-300 mt-1">
                        @if ($isTahunAktif && $periodeAktif)
                            Lengkapi Tema Utama dan Konsep Kampung. Jika sudah disepakati di forum, ajukan ke {{ label_wilayah() }} untuk diverifikasi.
                        @else
                            Konsep ini masih draft dan tidak diajukan. Sudah tidak bisa diedit.
                        @endif
                    </p>
                    @if ($isTahunAktif && $periodeAktif && $konsep)
                        <form method="POST" action="{{ route('operator.kelurahan.konsep.ajukan', $konsep->id) }}" class="mt-3">
                            @csrf
                            <button type="submit" onclick="return confirm('Ajukan konsep ke {{ label_wilayah() }}? Pastikan sudah disepakati di forum.')"
                                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                                Ajukan ke {{ label_wilayah() }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

    @elseif ($konsep && $konsep->status === \App\Enums\StatusKonsep::DISEPAKATI_FORUM)
        @php
            $perbaikanKec = $permintaanAktif->filter(fn ($p) => in_array($p->asal_permintaan, [null, 'KECAMATAN']))->first();
            $verifikasiKec = $permintaanMenungguVerifikasi && in_array($permintaanMenungguVerifikasi->asal_permintaan, [null, 'KECAMATAN'])
                ? $permintaanMenungguVerifikasi
                : null;
        @endphp

        @if ($perbaikanKec)
            <div class="bg-amber-100 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4 mb-6">
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                    <div>
                        <p class="text-sm font-medium text-amber-800 dark:text-amber-300">
                            {{ label_wilayah() }} meminta perbaikan konsep:
                            <strong>{{ $perbaikanKec->alasan }}</strong>
                        </p>
                        @if ($perbaikanKec->saran)
                            <p class="text-xs text-amber-700 dark:text-amber-400 italic mt-1">Saran: {{ $perbaikanKec->saran }}</p>
                        @endif
                        <p class="text-[11px] text-amber-600 dark:text-amber-500 mt-1">
                            Diminta {{ $perbaikanKec->diminta_pada->format('d M Y, H:i') }} WIB · status: {{ $perbaikanKec->status->label() }}
                        </p>
                    </div>
                </div>
            </div>
        @elseif ($verifikasiKec)
            <div class="bg-emerald-100 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4 mb-6 flex items-start gap-3">
                <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                <p class="text-sm font-medium text-emerald-800 dark:text-emerald-300">
                    Perbaikan konsep telah dikirim ke {{ label_wilayah() }} pada
                    {{ $verifikasiKec->selesai_pada?->format('d M Y, H:i') ?? $verifikasiKec->updated_at->format('d M Y, H:i') }} WIB.
                    Menunggu verifikasi ulang.
                </p>
            </div>
        @else
            <div class="bg-emerald-100 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4 mb-6 flex items-start gap-3">
                <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                <p class="text-sm font-medium text-emerald-800 dark:text-emerald-300">
                    Konsep sudah diajukan ke {{ label_wilayah() }} pada
                    {{ $konsep->disepakati_forum_pada?->format('d M Y, H:i') }} WIB.
                    Menunggu verifikasi.
                </p>
            </div>
        @endif

    @elseif ($konsep && $konsep->status->value === 'DIVERIFIKASI_KECAMATAN')
        @php
            // Cek apakah ada permintaan dari Bappeda yang belum diteruskan Kecamatan
            $bappedaReq = $latestRequest && $latestRequest->asal_permintaan === 'BAPPEDA' && $latestRequest->status === \App\Enums\StatusPermintaanKonsep::MENUNGGU;
        @endphp

        @if ($bappedaReq)
            {{-- Banner Orange: Permintaan Bappeda masih di meja Kecamatan --}}
            <div class="bg-orange-100 dark:bg-orange-500/10 border border-orange-200 dark:border-orange-500/30 rounded-xl p-4 mb-6 flex items-start gap-3">
                <i data-lucide="clock" class="w-5 h-5 text-orange-600 dark:text-orange-400 flex-shrink-0 mt-0.5"></i>
                <div>
                    <p class="text-sm font-medium text-orange-800 dark:text-orange-300">
                        Bappeda telah meminta perbaikan konsep.
                    </p>
                    <p class="text-xs text-orange-700 dark:text-orange-400 mt-1">
                        Saat ini permintaan sedang berada di {{ label_wilayah() }}. Mohon tunggu hingga {{ label_wilayah_lower() }} meneruskan permintaan tersebut ke {{ label_kelurahan_lower() }}.
                    </p>
                </div>
            </div>

        @elseif ($permintaanAktif->isNotEmpty())
            {{-- Banner Kuning: Kecamatan sudah meneruskan ke Kelurahan --}}
            <div class="bg-amber-100 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4 mb-6 flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                <div>
                    <p class="text-sm font-medium text-amber-800 dark:text-amber-300">
                        Terdapat permintaan perbaikan konsep dari {{ label_wilayah() }}.
                    </p>
                    <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                        Silakan periksa kotak peringatan di bawah untuk melihat detail perbaikan, lalu klik "Mulai Perbaikan".
                    </p>
                </div>
            </div>

        @else
            {{-- Banner Biru: Default menunggu Bappeda (Jika tidak ada revisi apapun) --}}
            <div class="bg-blue-100 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4 mb-6 flex items-start gap-3">
                <i data-lucide="shield-check" class="w-5 h-5 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                <p class="text-sm font-medium text-blue-800 dark:text-blue-300">
                    Konsep telah diverifikasi oleh {{ label_wilayah() }}
                    @if ($konsep->diverifikasi_kecamatan_pada)
                        pada {{ $konsep->diverifikasi_kecamatan_pada->format('d M Y, H:i') }} WIB
                    @endif.
                    Menunggu verifikasi Bappeda.
                </p>
            </div>
        @endif

        @elseif ($konsep && $konsep->status->value === 'DIVERIFIKASI_BAPPEDA')
        @php
            $bappedaReq = $latestRequest && $latestRequest->asal_permintaan === 'BAPPEDA' ? $latestRequest : null;
            
            // ✅ PERBAIKAN: Tambahan pengecekan !$konsep->diverifikasi_bappeda_pada di sini
            $butuhFinalisasiBappeda = $bappedaReq && $bappedaReq->status === \App\Enums\StatusPermintaanKonsep::SELESAI 
                && $bappedaReq->diverifikasi_pada 
                && (!$konsep->diverifikasi_bappeda_pada || $bappedaReq->diverifikasi_pada->gt($konsep->diverifikasi_bappeda_pada));
        @endphp

        @if ($bappedaReq && in_array($bappedaReq->status, [\App\Enums\StatusPermintaanKonsep::MENUNGGU, \App\Enums\StatusPermintaanKonsep::SEDANG_DIPERBAIKI]))
            <div class="bg-amber-100 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4 mb-6">
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                    <div>
                        <p class="text-sm font-medium text-amber-800 dark:text-amber-300">
                            <strong>Bappeda meminta perbaikan:</strong> {{ $bappedaReq->alasan }}
                        </p>
                        @if ($bappedaReq->saran)
                            <p class="text-xs text-amber-700 dark:text-amber-400 italic mt-1">Saran: {{ $bappedaReq->saran }}</p>
                        @endif
                    </div>
                </div>
            </div>
        @elseif ($bappedaReq && $bappedaReq->status === \App\Enums\StatusPermintaanKonsep::DIPERBAIKI)
            <div class="bg-blue-100 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4 mb-6 flex items-start gap-3">
                <i data-lucide="send" class="w-5 h-5 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                <p class="text-sm font-medium text-blue-800 dark:text-blue-300">
                    Perbaikan telah dikirim pada {{ $bappedaReq->selesai_pada?->format('d M Y, H:i') }} WIB. Menunggu verifikasi final dari Bappeda.
                </p>
            </div>
        @elseif ($butuhFinalisasiBappeda)
            <div class="bg-orange-100 dark:bg-orange-500/10 border border-orange-200 dark:border-orange-500/30 rounded-xl p-4 mb-6 flex items-start gap-3">
                <i data-lucide="clock" class="w-5 h-5 text-orange-600 dark:text-orange-400 flex-shrink-0 mt-0.5"></i>
                <p class="text-sm font-medium text-orange-800 dark:text-orange-300">
                    Perbaikan telah diverifikasi oleh {{ label_wilayah() }}. Menunggu finalisasi (persetujuan ulang) dari Bappeda.
                </p>
            </div>
        @else
            <div class="bg-emerald-100 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4 mb-6 flex items-start gap-3">
                <i data-lucide="badge-check" class="w-5 h-5 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                <p class="text-sm font-medium text-emerald-800 dark:text-emerald-300">
                    Konsep telah <strong>disetujui final</strong> oleh Bappeda
                    @if ($konsep->diverifikasi_bappeda_pada)
                        pada {{ $konsep->diverifikasi_bappeda_pada->format('d M Y, H:i') }} WIB
                    @endif.
                </p>
            </div>
        @endif

    @elseif (! $konsep)
        <div class="bg-blue-100 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4 mb-6 flex items-start gap-3">
            <i data-lucide="sparkles" class="w-5 h-5 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
            <p class="text-sm font-medium text-blue-800 dark:text-blue-300">
                @if ($isTahunAktif && $periodeAktif)
                    Konsep {{ label_kelurahan_lower() }} tahun <strong>{{ $tahun }}</strong> belum dibuat. Isi Tema Utama di bawah untuk memulai.
                @else
                    Konsep {{ label_kelurahan_lower() }} tahun <strong>{{ $tahun }}</strong> belum dibuat dan periode sudah tidak aktif.
                @endif
            </p>
        </div>
    @endif

    {{-- ============ PERMINTAAN PERBAIKAN AKTIF ============ --}}
    @if ($permintaanAktif->isNotEmpty())
        <div class="mb-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
            <div class="flex items-start gap-3 mb-3">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                    Ada {{ $permintaanAktif->count() }} permintaan perbaikan aktif.
                </h3>
            </div>
            <div class="space-y-2">
                @foreach ($permintaanAktif as $p)
                    @php
                        // Cek asal permintaan sebenarnya berdasarkan user yang membuat
                        $isFromBappeda = $p->peminta && $p->peminta->role === \App\Enums\Role::BAPPEDA;
                        $asalTeks = $isFromBappeda ? 'Bappeda (via ' . label_wilayah() . ')' : label_wilayah();
                    @endphp
                    <div class="bg-white dark:bg-[#16171C] rounded-lg p-4 border border-amber-200 dark:border-amber-500/30 shadow-sm relative overflow-hidden">
                        {{-- Garis kuning di kiri sebagai penanda --}}
                        <div class="absolute left-0 top-0 bottom-0 w-1 bg-amber-400"></div>
                        
                        <div class="flex items-start justify-between gap-2 mb-2 pl-2">
                            <div class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider">
                                {{ $p->jenis->label() }}
                                <span class="text-[10px] font-normal text-slate-500 dark:text-slate-400 normal-case ml-1">
                                    · dari {{ $asalTeks }}
                                </span>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400">
                                {{ $p->status->label() }}
                            </span>
                        </div>
                        
                        <div class="pl-2">
                            <p class="text-sm text-slate-800 dark:text-slate-200 mb-1 font-medium">{{ $p->alasan }}</p>
                            @if ($p->saran)
                                <p class="text-xs text-slate-600 dark:text-slate-400 italic mb-2 bg-slate-50 dark:bg-white/5 p-2 rounded">
                                    <strong>Saran:</strong> {{ $p->saran }}
                                </p>
                            @endif
                            
                            <p class="text-[10px] text-slate-500 dark:text-slate-500 mb-3 border-b border-slate-100 dark:border-white/5 pb-2">
                                <i data-lucide="user" class="w-3 h-3 inline mr-1"></i>
                                Diminta oleh: <strong>{{ $p->peminta?->name ?? 'Operator' }}</strong> · {{ $p->diminta_pada->format('d M Y, H:i') }} WIB
                            </p>

                            @if ($isTahunAktif && $periodeAktif)
                                @if ($p->status->value === 'MENUNGGU')
                                    <form method="POST" action="{{ route('operator.kelurahan.konsep.tanggapi', $p->id) }}">
                                        @csrf
                                        <input type="hidden" name="aksi" value="proses">
                                        <button type="submit" class="text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition shadow-sm">
                                            Mulai Perbaikan
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('operator.kelurahan.konsep.tanggapi', $p->id) }}" class="flex flex-col gap-2">
                                        @csrf
                                        <input type="hidden" name="aksi" value="selesai">
                                        <input type="text" name="catatan_kelurahan" required maxlength="1000"
                                               placeholder="Catatan: jelaskan apa yang sudah Anda perbaiki..."
                                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-[#0F1014] text-xs px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                                        <button type="submit" class="self-end text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg transition shadow-sm">
                                            Tandai Selesai & Kirim ke {{ label_wilayah() }}
                                        </button>
                                    </form>
                                @endif
                            @else
                                <p class="text-[11px] italic text-slate-500 bg-slate-100 dark:bg-white/5 p-2 rounded">
                                    (Tindakan tidak tersedia karena bukan tahun aktif atau periode sudah tidak berjalan.)
                                </p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ============ TEMA UTAMA ============ --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 mb-6 {{ $isReadonly ? 'opacity-80' : '' }}">
        <form method="POST" action="{{ route('operator.kelurahan.konsep.simpan') }}" id="formKonsepUtama">
            @csrf

            <div class="mb-6">
                <label class="block text-sm font-medium text-slate-900 dark:text-white mb-2">Tema Utama {{ label_kelurahan() }}</label>
                <input type="hidden" name="tema_utama" id="input_tema_utama" value="{{ old('tema_utama', $konsep->tema_utama ?? '') }}">
                <div class="quill-wrapper" style="border: 1px solid #cbd5e1; border-radius: 0.5rem; overflow: hidden; background-color: #ffffff;">
                    <div id="editor_tema_utama" class="bg-white dark:bg-[#0F1014] min-h-[150px]"></div>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-slate-900 dark:text-white mb-2">Lokasi Prioritas Pembangunan</label>
                <input type="hidden" name="lokasi_prioritas_utama" id="input_lokasi_prioritas" value="{{ old('lokasi_prioritas_utama', $konsep->lokasi_prioritas_utama ?? '') }}">
                <div class="quill-wrapper" style="border: 1px solid #cbd5e1; border-radius: 0.5rem; overflow: hidden; background-color: #ffffff;">
                    <div id="editor_lokasi_prioritas" class="bg-white dark:bg-[#0F1014] min-h-[150px]"></div>
                </div>
            </div>

            <button type="submit" id="btnSimpanKonsep"
                    {{ $isReadonly ? 'disabled' : '' }}
                    class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-6 py-2 rounded-lg transition
                           {{ $isReadonly ? 'opacity-50 cursor-not-allowed hover:bg-primary-600' : '' }}">
                Simpan Konsep
            </button>
        </form>
    </div>

    {{-- ============ KONSEP KAMPUNG ============ --}}
    <div x-data="konsepKampung()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 {{ $isReadonly ? 'opacity-80' : '' }}">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Konsep {{ label_kampung() }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ $konsep?->kampung->count() ?? 0 }} {{ label_kampung_lower() }} terdaftar
                </p>
            </div>
            <button type="button" x-on:click="openTambah()"
                    {{ $isReadonly ? 'disabled' : '' }}
                    class="inline-flex items-center gap-1.5 text-xs font-semibold bg-primary-600 hover:bg-primary-700 text-white px-3 py-2 rounded-lg transition
                           {{ $isReadonly ? 'opacity-50 cursor-not-allowed hover:bg-primary-600' : '' }}">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                Tambah Konsep {{ label_kampung() }}
            </button>
        </div>

        @if (! $konsep || $konsep->kampung->isEmpty())
            <div class="text-center py-8 border-2 border-dashed border-slate-200 dark:border-white/10 rounded-lg">
                <i data-lucide="folder-open" class="w-10 h-10 text-slate-300 dark:text-white/20 mx-auto mb-2"></i>
                <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada konsep {{ label_kampung_lower() }}.</p>
                <p class="text-xs text-slate-400 dark:text-slate-500">
                    {{ $isReadonly ? 'Tambah konsep kampung dinonaktifkan.' : 'Klik "Tambah ' . label_kampung() . '" untuk menambahkan.' }}
                </p>
            </div>
        @else
        <div class="space-y-2">
            @foreach ($konsep->kampung as $k)
                @php
                    $editJson = json_encode(
                        [
                            'id' => $k->id,
                            'id_wilayah_kampung' => $k->id_wilayah_kampung ?? '',
                            'nama_kampung' => $k->nama_kampung,
                            'konsep_pembangunan' => $k->konsep_pembangunan,
                            'lokasi_prioritas' => $k->lokasi_prioritas,
                        ],
                        JSON_HEX_APOS
                    );
                    $hapusJson = json_encode(
                        ['id' => $k->id, 'nama_kampung' => $k->nama_kampung],
                        JSON_HEX_APOS
                    );
                @endphp
                <div class="p-3 rounded-lg border border-slate-200 dark:border-white/5 hover:border-primary-300 dark:hover:border-primary-500/30 bg-slate-50 dark:bg-white/[0.02] transition">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-sm text-slate-900 dark:text-white">{{ $k->nama_kampung }}</div>

                            @if ($k->konsep_pembangunan)
                                <div class="text-xs text-slate-600 dark:text-slate-400 mt-1 wysiwyg-content line-clamp-2">
                                    {!! $k->konsep_pembangunan !!}
                                </div>
                            @endif

                            @if ($k->lokasi_prioritas)
                                <div class="text-[11px] text-slate-500 dark:text-slate-500 mt-1 wysiwyg-content line-clamp-2 flex items-start gap-1">
                                    <i data-lucide="map-pin" class="w-3 h-3 mt-0.5 flex-shrink-0"></i>
                                    <div>{!! $k->lokasi_prioritas !!}</div>
                                </div>
                            @endif
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <button type="button"
                                    x-on:click='openEdit({!! $editJson !!})'
                                    title="{{ $isReadonly ? 'Tidak bisa diedit' : 'Edit' }}"
                                    {{ $isReadonly ? 'disabled' : '' }}
                                    class="p-1.5 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-primary-50 dark:hover:bg-primary-500/10 hover:text-primary-600 dark:hover:text-primary-400 transition
                                           {{ $isReadonly ? 'opacity-40 cursor-not-allowed hover:bg-transparent hover:text-slate-500' : '' }}">
                                <i data-lucide="edit" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button"
                                    x-on:click='openHapus({!! $hapusJson !!})'
                                    title="{{ $isReadonly ? 'Tidak bisa dihapus' : 'Hapus' }}"
                                    {{ $isReadonly ? 'disabled' : '' }}
                                    class="p-1.5 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-400 transition
                                           {{ $isReadonly ? 'opacity-40 cursor-not-allowed hover:bg-transparent hover:text-slate-500' : '' }}">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @endif

        {{-- MODAL TAMBAH / EDIT --}}
        <div x-show="showModal" x-cloak
             x-on:keydown.escape.window="showModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             style="display: none;">
            <form method="POST" action="{{ route('operator.kelurahan.konsep.kampung.simpan') }}"
                  x-on:click.outside="showModal = false"
                  x-on:submit="syncQuillKampung()"
                  class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 dark:border-white/10 flex flex-col max-h-[90vh]">
                @csrf
                <input type="hidden" name="id_kampung" x-model="formData.id_kampung">

                <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white"
                        x-text="formData.id_kampung ? 'Edit {{ label_kampung() }}' : 'Tambah {{ label_kampung() }}'"></h3>
                    <button type="button" x-on:click="showModal = false"
                            class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/5 transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="p-6 space-y-4 overflow-y-auto">
                    {{-- MODE TAMBAH: Gunakan Tom Select --}}
                    <div x-show="!formData.id_kampung">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Pilih {{ label_kampung() }} <span class="text-red-500">*</span>
                        </label>
                        <select id="select-kampung" name="id_wilayah_kampung" x-bind:required="!formData.id_kampung">
                            <option value=""></option>
                            @foreach($kampungs as $kmp)
                                <option value="{{ $kmp->id }}">{{ $kmp->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- MODE EDIT: Gunakan Input Readonly (Kampung tidak boleh diubah) --}}
                    <div x-show="formData.id_kampung">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ label_kampung() }}
                        </label>
                        <input type="text" x-model="formData.nama_kampung" readonly
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-100 dark:bg-white/5 text-sm px-3 py-2 text-slate-500 cursor-not-allowed">
                        {{-- Hidden input agar ID tetap terkirim ke backend saat submit --}}
                        <input type="hidden" name="id_wilayah_kampung" x-model="formData.id_wilayah_kampung">
                    </div>
                    
                    <!-- Hidden input untuk menjaga kompatibilitas backend -->
                    <input type="hidden" name="nama_kampung" x-model="formData.nama_kampung">

                    <div class="mb-3">
                        <label class="block text-xs font-medium mb-1">Tema Utama {{ label_kampung() }}</label>
                        <input type="hidden" name="konsep_pembangunan" id="input_tema_kampung">
                        <div class="quill-wrapper" style="border: 1px solid #cbd5e1; border-radius: 0.5rem; overflow: hidden; background-color: #ffffff;">
                            <div id="editor_tema_kampung" class="bg-white dark:bg-[#0F1014] min-h-[100px]"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="block text-xs font-medium mb-1">Lokasi Prioritas {{ label_kampung() }}</label>
                        <p class="text-[10px] text-slate-500 mb-1">Isi dengan nama tempat, jalan, RT/RW, atau patokan bangunan. (BUKAN nama kegiatan/usulan).</p>
                        <input type="hidden" name="lokasi_prioritas" id="input_lokasi_kampung">
                        <div class="quill-wrapper" style="border: 1px solid #cbd5e1; border-radius: 0.5rem; overflow: hidden; background-color: #ffffff;">
                            <div id="editor_lokasi_kampung" class="bg-white dark:bg-[#0F1014] min-h-[100px]"></div>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex items-center justify-end gap-2 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl shrink-0">
                    <button type="button" x-on:click="showModal = false"
                            class="px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg hover:bg-slate-50 dark:hover:bg-white/10 transition">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="!formData.nama_kampung.trim()"
                            :class="formData.nama_kampung.trim() ? 'bg-primary-600 hover:bg-primary-700' : 'bg-slate-300 dark:bg-white/10 cursor-not-allowed'"
                            class="px-4 py-2 text-sm font-semibold text-white rounded-lg transition">
                        <span x-text="formData.id_kampung ? 'Simpan Perubahan' : 'Tambah'"></span>
                    </button>
                </div>
            </form>
        </div>

        {{-- MODAL HAPUS --}}
        <div x-show="showHapusModal" x-cloak
             x-on:keydown.escape.window="showHapusModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             style="display: none;">
            <form method="POST" x-bind:action="formData.hapusUrl"
                  x-on:click.outside="showHapusModal = false"
                  class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-md border border-slate-200 dark:border-white/10 overflow-hidden">
                @csrf

                <div class="p-6 text-center">
                    <div class="w-14 h-14 mx-auto rounded-full bg-red-50 dark:bg-red-500/10 flex items-center justify-center mb-4">
                        <i data-lucide="alert-triangle" class="w-7 h-7 text-red-600 dark:text-red-400"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2">Hapus {{ label_kampung() }}?</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400">
                        Anda akan menghapus {{ label_kampung_lower() }}
                        <strong class="text-slate-900 dark:text-white" x-text="'&quot;' + formData.hapusNama + '&quot;'"></strong>.
                        Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex items-center gap-2 bg-slate-50 dark:bg-white/[0.02]">
                    <button type="button" x-on:click="showHapusModal = false"
                            class="flex-1 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg hover:bg-slate-50 dark:hover:bg-white/10 transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="flex-1 px-4 py-2 text-sm font-semibold bg-red-600 hover:bg-red-700 text-white rounded-lg transition">
                        Ya, Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($isReadonly)
        @push('styles')
        <style>
            .ql-toolbar.ql-snow { display: none !important; }
            .ql-editor { cursor: default !important; }
        </style>
        @endpush
    @endif

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    
    @php
        $hapusUrlTemplate = route('operator.kelurahan.konsep.kampung.hapus', ['id' => '__ID__']);
    @endphp
    <script>
        const KONSEP_READONLY = @json($isReadonly);

        let quillTemaKampung = null;
        let quillLokasiKampung = null;

        document.addEventListener('DOMContentLoaded', function() {
            const quillTemaUtama = new Quill('#editor_tema_utama', {
                theme: 'snow',
                readOnly: KONSEP_READONLY,
                modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
            });
            const quillLokasiUtama = new Quill('#editor_lokasi_prioritas', {
                theme: 'snow',
                readOnly: KONSEP_READONLY,
                modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
            });

            const valTemaUtama = document.getElementById('input_tema_utama').value;
            if (valTemaUtama) quillTemaUtama.clipboard.dangerouslyPasteHTML(valTemaUtama);

            const valLokasiUtama = document.getElementById('input_lokasi_prioritas').value;
            if (valLokasiUtama) quillLokasiUtama.clipboard.dangerouslyPasteHTML(valLokasiUtama);

            document.getElementById('formKonsepUtama').addEventListener('submit', function() {
                if (KONSEP_READONLY) return;
                document.getElementById('input_tema_utama').value = quillTemaUtama.root.innerHTML;
                document.getElementById('input_lokasi_prioritas').value = quillLokasiUtama.root.innerHTML;
            });
        });

        function syncQuillKampung() {
            if (quillTemaKampung && quillLokasiKampung) {
                document.getElementById('input_tema_kampung').value = quillTemaKampung.root.innerHTML;
                document.getElementById('input_lokasi_kampung').value = quillLokasiKampung.root.innerHTML;
            }
        }

        document.addEventListener('alpine:init', () => {
            Alpine.data('konsepKampung', () => ({
                showModal: false,
                showHapusModal: false,
                tsKampung: null,
                formData: {
                    id_kampung: '',
                    id_wilayah_kampung: '',
                    nama_kampung: '',
                    konsep_pembangunan: '',
                    lokasi_prioritas: '',
                    hapusUrl: '',
                    hapusNama: '',
                },
                hapusUrlTemplate: {!! json_encode($hapusUrlTemplate) !!},
                isReadonly: KONSEP_READONLY,

                initTomSelect() {
                    if (this.tsKampung) return;
                    const el = document.getElementById('select-kampung');
                    if (!el) return;

                    this.tsKampung = new TomSelect(el, {
                        placeholder: 'Cari {{ label_kampung_lower() }}...',
                        allowEmptyOption: true,
                        onChange: (value) => {
                            this.formData.id_wilayah_kampung = value;
                            if (value) {
                                const opt = el.querySelector(`option[value="${value}"]`);
                                this.formData.nama_kampung = opt ? opt.text : '';
                            } else {
                                this.formData.nama_kampung = '';
                            }
                        }
                    });
                },

                initQuill() {
                    if (!quillTemaKampung) {
                        quillTemaKampung = new Quill('#editor_tema_kampung', {
                            theme: 'snow',
                            readOnly: this.isReadonly,
                            modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
                        });
                        quillLokasiKampung = new Quill('#editor_lokasi_kampung', {
                            theme: 'snow',
                            readOnly: this.isReadonly,
                            modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
                        });
                    }
                },

                openTambah() {
                    if (this.isReadonly) return;
                    this.formData = { id_kampung: '', id_wilayah_kampung: '', nama_kampung: '', konsep_pembangunan: '', lokasi_prioritas: '', hapusUrl: '', hapusNama: '' };
                    this.showModal = true;

                    setTimeout(() => {
                        this.initTomSelect();
                        this.initQuill();
                        
                        if (this.tsKampung) this.tsKampung.clear();
                        quillTemaKampung.root.innerHTML = '';
                        quillLokasiKampung.root.innerHTML = '';
                        window.lucide && lucide.createIcons();
                    }, 200);
                },

                openEdit(k) {
                    if (this.isReadonly) return;
                    
                    this.formData = {
                        id_kampung: k.id,
                        id_wilayah_kampung: k.id_wilayah_kampung ? String(k.id_wilayah_kampung) : '',
                        nama_kampung: k.nama_kampung || '',
                        konsep_pembangunan: k.konsep_pembangunan || '',
                        lokasi_prioritas: k.lokasi_prioritas || '',
                        hapusUrl: '',
                        hapusNama: '',
                    };
                    this.showModal = true;

                    setTimeout(() => {
                        this.initTomSelect(); 
                        this.initQuill();
                        
                        // Tom Select kita biarkan kosong atau tersembunyi,
                        // karena field yang tampil adalah Text Input (Readonly).
                        
                        quillTemaKampung.clipboard.dangerouslyPasteHTML(k.konsep_pembangunan || '');
                        quillLokasiKampung.clipboard.dangerouslyPasteHTML(k.lokasi_prioritas || '');
                        window.lucide && lucide.createIcons();
                    }, 200);
                },

                openHapus(k) {
                    if (this.isReadonly) return;
                    this.formData.hapusUrl = this.hapusUrlTemplate.replace('__ID__', k.id);
                    this.formData.hapusNama = k.nama_kampung;
                    this.showHapusModal = true;
                    setTimeout(() => window.lucide && lucide.createIcons(), 50);
                },
            }));
        });
    </script>
    @endpush
</x-layouts.operator>