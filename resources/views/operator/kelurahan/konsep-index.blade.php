<x-layouts.operator title="Konsep {{ label_kelurahan() }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="konsep">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif

    <div class="mb-6 flex flex-col md:flex-row md:items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                Daftar Konsep {{ label_kelurahan() }} (Form 1)
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Riwayat konsep pembangunan {{ label_kelurahan() }} {{ auth()->user()->wilayah?->nama }}.
                <br><span class="text-xs">(Konsep tahun lalu hanya bisa dilihat (readonly).)</span>
            </p>
        </div>

        {{-- ============ TOMBOL PERMANEN BUAT / BUKA KONSEP TAHUN AKTIF ============ --}}
        <div class="flex-shrink-0">
            @if (! $periodeAktif)
                {{-- Periode tutup → disabled --}}
                <button type="button" disabled
                        title="Periode perencanaan {{ $tahunAktif }} belum dibuka atau sudah ditutup. Hubungi Bappeda untuk membuka siklus."
                        class="inline-flex items-center gap-2 rounded-lg bg-slate-200 dark:bg-white/10 text-slate-500 dark:text-slate-400 px-4 py-2.5 text-sm font-semibold cursor-not-allowed opacity-70">
                    <i data-lucide="calendar-x" class="w-4 h-4"></i>
                    Siklus {{ $tahunAktif }} Belum Dibuka
                </button>
            @elseif ($adaKonsepTahunIni)
                {{-- Sudah ada konsep → tombol "Buka Konsep" (edit/lihat) --}}
                <a href="{{ route('operator.kelurahan.konsep.form', ['tahun' => $tahunAktif]) }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-slate-600 hover:bg-slate-800 dark:bg-slate-500 dark:hover:bg-slate-600 text-white px-4 py-2.5 text-sm font-semibold transition shadow-sm">
                    <i data-lucide="{{ $adaKonsepTahunIni->status === \App\Enums\StatusKonsep::DRAFT ? 'pencil' : 'eye' }}" class="w-4 h-4"></i>
                    {{ $adaKonsepTahunIni->status === \App\Enums\StatusKonsep::DRAFT ? 'Lanjutkan' : 'Buka' }} Konsep {{ $tahunAktif }}
                </a>
            @else
                {{-- Belum ada konsep → tombol "Buat Konsep" primary --}}
                <a href="{{ route('operator.kelurahan.konsep.form', ['tahun' => $tahunAktif]) }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2.5 text-sm font-semibold transition shadow-sm shadow-primary-600/30">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Buat Konsep {{ $tahunAktif }}
                </a>
            @endif
        </div>
    </div>

    {{-- Banner periode --}}
    @if (! $periodeAktif && ! $adaKonsepTahunIni)
        <div class="mb-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-3 flex items-start gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
            <p class="text-xs text-amber-800 dark:text-amber-300">
                <strong>Periode perencanaan {{ $tahunAktif }} belum dibuka.</strong>
                Konsep baru belum bisa dibuat. Hubungi Bappeda untuk membuka siklus.
            </p>
        </div>
    @endif

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Tahun Siklus</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Jumlah {{ label_kampung() }}</th>
                        <th class="px-4 py-3">Terakhir Diubah</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5 text-slate-600 dark:text-slate-400">

                    @forelse ($konsepList as $k)
                        @php
                            $isActiveYear = $k->tahun_siklus === $tahunAktif;
                            $isDraft = $k->status === \App\Enums\StatusKonsep::DRAFT;
                            $canEdit = $isActiveYear && $isDraft && $periodeAktif;

                            $isPastYear = $k->tahun_siklus < $tahunAktif;
                            $isFinal = $k->status === \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA;

                            // ✅ CEK ADANYA REVISI AKTIF
                            $hasActiveRevision = $k->permintaanPerbaikan->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI', 'DIPERBAIKI'])->isNotEmpty();
                            
                            // ✅ CEK REVISI YANG MENUNGGU FINALISASI BAPPEDA (Sudah lolos Kecamatan)
                            $latestReq = $k->permintaanPerbaikan->sortByDesc('diminta_pada')->first();
                            $needsBappedaFinalization = false;
                            if ($latestReq && $latestReq->status === \App\Enums\StatusPermintaanKonsep::SELESAI && $latestReq->diverifikasi_pada) {
                                // TAMBAHKAN !$k->diverifikasi_bappeda_pada || DI SINI
                                $needsBappedaFinalization = !$k->diverifikasi_bappeda_pada || $latestReq->diverifikasi_pada->gt($k->diverifikasi_bappeda_pada);
                            }

                            // Tombol cetak aktif JIKA (Tahun lampau ATAU Final) DAN tidak ada revisi aktif / yang belum difinalisasi
                            $isPrintable = ($isPastYear || $isFinal) && !$hasActiveRevision && !$needsBappedaFinalization;

                            // Redaksi Tooltip Dinamis
                            if ($hasActiveRevision || $needsBappedaFinalization) {
                                $printTitle = 'Tidak bisa dicetak: Sedang dalam proses perbaikan/revisi.';
                            } elseif ($isPrintable) {
                                $printTitle = 'Cetak Form 1 tahun ' . $k->tahun_siklus;
                            } else {
                                $printTitle = 'Form 1 hanya bisa dicetak setelah Konsep disetujui final oleh Bappeda.';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 font-bold text-slate-900 dark:text-white">
                                {{ $k->tahun_siklus }}
                                @if ($isActiveYear)
                                    <span class="ml-1.5 text-[10px] font-medium px-1.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400">
                                        Aktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-white/10">
                                    {{ $k->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3">{{ $k->kampung->count() }}</td>
                            <td class="px-4 py-3 text-xs">
                                {{ $k->updated_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('operator.kelurahan.konsep.form', ['tahun' => $k->tahun_siklus]) }}"
                                       class="inline-flex items-center gap-1 text-xs font-semibold px-3 py-1.5 rounded-lg transition
                                              {{ $canEdit
                                                    ? 'text-primary-600 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 dark:bg-primary-500/10 dark:hover:bg-primary-500/20'
                                                    : 'text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10' }}">
                                        @if ($canEdit)
                                            <i data-lucide="pencil" class="w-3 h-3"></i> Edit
                                        @else
                                            <i data-lucide="eye" class="w-3 h-3"></i> Lihat
                                        @endif
                                    </a>

                                    @if ($isPrintable)
                                        <a href="{{ route('operator.kelurahan.cetak-form1', ['tahun' => $k->tahun_siklus]) }}"
                                           target="_blank" rel="noopener" title="{{ $printTitle }}"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:text-emerald-900 bg-emerald-50 hover:bg-emerald-100 dark:text-emerald-400 dark:bg-emerald-500/10 dark:hover:bg-emerald-500/20 px-3 py-1.5 rounded-lg transition">
                                            <i data-lucide="printer" class="w-3 h-3"></i> Cetak
                                        </a>
                                    @else
                                        <button type="button" disabled title="{{ $printTitle }}"
                                                class="inline-flex items-center gap-1 text-xs font-semibold text-slate-400 dark:text-slate-500 bg-slate-100 dark:bg-white/5 px-3 py-1.5 rounded-lg cursor-not-allowed opacity-60">
                                            <i data-lucide="printer" class="w-3 h-3"></i> Cetak
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center">
                                <i data-lucide="file-text" class="w-10 h-10 text-slate-300 dark:text-white/20 mx-auto mb-2"></i>
                                <p class="text-sm text-slate-500 dark:text-slate-400">
                                    Belum ada konsep di tahun mana pun.
                                </p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                                    @if ($periodeAktif)
                                        Klik tombol <strong>"Buat Konsep {{ $tahunAktif }}"</strong> di atas untuk memulai.
                                    @else
                                        Siklus {{ $tahunAktif }} belum dibuka oleh Bappeda.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

</x-layouts.operator>