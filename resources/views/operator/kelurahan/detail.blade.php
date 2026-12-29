<x-layouts.operator title="Detail Usulan — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="semua">

    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" />
    @endpush

    <div x-data="inisiatifWizard()">

        {{-- Flash messages --}}
        @if (session('sukses'))
            <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
        @endif
        @if (request()->query('sukses') === 'edit_data')
            <x-alert type="success" class="mb-4">Data usulan berhasil diperbarui.</x-alert>
        @endif
        @if ($errors->any())
            <x-alert type="error" class="mb-4">
                @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </x-alert>
        @endif

        {{-- Back link (Diubah ke Semua Usulan) --}}
        <a href="{{ route('operator.kelurahan.semua') }}"
           class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 mb-4">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Semua Usulan
        </a>

        {{-- Header --}}
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight font-mono">
                    {{ $usulan->kode_ayo }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    {{ $usulan->created_at->translatedFormat('d M Y, H:i') }} ·
                    {{ $usulan->wilayah?->nama }} ·
                    oleh {{ $usulan->warga?->name ?? 'Anonim' }}
                </p>
            </div>
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold bg-blue-100 text-blue-800 dark:bg-blue-500/10 dark:text-blue-400 whitespace-nowrap">
                {{ $usulan->status->label() }}
            </span>
        </div>

        <div class="grid lg:grid-cols-3 gap-4">

            {{-- ============ KOLOM KIRI: KONTEN USULAN ============ --}}
            <div class="lg:col-span-2 space-y-4">

                {{-- Permasalahan --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Permasalahan</h2>
                    <p class="text-sm text-slate-900 dark:text-slate-100 leading-relaxed">"{{ $usulan->permasalahan }}"</p>

                    @if ($usulan->manfaat)
                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Manfaat</h2>
                            <p class="text-sm text-slate-900 dark:text-slate-100 leading-relaxed">{{ $usulan->manfaat }}</p>
                        </div>
                    @endif

                    @if ($usulan->uraian_kelompok_sasaran)
                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Kelompok Sasaran</h2>
                            <p class="text-sm text-slate-900 dark:text-slate-100 leading-relaxed">{{ $usulan->uraian_kelompok_sasaran }}</p>
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach (['miskin' => 'Miskin', 'difabel' => 'Difabel', 'anak' => 'Anak', 'perempuan' => 'Perempuan', 'lansia' => 'Lansia'] as $key => $label)
                            @if ($usulan->{'sasaran_' . $key})
                                <span class="inline-flex items-center rounded-full bg-primary-100 dark:bg-primary-500/10 text-primary-700 dark:text-primary-400 text-xs font-medium px-2.5 py-1">
                                    {{ $label }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Lokasi & Kontak --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Lokasi Pekerjaan</h2>
                    
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="map-pin" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm text-slate-900 dark:text-slate-100">{{ $usulan->lokasi_pekerjaan_teks ?? '—' }}</p>
                            @if ($usulan->contact_person || $usulan->contact_hp)
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                    Kontak: {{ $usulan->contact_person ?? '—' }} · {{ $usulan->contact_hp ?? '—' }}
                                </p>
                            @endif

                            @php
                                $sumberUsulan = $usulan->sumber_usulan instanceof \App\Enums\SumberUsulan
                                    ? $usulan->sumber_usulan->value
                                    : $usulan->sumber_usulan;

                                $estimasiTampilan = null;

                                if ($sumberUsulan === 'WARGA') {
                                    $estimasiTampilan = $usulan->estimasi_harga_warga;
                                } elseif (in_array($sumberUsulan, ['KELURAHAN', 'KECAMATAN'])) {
                                    $estimasiTampilan = $usulan->estimasi_harga_operator;
                                }

                                if (($estimasiTampilan ?? 0) <= 0) {
                                    $estimasiTampilan =
                                        ($usulan->volume_nilai ?? 0) *
                                        (
                                            (($usulan->harga_satuan_min_snapshot ?? 0) +
                                            ($usulan->harga_satuan_max_snapshot ?? 0)) / 2
                                        );
                                }

                                // Jumlah seluruh pembiayaan yang dialokasikan/tercatat.
                                $totalPembiayaanDialokasikan =
                                    ($usulan->pembiayaan_kelurahan ?? 0) +
                                    ($usulan->pembiayaan_pd ?? 0) +
                                    ($usulan->pembiayaan_lain ?? 0);
                            @endphp

                            @if(($estimasiTampilan ?? 0) > 0 || $totalPembiayaanDialokasikan > 0)
                                <div class="mt-3 mb-3 pt-3 border-t border-slate-100 dark:border-white/5 space-y-2 text-sm text-slate-700 dark:text-slate-300">

                                    {{-- Estimasi kebutuhan anggaran --}}
                                    @if(($estimasiTampilan ?? 0) > 0)
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="wallet" class="w-4 h-4 text-slate-500"></i>
                                            <span>
                                                Estimasi Kebutuhan Anggaran:
                                                <strong>Rp {{ number_format($estimasiTampilan, 0, ',', '.') }}</strong>
                                            </span>
                                        </div>
                                    @endif

                                    {{-- Total pembiayaan yang dialokasikan --}}
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="briefcase" class="w-4 h-4 text-slate-600"></i>
                                        <span>
                                            Total Pembiayaan yang Dialokasikan:
                                            <strong>Rp {{ number_format($totalPembiayaanDialokasikan, 0, ',', '.') }}</strong>
                                        </span>
                                    </div>

                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- ✅ PETA LOKASI (IFRAME) --}}
                    @php
                        $hasMap = \Illuminate\Support\Facades\DB::table('usulan')->where('id', $usulan->id)
                            ->where(function($q) {
                                $q->whereNotNull('lokasi_pekerjaan')->orWhereNotNull('lokasi_pelapor');
                            })->exists();
                    @endphp

                    @if($hasMap)
                        <div class="mt-5 pt-4 border-t border-slate-200 dark:border-white/10">
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-500 mb-2">Titik Lokasi Peta:</div>
                            <iframe 
                                src="{{ route('operator.kelurahan.usulan.map', $usulan->id) }}?t={{ time() }}" 
                                width="100%" 
                                height="200" 
                                style="border:0; border-radius: 0.5rem;" 
                                allowfullscreen="" 
                                loading="lazy">
                            </iframe>
                        </div>
                    @endif
                </div>

                {{-- Rekomendasi AI --}}
                @if ($usulan->rekomendasiAi->isNotEmpty())
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                            Rekomendasi AI (Top {{ $usulan->rekomendasiAi->count() }})
                        </h2>
                        <div class="space-y-2">
                            @foreach ($usulan->rekomendasiAi as $rek)
                                <div class="flex items-center justify-between gap-3 p-3 rounded-lg border {{ $rek->dipilih ? 'border-emerald-300 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/5' : 'border-slate-200 dark:border-white/5' }}">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs text-slate-500 dark:text-slate-500">{{ $rek->itemKamus?->kategori?->nama_kategori }}</p>
                                        <p class="text-sm font-medium text-slate-900 dark:text-slate-100 truncate">{{ $rek->itemKamus?->nama_item }}</p>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">{{ round($rek->skor_kecocokan * 100) }}%</span>
                                        @if ($rek->dipilih)
                                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($usulan->riwayatStatus->isNotEmpty())
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Riwayat Status</h2>
                        <div class="space-y-3">
                            @foreach ($usulan->riwayatStatus()->orderByDesc('waktu')->get() as $r)
                                <div class="flex gap-3 text-sm">
                                    <div class="w-2 h-2 rounded-full bg-primary-500 mt-1.5 flex-shrink-0"></div>
                                    <div class="flex-1">
                                        <p class="text-slate-900 dark:text-slate-100">{{ \App\Enums\StatusUsulan::from($r->status_baru)->label() }}</p>
                                        
                                        @if ($r->status_baru === \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value)
                                            @php
                                                $penerusan = $usulan->penerusanSkpd
                                                    ->where('tanggal_terus', '>=', $r->waktu->copy()->subMinutes(1))
                                                    ->where('tanggal_terus', '<=', $r->waktu->copy()->addMinutes(1))
                                                    ->first();
                                            @endphp
                                            @if ($penerusan && $penerusan->skpd)
                                                <p class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 mt-1">
                                                    Tujuan: {{ $penerusan->skpd->nama }}
                                                </p>
                                            @endif
                                        @endif

                                        @if ($r->catatan)
                                            <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">{{ $r->catatan }}</p>
                                            @if ($r->status_baru === \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value)
                                                @php
                                                    $penerusanKembali = $usulan->penerusanSkpd
                                                        ->whereNotNull('catatan_pengembalian')
                                                        ->where('dikembalikan_pada', '>=', $r->waktu->copy()->subMinutes(1))
                                                        ->where('dikembalikan_pada', '<=', $r->waktu->copy()->addMinutes(1))
                                                        ->first();
                                                @endphp
                                                @if ($penerusanKembali && $penerusanKembali->catatan_pengembalian)
                                                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">
                                                        "Catatan SKPD: {{ $penerusanKembali->catatan_pengembalian }}"
                                                    </p>
                                                @endif
                                            @endif
                                        @endif
                                        <p class="text-xs text-slate-400 dark:text-slate-600 mt-0.5">{{ $r->waktu->translatedFormat('d M Y, H:i') }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Card Konsultasi Warga --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 mt-6">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                        <i data-lucide="message-circle" class="w-4 h-4 text-primary-500"></i>
                        Konsultasi Warga
                    </h3>

                    @if($pertanyaanProgres->isEmpty())
                        <p class="text-xs text-slate-500 italic">Belum ada pertanyaan dari warga.</p>
                    @else
                        <div class="space-y-4">
                            @foreach($pertanyaanProgres as $p)
                                <div class="bg-slate-50 dark:bg-white/5 rounded-xl p-4 border border-slate-100 dark:border-white/5">
                                    <div class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center flex-shrink-0">
                                            <i data-lucide="user" class="w-4 h-4 text-slate-500"></i>
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex items-center justify-between mb-1">
                                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                                    {{ $p->id_user ? 'Warga' : ($p->nama_penanya ?? 'Anonim') }}
                                                </span>
                                                <span class="text-[10px] text-slate-400">{{ $p->diajukan_pada->format('d M Y, H:i') }}</span>
                                            </div>
                                            @php
                                                $pRaw = $p->pertanyaan ?? '';
                                                $pIsHtml = $pRaw !== strip_tags($pRaw);
                                            @endphp
                                            <div class="wysiwyg-content text-sm text-slate-700 dark:text-slate-300">
                                                {!! $pIsHtml ? $pRaw : nl2br(e($pRaw)) !!}
                                            </div>
                                        </div>
                                    </div>

                                    @if($p->jawaban)
                                        <div class="mt-3 pl-11">
                                            <div class="bg-primary-50 dark:bg-primary-500/10 rounded-lg p-3 border border-primary-100 dark:border-primary-500/20">
                                                <div class="flex items-center gap-1.5 mb-1">
                                                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-primary-600 dark:text-primary-400"></i>
                                                    <span class="text-[10px] font-bold text-primary-700 dark:text-primary-300">Balasan Petugas</span>
                                                </div>
                                                @php
                                                    $jRaw = $p->jawaban ?? '';
                                                    $jIsHtml = $jRaw !== strip_tags($jRaw);
                                                @endphp
                                                <div class="wysiwyg-content text-sm text-slate-800 dark:text-slate-200">
                                                    {!! $jIsHtml ? $jRaw : nl2br(e($jRaw)) !!}
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="mt-3 pl-11">
                                            <form id="form-jawaban-{{ $p->id }}" method="POST" action="{{ route('operator.kelurahan.jawab-pertanyaan', ['id' => $usulan->id, 'pertanyaan_id' => $p->id]) }}">
                                                @csrf
                                                <label class="block text-[10px] font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Balasan Anda</label>
                                                <div class="quill-editor-wrapper mb-2">
                                                    <div id="editor-jawaban-{{ $p->id }}" data-quill-jawaban="{{ $p->id }}"></div>
                                                </div>
                                                <input type="hidden" name="jawaban" id="input-jawaban-{{ $p->id }}">
                                                @error('jawaban')
                                                    <p class="text-xs text-red-600 dark:text-red-400 mb-2">{{ $message }}</p>
                                                @enderror
                                                <div class="flex justify-end mt-2">
                                                    <button type="submit" class="text-[11px] font-bold bg-primary-600 hover:bg-primary-700 text-white px-4 py-1.5 rounded-lg transition">
                                                        Kirim Jawaban
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- ============ KOLOM KANAN: AKSI ============ --}}
            <div class="lg:col-span-1 space-y-4">

                {{-- Info Singkat --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Info</h2>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-slate-500">Tahun Siklus</dt>
                            <dd class="text-slate-900 dark:text-slate-100 font-medium">{{ $usulan->tahun_siklus }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-slate-500">Kategori</dt>
                            <dd class="text-slate-900 dark:text-slate-100 text-right">{{ $usulan->itemKamus?->kategori?->nama_kategori ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-slate-500">SLA</dt>
                            <dd class="text-slate-900 dark:text-slate-100">{{ $usulan->sla_deadline?->translatedFormat('d M Y') ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>

                @if ($usulan->status->value === 'DITOLAK_KELURAHAN')
                    <div class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 rounded-xl p-4">
                        <h3 class="text-sm font-bold text-red-800 dark:text-red-300 mb-2 flex items-center gap-2">
                            <i data-lucide="x-circle" class="w-4 h-4"></i> Usulan Telah Ditolak
                        </h3>
                        <p class="text-xs text-red-700 dark:text-red-400 mb-3">
                            Jika Anda salah menekan tombol tolak, Anda dapat mengembalikannya ke antrean verifikasi.
                        </p>
                        <form method="POST" action="{{ route('operator.kelurahan.batal-tolak', $usulan->id) }}">
                            @csrf
                            <button type="submit" onclick="return confirm('Batalkan penolakan dan kembalikan usulan ke antrean?')"
                                    class="w-full rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold py-2 transition">
                                Batalkan Penolakan
                            </button>
                        </form>
                    </div>
                @endif

                {{-- ✅ TOMBOL EDIT VIA WIZARD (Memicu Modal) --}}
                @if (!in_array($usulan->status->value, ['SELESAI', 'MASUK_REKAP_KOTA', 'DIARSIPKAN', 'DITOLAK_KELURAHAN']))
                    <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
                        <h3 class="text-sm font-bold text-amber-800 dark:text-amber-300 mb-2 flex items-center gap-2">
                            <i data-lucide="pencil-line" class="w-4 h-4"></i> Edit Usulan
                        </h3>
                        <p class="text-xs text-amber-700 dark:text-amber-400 mb-3">
                            Perbaiki data permasalahan, item kamus, atau titik lokasi peta jika ada kesalahan input.
                        </p>
                        <button type="button" @click='openEditModal({!! json_encode($editUsulanData) !!})' 
                           class="w-full flex items-center justify-center rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2 transition">
                            Edit via Wizard
                        </button>
                    </div>
                @endif

                {{-- ✅ TOMBOL HAPUS (Khusus Usulan Operator) --}}
                @if (
                        is_null($usulan->id_warga) &&
                        ($usulan->sumber_usulan?->value ?? $usulan->sumber_usulan) === 'KECAMATAN' &&
                        !in_array($usulan->status->value, ['SELESAI', 'MASUK_REKAP_KOTA'])
                    )
                    <div class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 rounded-xl p-4 mt-4">
                        <h3 class="text-sm font-bold text-red-800 dark:text-red-300 mb-2 flex items-center gap-2">
                            <i data-lucide="trash-2" class="w-4 h-4"></i> Hapus Usulan
                        </h3>
                        <p class="text-xs text-red-700 dark:text-red-400 mb-3">
                            Usulan ini dibuat oleh Operator. Anda dapat menghapusnya secara permanen jika terjadi kesalahan input.
                        </p>
                        <form method="POST" action="{{ route('operator.kelurahan.usulan.hapus', $usulan->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus usulan ini secara permanen? Tindakan ini tidak dapat dibatalkan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full flex items-center justify-center rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold py-2 transition">
                                Hapus Permanen
                            </button>
                        </form>
                    </div>
                @endif

                @if ($canProcess)
                    {{-- Form: Putuskan Kewenangan --}}
                    <form method="POST" action="{{ route('operator.kelurahan.putuskan', $usulan->id) }}"
                        id="formPutuskanKelurahan"
                        onsubmit="return cekSasaranKelurahan()"
                        x-data="keputusanForm({{ json_encode($kriteriaByItem) }}, '{{ old('id_item_kamus', $usulan->id_item_kamus) }}')"
                        class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                        @csrf

                        <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                            Putuskan Kewenangan
                        </h2>

                        <input type="hidden" name="mode" x-model="mode">
                        <input type="hidden" name="id_kriteria" x-model="selectedKriteria">

                        <div class="mb-4">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                Kategori & Item Kamus <span class="text-red-500">*</span>
                            </label>
                            <select name="id_item_kamus" id="selectItem" required
                                    x-model="selectedItem" x-on:change="handleItemChange()"
                                    data-searchable-select
                                    data-allow-empty="false"
                                    data-placeholder="Cari kategori atau item..."
                                    class="w-full">
                                <option value=""></option>
                                @foreach ($allItems->groupBy(fn ($i) => $i->kategori?->nama_kategori ?? 'Lainnya') as $kategori => $items)
                                    <optgroup label="{{ $kategori }}">
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}">
                                                {{ $item->kode ?? '-' }} - {{ $item->nama_item }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="mode === 'kriteria'" x-transition class="mb-4">
                            <template x-if="recommendation">
                                <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4">
                                    <div class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center flex-shrink-0 mt-0.5">
                                            <i data-lucide="sparkles" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-emerald-700 dark:text-emerald-400 font-medium mb-1">Sistem merekomendasikan usulan ini merupakan:</p>
                                            <h4 class="text-base font-bold text-emerald-900 dark:text-white" x-text="recommendation.text"></h4>
                                            <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-1" x-text="recommendation.subtext"></p>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!recommendation">
                                <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-3 text-xs text-amber-700 dark:text-amber-400 flex items-center gap-2">
                                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                                    Kriteria belum diatur untuk item ini. Silakan gunakan Override Manual.
                                </div>
                            </template>
                        </div>

                        <div class="mb-4 text-center">
                            <button type="button" x-on:click="toggleMode()" 
                                    class="text-xs font-semibold text-primary-600 hover:text-primary-800 dark:text-primary-400 dark:hover:text-primary-300 underline underline-offset-2 transition">
                                <span x-text="mode === 'kriteria' ? 'Rekomendasi kurang tepat? Ubah Keputusan Manual' : 'Kembali gunakan Rekomendasi Sistem'"></span>
                            </button>
                        </div>

                        <div x-show="mode === 'manual'" x-transition class="mb-4 space-y-3 bg-slate-50 dark:bg-white/5 p-3 rounded-lg border border-slate-200 dark:border-white/10">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Kewenangan <span class="text-red-500">*</span>
                                </label>
                                <select name="kewenangan_manual" id="selectKewenangan" onchange="toggleSkpd()"
                                    class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-[#16171C] text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20">
                                    <option value="">— Pilih —</option>
                                    <option value="KELURAHAN" {{ old('kewenangan_manual') === 'KELURAHAN' ? 'selected' : '' }}>{{ label_kelurahan() }}</option>
                                    <option value="KECAMATAN" {{ old('kewenangan_manual') === 'KECAMATAN' ? 'selected' : '' }}>{{ label_wilayah() }}</option>
                                    <option value="SKPD" {{ old('kewenangan_manual') === 'SKPD' ? 'selected' : '' }}>SKPD</option>
                                    <option value="KOTA" {{ old('kewenangan_manual') === 'KOTA' ? 'selected' : '' }}>{{ label_wilayah_induk() }}</option>
                                </select>
                            </div>
                            <div id="wrapSkpd" style="display:none;">
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    SKPD Tujuan <span class="text-red-500">*</span>
                                </label>
                                <select name="id_skpd_manual"
                                    data-searchable-select
                                    data-allow-empty="true"
                                    data-placeholder="Cari nama SKPD..."
                                    class="w-full">
                                    <option value="">— Pilih SKPD —</option>
                                    @foreach ($allSkpd as $s)
                                        <option value="{{ $s->id }}" {{ old('id_skpd_manual') == $s->id ? 'selected' : '' }}>{{ $s->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Alasan Override <span class="text-red-500">*</span>
                                </label>
                                <textarea name="alasan_override" rows="2" maxlength="500"
                                            class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-[#16171C] text-sm px-3 py-2 text-slate-900 dark:text-white"
                                            placeholder="Jelaskan alasan override...">{{ old('alasan_override') }}</textarea>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Catatan (opsional)</label>
                            <textarea name="catatan" rows="2" maxlength="500"
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white"
                                        placeholder="Catatan verifikasi...">{{ old('catatan') }}</textarea>
                        </div>

                        <div class="mt-4 pt-4 border-t border-slate-200 dark:border-white/10">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Kelompok Sasaran (Form 2)</h4>

                            <div class="mb-3">
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Manfaat yang Diharapkan <span class="text-red-500">*</span></label>
                                <textarea name="manfaat" rows="2" required minlength="5" placeholder="Jelaskan manfaat dari usulan ini..."
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">{{ old('manfaat', $usulan->manfaat) }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Uraian Kelompok Penerima Manfaat</label>
                                <textarea name="uraian_kelompok_sasaran" rows="2" required minlength="5" placeholder="Contoh: Masyarakat sekitar bantaran sungai, kelompok pelajar SMP"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">{{ old('uraian_kelompok_sasaran', $usulan->uraian_kelompok_sasaran) }}</textarea>
                            </div>

                            <div class="flex flex-wrap gap-4">
                                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="sasaran_miskin" value="1" {{ old('sasaran_miskin', $usulan->sasaran_miskin) ? 'checked' : '' }} class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    M (Miskin)
                                </label>
                                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="sasaran_difabel" value="1" {{ old('sasaran_difabel', $usulan->sasaran_difabel) ? 'checked' : '' }} class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    D (Difabel)
                                </label>
                                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="sasaran_anak" value="1" {{ old('sasaran_anak', $usulan->sasaran_anak) ? 'checked' : '' }} class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    A (Anak)
                                </label>
                                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="sasaran_perempuan" value="1" {{ old('sasaran_perempuan', $usulan->sasaran_perempuan) ? 'checked' : '' }} class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    P (Perempuan)
                                </label>
                                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="sasaran_lansia" value="1" {{ old('sasaran_lansia', $usulan->sasaran_lansia) ? 'checked' : '' }} class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    L (Lansia)
                                </label>
                            </div>
                        </div>

                        <div class="mt-4 mb-4 pt-4 border-t border-slate-200 dark:border-white/10">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Rekapitulasi Pembiayaan (Form 2)</h4>
                            
                            @if($estimasiTampilan > 0)
                                <div class="mb-4 flex items-center gap-2 text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 p-2.5 rounded-lg border border-amber-200 dark:border-amber-500/20">
                                    <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>

                                    <span>
                                        @if($sumberUsulan === 'WARGA')
                                            Warga mengusulkan estimasi kebutuhan sebesar
                                        @elseif($sumberUsulan === 'KELURAHAN')
                                            Operator kelurahan menetapkan estimasi kebutuhan sebesar
                                        @elseif($sumberUsulan === 'KECAMATAN')
                                            Operator kecamatan menetapkan estimasi kebutuhan sebesar
                                        @endif

                                        <strong>Rp {{ number_format($estimasiTampilan, 0, ',', '.') }}</strong>.
                                    </span>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Pembiayaan {{ label_kelurahan() }} (Rp)</label>
                                    <input type="text" inputmode="numeric" data-rupiah="hidden-pembiayaan-kelurahan" placeholder="0"
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                                    <input type="hidden" name="pembiayaan_kelurahan" id="hidden-pembiayaan-kelurahan"
                                        value="{{ old('pembiayaan_kelurahan', $usulan->pembiayaan_kelurahan ?? 0) }}">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Pembiayaan PD / {{ label_wilayah() }} (Rp)</label>
                                    <input type="text" inputmode="numeric" data-rupiah="hidden-pembiayaan-pd" placeholder="0"
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                                    <input type="hidden" name="pembiayaan_pd" id="hidden-pembiayaan-pd"
                                        value="{{ old('pembiayaan_pd', $usulan->pembiayaan_pd ?? 0) }}">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Pembiayaan Lain-lain (Rp)</label>
                                    <input type="text" inputmode="numeric" data-rupiah="hidden-pembiayaan-lain" placeholder="0"
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                                    <input type="hidden" name="pembiayaan_lain" id="hidden-pembiayaan-lain"
                                        value="{{ old('pembiayaan_lain', $usulan->pembiayaan_lain ?? 0) }}">
                                </div>
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition mt-2">
                            Putuskan & Proses
                        </button>
                    </form>

                    {{-- Form: Tolak --}}
                    @if($usulan->id_warga)
                        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                            <details>
                                <summary class="cursor-pointer text-sm font-semibold text-red-600 dark:text-red-400 hover:text-red-700 flex items-center gap-2">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                    Tolak Usulan
                                </summary>
                                <form method="POST" action="{{ route('operator.kelurahan.tolak', $usulan->id) }}" class="mt-3 space-y-2">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                            Alasan <span class="text-red-500">*</span>
                                        </label>
                                        <select name="alasan" required
                                                class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20">
                                            <option value="">— Pilih —</option>
                                            <option value="BUKAN_KEWENANGAN">Bukan kewenangan {{ label_kelurahan_lower() }}</option>
                                            <option value="DI_LUAR_WILAYAH">Di luar wilayah</option>
                                            <option value="SUDAH_ADA_PROGRAM">Sudah ada program</option>
                                            <option value="DATA_TIDAK_LENGKAP">Data tidak lengkap</option>
                                            <option value="DUPLIKAT">Duplikat usulan lain</option>
                                            <option value="LAINNYA">Lainnya</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                            Catatan <span class="text-red-500">*</span>
                                        </label>
                                        <textarea name="catatan" rows="2" required maxlength="500"
                                                class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white"
                                                placeholder="Jelaskan alasan penolakan..."></textarea>
                                    </div>
                                    <button type="submit"
                                            class="w-full rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold py-2.5 transition">
                                        Tolak Usulan
                                    </button>
                                </form>
                            </details>
                        </div>
                    @endif

                    {{-- KEMBALIKAN KE WARGA --}}
                    @if($usulan->id_warga)
                        @if(in_array($usulan->status->value, ['USULAN_BARU', 'DIVERIFIKASI']))
                        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4 mb-4">
                            <details>
                                <summary class="cursor-pointer text-sm font-semibold text-amber-600 dark:text-amber-400 hover:text-amber-700 flex items-center gap-2">
                                    <i data-lucide="corner-up-left" class="w-4 h-4"></i>
                                    Kembalikan ke Warga (Perlu Perbaikan)
                                </summary>

                                <form method="POST" action="{{ route('operator.kelurahan.kembalikan-warga', $usulan->id) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                            Alasan / Catatan Perbaikan <span class="text-red-500">*</span>
                                        </label>
                                        <textarea name="catatan" rows="3" required minlength="10" maxlength="500"
                                                class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100 dark:focus:ring-amber-500/20"
                                                placeholder="Contoh: Mohon lengkapi foto lokasi dan perbaiki deskripsi volume pekerjaan."></textarea>
                                    </div>
                                    <button type="submit"
                                            onclick="return confirm('Kembalikan usulan ini ke warga?')"
                                            class="w-full text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-white px-3 py-2 rounded-lg transition">
                                        Kirim & Kembalikan ke Warga
                                    </button>
                                </form>
                            </details>
                        </div>
                        @endif
                    @endif
                @else
                    <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/5 rounded-xl p-4 text-center">
                        <p class="text-sm text-slate-600 dark:text-slate-400">Usulan sudah diproses. Tidak ada aksi tersedia.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- ============ MODAL WIZARD EDIT ============ --}}
        <div x-show="isOpen" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/80 backdrop-blur-sm" style="display: none;">
            <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden border border-slate-200 dark:border-white/10" @click.outside="isOpen = false">
                
                <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex justify-between items-center shrink-0">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="form.usulan_id ? 'Edit Usulan' : 'Tambah Usulan'"></h3>
                        <p class="text-xs text-slate-500">Langkah <span x-text="step"></span> dari 4</p>
                    </div>
                    <button type="button" @click="isOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                </div>

                <div class="p-6 overflow-y-auto custom-scrollbar flex-1 relative">
                    {{-- SLIDE 1: DASAR --}}
                    <div x-show="step === 1" x-transition>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium mb-1">Sumber Usulan <span class="text-red-500">*</span></label>
                                <select id="selectSumberInisiatif" class="w-full">
                                    <option value=""></option>
                                    <option value="WARGA">Usulan Warga</option>
                                    <option value="KELURAHAN">Inisiatif {{ label_kelurahan() }}</option>
                                    <option value="KECAMATAN">Inisiatif {{ label_wilayah() }}</option>
                                </select>
                            </div>

                            {{-- Tagging Pokir --}}
                            <div class="flex items-center gap-2 mb-3 p-3 bg-purple-50 dark:bg-purple-500/10 border border-purple-200 dark:border-purple-500/30 rounded-lg">
                                <input type="checkbox" id="checkPokir" x-model="form.is_pokir" class="rounded border-purple-300 text-purple-600 focus:ring-purple-500">
                                <label for="checkPokir" class="text-sm font-medium text-purple-800 dark:text-purple-300 cursor-pointer">
                                    Tandai sebagai Usulan Pokir DPRD
                                </label>
                            </div>

                            <div x-show="form.is_pokir" x-transition style="display: none;">
                                <label class="block text-sm font-medium mb-1">Pilih Anggota DPRD <span class="text-red-500">*</span></label>
                                <select id="selectDpr" class="w-full">
                                    <option value=""></option>
                                    @foreach($dprList ?? [] as $dpr)
                                        <option value="{{ $dpr->id }}">{{ $dpr->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="flex items-center gap-2 mb-3 p-3 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-lg">
                                <input type="checkbox" id="checkLuarKamus" x-model="form.is_luar_kamus" class="rounded border-amber-300 text-amber-600 focus:ring-amber-500">
                                <label for="checkLuarKamus" class="text-sm font-medium text-amber-800 dark:text-amber-300 cursor-pointer">
                                    Usulan ini di Luar Kamus (Tidak ada di daftar Kamus)
                                </label>
                            </div>
                            
                            <div x-show="!form.is_luar_kamus">
                                <label class="block text-sm font-medium mb-1">Item Kamus <span class="text-red-500">*</span></label>
                                <select id="selectKamusInisiatif" class="w-full">
                                    <option value=""></option>
                                    @foreach($allItems ?? [] as $item)
                                        <option value="{{ $item->id }}">{{ $item->kode }} - {{ $item->nama_item }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="form.is_luar_kamus" style="display: none;">
                                <label class="block text-sm font-medium mb-1">Nama Usulan / Kegiatan <span class="text-red-500">*</span></label>
                                <input type="text" x-model="form.nama_item_manual" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500" placeholder="Ketik nama usulan manual...">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-1">Uraian / Permasalahan <span class="text-red-500">*</span></label>
                                <textarea x-model="form.permasalahan" rows="3" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Jelaskan kegiatan..."></textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">Manfaat yang Diharapkan <span class="text-red-500">*</span></label>
                                <textarea x-model="form.manfaat" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Jelaskan manfaat dari usulan ini..."></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- SLIDE 2: PETA --}}
                    <div x-show="step === 2" x-transition style="display: none;">
                        <div class="space-y-4">
                            
                            {{-- 1. PETA DIPINDAH KE ATAS --}}
                            <div>
                                {{-- ✅ DROPDOWN KAMPUNG DI SLIDE 2 --}}
                                <div class="mb-6">
                                    <label class="block text-sm font-medium mb-1">Asal Kampung <span class="text-red-500">*</span></label>
                                    <select id="selectKampung" class="w-full">
                                        <option value="">— Pilih Kampung —</option>
                                        @foreach($kampungList ?? [] as $kam)
                                            <option value="{{ $kam->id }}">{{ $kam->nama }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-[10px] text-slate-500 mt-1">Pilih kampung agar batas wilayah (garis hijau) pada peta muncul dengan benar.</p>
                                </div>
                                
                                <div class="flex items-center justify-between mb-2">
                                    <label class="block text-sm font-medium">Klik pada Peta <span class="text-red-500">*</span></label>
                                    <span id="coord-status" class="text-xs font-mono font-semibold px-2.5 py-1 rounded-md bg-slate-100 text-slate-500 border border-slate-200 dark:bg-white/5 dark:text-slate-400 dark:border-white/10">
                                        Koordinat: Belum dipilih
                                    </span>
                                </div>
                                <div class="border border-slate-300 dark:border-white/10 rounded-lg overflow-hidden h-[300px]">
                                    <iframe src="{{ route('operator.kelurahan.usulan.map-form', [
                                        'geo_kel' => $urlGeoKelurahan ?? '',
                                        'geo_kec' => $urlGeoKecamatan ?? '',
                                        'geo_kam' => $urlGeoKampung ?? '',  // <-- Tambah ini
                                        'f_kel'   => $usulan->wilayah?->nama ?? '',
                                        'f_kec'   => $usulan->wilayah?->induk?->nama ?? '',
                                        'f_kam'   => $namaKampung ?? ''     // <-- Tambah ini
                                    ]) }}" width="100%" height="100%" style="border:0;"></iframe>
                                </div>
                            </div>

                            {{-- 2. INPUT TEKS DIPINDAH KE BAWAH --}}
                            <div>
                                <label class="block text-sm font-medium mb-1">Lokasi Detail / Patokan <span class="text-red-500">*</span></label>
                                <input type="text" x-model="form.lokasi_teks" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500" placeholder="Contoh: Depan Balai RW 05">
                            </div>

                        </div>
                    </div>

                    {{-- SLIDE 3: VOLUME & SASARAN --}}
                    <div x-show="step === 3" x-transition style="display: none;">
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1">Volume <span class="text-red-500">*</span></label>
                                    <input type="number" x-model="form.volume_nilai" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Satuan <span class="text-red-500">*</span></label>
                                    <input type="text" x-model="form.volume_satuan" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500" placeholder="m2, unit, orang">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1">Uraian Penerima Manfaat <span class="text-red-500">*</span></label>
                                <textarea x-model="form.uraian_sasaran" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-2">Sasaran Khusus (Opsional)</label>
                                <div class="flex gap-4">
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_m" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Miskin</label>
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_d" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Difabel</label>
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_a" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Anak</label>
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_p" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Perempuan</label>
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_l" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Lansia</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- SLIDE 4: PEMBIAYAAN & OVERRIDE --}}
                    <div x-show="step === 4" x-transition style="display: none;">
                        <div class="space-y-4">
                            
                            <div x-show="form.is_luar_kamus" class="p-3 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-lg flex items-start gap-2">
                                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="text-xs text-amber-800 dark:text-amber-300"><strong>Mode Luar Kamus:</strong> Pembiayaan otomatis dialihkan ke kolom <strong>Lain-lain</strong>.</p>
                                </div>
                            </div>

                            <div
                                x-show="form.sumber === 'WARGA' && form.kewenangan_terkini"
                                class="p-3 mb-3 bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 rounded-lg"
                                style="display: none;">
                                <p class="text-sm font-semibold text-indigo-800 dark:text-indigo-300">
                                    Anggaran Berdasarkan Keputusan Kewenangan:
                                    <span x-text="form.kewenangan_terkini"></span>
                                </p>
                                <p class="text-xs text-indigo-700 dark:text-indigo-300 mt-1">
                                    Isi rincian pembiayaan sesuai kewenangan yang telah diputuskan.
                                    Estimasi awal warga tetap dipertahankan secara terpisah.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 gap-4">
                                <div class="grid grid-cols-1 gap-4" x-show="form.sumber !== 'WARGA' || form.kewenangan_terkini">
                                    <div>
                                        <label class="block text-sm font-medium mb-1" :class="form.is_luar_kamus ? 'text-slate-400' : ''">Pembiayaan {{ label_kelurahan() }} (Rp)</label>
                                        <input type="text" inputmode="numeric"
                                               :value="formatRupiah(form.pembiayaan_kelurahan)"
                                               @input="form.pembiayaan_kelurahan = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                               :disabled="form.is_luar_kamus"
                                               :class="form.is_luar_kamus ? 'bg-slate-100 dark:bg-white/5 cursor-not-allowed opacity-60' : ''"
                                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium mb-1" :class="form.is_luar_kamus ? 'text-slate-400' : ''">Pembiayaan PD (Rp)</label>
                                        <input type="text" inputmode="numeric"
                                               :value="formatRupiah(form.pembiayaan_pd)"
                                               @input="form.pembiayaan_pd = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                               :disabled="form.is_luar_kamus"
                                               :class="form.is_luar_kamus ? 'bg-slate-100 dark:bg-white/5 cursor-not-allowed opacity-60' : ''"
                                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium mb-1">Pembiayaan Lain-lain (Rp)</label>
                                        <input type="text" inputmode="numeric"
                                               :value="formatRupiah(form.pembiayaan_lain)"
                                               @input="form.pembiayaan_lain = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                    </div>
                                </div>
                            </div>

                            {{-- Estimasi Awal Warga: hanya ditampilkan, tidak diedit operator --}}
                            <div x-show="form.sumber === 'WARGA'"
                            style="display: none;"
                            class="p-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-lg mt-3">
                                <label class="block text-sm font-medium mb-1 text-blue-800 dark:text-blue-300">
                                Estimasi Awal dari Warga
                                </label>
                                <p class="text-lg font-bold text-blue-900 dark:text-white"
                                x-text="Number(form.estimasi_harga_warga) > 0
                                    ? 'Rp ' + formatRupiah(form.estimasi_harga_warga)
                                    : 'Belum diisi oleh warga'">
                                </p>
                                <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">
                                Nilai ini merupakan estimasi awal yang disampaikan warga dan dipertahankan sebagai data historis.
                                Perubahan anggaran dilakukan pada bagian pembiayaan sesuai keputusan kewenangan.
                                </p>
                            </div>

                            {{-- Estimasi Awal Operator Kelurahan --}}
                            <div x-show="form.sumber === 'KELURAHAN'"
                            style="display: none;"
                            class="p-4 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-lg mt-3">

                                <label class="block text-sm font-medium mb-1 text-emerald-800 dark:text-emerald-300">
                                Estimasi Kebutuhan Anggaran dari Operator Kelurahan (Rp)
                                </label>

                                <input type="text"
                                    inputmode="numeric"
                                    :value="formatRupiah(form.estimasi_harga_operator)"
                                    @input="form.estimasi_harga_operator = parseInt($event.target.value.replace(/\D/g, '')) || null"
                                    placeholder="Masukkan estimasi kebutuhan anggaran"
                                    class="w-full rounded-lg border border-emerald-300 dark:border-emerald-500/30 bg-white dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-emerald-500">

                                <p class="text-xs text-emerald-700 dark:text-emerald-400 mt-2">
                                Estimasi ini merupakan perkiraan kebutuhan anggaran dari operator.
                                Nilainya terpisah dari pembiayaan yang dialokasikan dan tidak berubah otomatis ketika pembiayaan diubah.
                                </p>
                            </div>

                            <div class="flex items-center gap-2 p-3 bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 rounded-lg mt-3">
                                <input type="checkbox" id="checkLuarPagu" x-model="form.is_luar_pagu" class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                                <label for="checkLuarPagu" class="text-sm font-medium text-indigo-800 dark:text-indigo-300 cursor-pointer">Masukkan ke Luar Pagu Musrenbang (Form 2.2)</label>
                            </div>

                            <div class="p-3 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 rounded-lg flex items-start gap-2">
                                <i data-lucide="info" class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="text-xs text-blue-800 dark:text-blue-300"><strong>Kewenangan Otomatis:</strong> Sistem akan merutekan usulan ini berdasarkan Kriteria Kamus atau Sumber Pembiayaan.</p>
                                    <button type="button" @click="form.showOverride = !form.showOverride" class="text-xs font-bold text-primary-600 hover:text-primary-800 underline mt-1">Ragu dengan rekomendasi sistem? Ubah Manual</button>
                                </div>
                            </div>

                            <div x-show="form.showOverride" x-transition class="p-4 bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-lg space-y-3 mt-3">
                                <h4 class="text-xs font-bold uppercase text-slate-500">Override Keputusan Manual</h4>
                                <div>
                                    <label class="block text-xs font-medium mb-1">Pilih Kewenangan</label>
                                    <select id="selectKewenanganOverride" class="w-full">
                                        <option value="">-- Gunakan Sistem Otomatis --</option>
                                        <option value="KELURAHAN">{{ label_kelurahan() }}</option>
                                        <option value="KECAMATAN">{{ label_wilayah() }}</option>
                                        <option value="SKPD">SKPD (Perangkat Daerah)</option>
                                        <option value="KOTA">{{ label_wilayah_induk() }} (Rekap Kota)</option>
                                    </select>
                                </div>
                                
                                <div x-show="form.kewenangan_override === 'SKPD'" x-transition>
                                    <label class="block text-xs font-medium mb-1">Pilih SKPD Tujuan <span class="text-red-500">*</span></label>
                                    <select id="selectSkpdOverride" class="w-full">
                                        <option value=""></option>
                                        @foreach($allSkpd ?? [] as $skpd)
                                            <option value="{{ $skpd->id }}">{{ $skpd->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex justify-between shrink-0 bg-slate-50 dark:bg-white/[0.02]">
                    <button type="button" @click="prevStep()" x-show="step > 1" class="px-4 py-2 text-sm font-medium border border-slate-300 dark:border-white/10 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5">Kembali</button>
                    <div x-show="step === 1"></div>
                    
                    <button type="button" @click="nextStep()" x-show="step < 4" class="px-6 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm font-semibold">Lanjut</button>
                    <button type="button" @click="submitForm()" x-show="step === 4" class="px-6 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">Simpan Usulan</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        // ==========================================
        // 1. INISIALISASI TOM SELECT (Dropdown Search)
        // ==========================================
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
                if (el.tomselect) return;

                new TomSelect(el, {
                    placeholder: el.dataset.placeholder || 'Cari...',
                    allowEmptyOption: el.dataset.allowEmpty === 'true',
                    maxOptions: null,
                    searchField: ['text', 'optgroup'],
                    sortField: [{ field: 'optgroup', direction: 'asc' }, { field: '$order' }],
                    onChange: function(value) {
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    },
                    render: {
                        option: function(data, escape) {
                            return '<div class="py-0.5">' + escape(data.text) + '</div>';
                        },
                        no_results: function(data, escape) {
                            return '<div class="no-results">Tidak ada hasil untuk "' + escape(data.input) + '"</div>';
                        },
                    },
                });
            });
        });

        // ==========================================
        // 2. LOGIKA ALPINE.JS (Progressive Disclosure)
        // ==========================================
        document.addEventListener('alpine:init', () => {
            Alpine.data('keputusanForm', (kriteriaByItem, initialItemId) => ({
                mode: 'kriteria',
                selectedItem: String(initialItemId || ''),
                selectedKriteria: '',
                recommendation: null,

                init() {
                    this.handleItemChange();
                },

                handleItemChange() {
                    this.recommendation = null;
                    this.selectedKriteria = '';
                    
                    const itemId = this.selectedItem;
                    if (!itemId || !kriteriaByItem[itemId] || kriteriaByItem[itemId].length === 0) {
                        this.mode = 'manual';
                        return;
                    }

                    const kriteriaList = kriteriaByItem[itemId];
                    const defaultKriteria = kriteriaList.find(k => k.is_default) || kriteriaList[0];

                    this.selectedKriteria = defaultKriteria.id;
                    this.mode = 'kriteria';

                    let kewenangan = defaultKriteria.kewenangan_hasil;
                    if (kewenangan === 'KELURAHAN') kewenangan = '{{ label_kelurahan() }}';
                    if (kewenangan === 'KECAMATAN') kewenangan = '{{ label_wilayah() }}';
                    if (kewenangan === 'KOTA') kewenangan = '{{ label_wilayah_induk() }}';
                    
                    let subtext = 'Berdasarkan aturan kamus yang berlaku.';
                    if (defaultKriteria.skpd_pelaksana) {
                        subtext = 'Pelaksana: ' + (defaultKriteria.skpd_pelaksana.singkatan || defaultKriteria.skpd_pelaksana.nama);
                    }

                    this.recommendation = {
                        text: 'Kewenangan ' + kewenangan,
                        subtext: subtext
                    };
                },

                toggleMode() {
                    if (this.mode === 'kriteria') {
                        this.mode = 'manual';
                    } else {
                        if (!this.selectedKriteria) {
                            alert('Tidak ada kriteria otomatis untuk item ini. Silakan tetap gunakan form manual.');
                            return;
                        }
                        this.mode = 'kriteria';
                    }
                }
            }));

            // ✅ WIZARD EDIT USULAN
            Alpine.data('inisiatifWizard', () => ({
                isOpen: false,
                step: 1,
                form: {},

                formatRupiah(val) {
                    if (!val || val === 0) return '';
                    return parseInt(val).toLocaleString('id-ID');
                },
                
                init() {
                    this.resetForm();

                    window.addEventListener('message', (event) => {
                        if (event.data.type === 'SET_COORDINATE') {
                            this.form.lokasi_pelapor = `POINT(${event.data.lng} ${event.data.lat})`;
                            const statusEl = document.getElementById('coord-status');
                            if (statusEl) {
                                statusEl.innerText = `Koordinat: ${event.data.lat.toFixed(5)}, ${event.data.lng.toFixed(5)}`;
                                statusEl.classList.remove('bg-slate-100', 'text-slate-500', 'border-slate-200');
                                statusEl.classList.add('bg-emerald-100', 'text-emerald-700', 'border-emerald-200');
                            }
                        }
                    });

                    this.$watch('form.is_luar_kamus', (val) => {
                        if (val) {
                            this.form.pembiayaan_kelurahan = 0;
                            this.form.pembiayaan_pd = 0;
                        }
                    });

                    this.$watch('isOpen', (value) => {
                        if (value) {
                            this.$nextTick(() => { this.initTomSelect(); });
                        }
                    });

                    // ✅ Watcher untuk refresh peta saat Kampung diganti
                    this.$watch('form.id_kampung', (newVal) => {
                        const iframe = document.querySelector('iframe[src*="map-form"]');
                        if (!iframe) return;

                        const url = new URL(iframe.src);
                        let selectedText = '';
                        
                        if (newVal) {
                            // ✅ Ambil teks langsung dari elemen <select> asli, bukan dari TomSelect
                            const selectEl = document.getElementById('selectKampung');
                            if (selectEl) {
                                const option = selectEl.querySelector(`option[value="${newVal}"]`);
                                if (option) {
                                    selectedText = option.text;
                                }
                            }
                        }
                        
                        // Bersihkan teks (misal: "Kampung Mendungan" -> "Mendungan")
                        selectedText = selectedText.replace(/^Kampung\s+/i, '').trim();
                        
                        url.searchParams.set('f_kam', selectedText);
                        url.searchParams.set('t', Date.now()); // Anti-cache
                        
                        iframe.src = url.toString();

                        // Kembalikan pin lokasi setelah iframe selesai dimuat ulang
                        iframe.onload = () => {
                            if (this.form.lokasi_pelapor) {
                                const match = this.form.lokasi_pelapor.match(/POINT\(([^ ]+) ([^)]+)\)/);
                                if (match) {
                                    const lng = parseFloat(match[1]);
                                    const lat = parseFloat(match[2]);
                                    iframe.contentWindow.postMessage({ type: 'set_coordinate', lat: lat, lng: lng }, '*');
                                }
                            }
                        };
                    });
                },

                resetForm() {
                    this.form = {
                        usulan_id: null, sumber: 'WARGA', nama_dprd: '', is_luar_kamus: false,
                        nama_item_manual: '', id_item_kamus: '', permasalahan: '', lokasi_teks: '',
                        lokasi_pelapor: '', volume_nilai: '', volume_satuan: '', uraian_sasaran: '', manfaat: '',
                        sasaran_m: false, sasaran_d: false, sasaran_a: false, sasaran_p: false, sasaran_l: false,
                        pembiayaan_kelurahan: 0, pembiayaan_pd: 0, pembiayaan_lain: 0, is_luar_pagu: false,
                        kewenangan_override: '', id_skpd_override: '', showOverride: false,
                        is_pokir: false, // ✅ State Pokir
                        id_dpr: '',      // ✅ State ID DPR
                        id_kampung: '',
                        estimasi_harga_warga: 0,
                        estimasi_harga_operator: null,
                        kewenangan_terkini: '',
                    };
                },

                openEditModal(data) {
                    this.resetForm();
                    this.step = 1;
                    this.form.usulan_id = data.id;
                    this.form.sumber = data.sumber_usulan || 'WARGA';
                    this.form.kewenangan_terkini = data.kewenangan_terkini || ''; 
                    this.form.is_luar_kamus = data.id_item_kamus ? false : true;
                    this.form.nama_item_manual = data.nama_item_manual || '';
                    this.form.id_item_kamus = data.id_item_kamus ? String(data.id_item_kamus) : '';
                    this.form.permasalahan = data.permasalahan;
                    this.form.lokasi_teks = data.lokasi_pekerjaan_teks || '';
                    this.form.lokasi_pelapor = data.wkt || '';
                    this.form.volume_nilai = data.volume_nilai;
                    this.form.volume_satuan = data.volume_satuan;
                    this.form.uraian_sasaran = data.uraian_kelompok_sasaran;
                    this.form.manfaat = data.manfaat || '';
                    this.form.sasaran_m = data.sasaran_miskin == 1;
                    this.form.sasaran_d = data.sasaran_difabel == 1;
                    this.form.sasaran_a = data.sasaran_anak == 1;
                    this.form.sasaran_p = data.sasaran_perempuan == 1;
                    this.form.sasaran_l = data.sasaran_lansia == 1;
                    this.form.pembiayaan_kelurahan = data.pembiayaan_kelurahan || 0;
                    this.form.pembiayaan_pd = data.pembiayaan_pd || 0;
                    this.form.pembiayaan_lain = data.pembiayaan_lain || 0;
                    this.form.is_luar_pagu = data.is_luar_pagu == 1;
                    this.form.nama_dprd = data.contact_person || '';
                    this.form.id_kampung = data.id_kampung ? String(data.id_kampung) : '';
                    this.form.estimasi_harga_warga = data.estimasi_harga_warga || 0;
                    this.form.estimasi_harga_operator = data.estimasi_harga_operator ?? null;
                    
                    // ✅ Sinkronisasi Data Pokir
                    this.form.is_pokir = data.is_pokir == 1;
                    this.form.id_dpr = data.id_dpr ? String(data.id_dpr) : '';

                    this.isOpen = true;
                    
                    this.$nextTick(() => {
                        this.initTomSelect();
                        
                        const tsKampung = document.getElementById('selectKampung')?.tomselect;
                        if(tsKampung) {
                            if (this.form.id_kampung) tsKampung.setValue(this.form.id_kampung, true);
                            else tsKampung.clear();
                        }

                        const tsSumber = document.getElementById('selectSumberInisiatif')?.tomselect;
                        if(tsSumber) {
                            tsSumber.setValue(this.form.sumber, true);
                            if (this.form.sumber === 'WARGA') tsSumber.disable();
                            else tsSumber.enable();
                        }

                        const tsKamus = document.getElementById('selectKamusInisiatif')?.tomselect;
                        if(tsKamus) {
                            if (this.form.id_item_kamus) tsKamus.setValue(this.form.id_item_kamus, true);
                            else tsKamus.clear();
                        }

                        // ✅ Set Anggota DPRD
                        const tsDpr = document.getElementById('selectDpr')?.tomselect;
                        if(tsDpr) {
                            if (this.form.id_dpr) tsDpr.setValue(this.form.id_dpr, true);
                            else tsDpr.clear();
                        }
                        
                        setTimeout(() => {
                            const statusEl = document.getElementById('coord-status');
                            if (statusEl && data.wkt) {
                                const match = data.wkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
                                if (match) {
                                    const lng = parseFloat(match[1]);
                                    const lat = parseFloat(match[2]);
                                    
                                    statusEl.innerText = `Koordinat: ${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                                    statusEl.classList.remove('bg-slate-100', 'text-slate-500', 'border-slate-200');
                                    statusEl.classList.add('bg-emerald-100', 'text-emerald-700', 'border-emerald-200');

                                    const iframe = document.querySelector('iframe[src*="map-form"]');
                                    if (iframe && iframe.contentWindow) {
                                        iframe.contentWindow.postMessage({ type: 'set_coordinate', lat: lat, lng: lng }, '*');
                                    }
                                }
                            }
                        }, 600);
                    });
                },

                initTomSelect() {
                    const configs = {
                        'selectSumberInisiatif': { placeholder: 'Pilih sumber usulan...', allowEmptyOption: false, onChange: (val) => { this.form.sumber = val; } },
                        'selectKamusInisiatif': { placeholder: 'Cari item kamus...', allowEmptyOption: false, maxOptions: null, onChange: (val) => { this.form.id_item_kamus = val; } },
                        'selectKewenanganOverride': { placeholder: 'Pilih kewenangan...', allowEmptyOption: true, onChange: (val) => { this.form.kewenangan_override = val; } },
                        'selectSkpdOverride': { placeholder: 'Cari SKPD...', allowEmptyOption: true, onChange: (val) => { this.form.id_skpd_override = val; } },
                        'selectDpr': { placeholder: 'Cari Anggota DPRD...', allowEmptyOption: false, onChange: (val) => { this.form.id_dpr = val; } }, // ✅ Config DPR
                        'selectKampung': { placeholder: 'Pilih Kampung...', allowEmptyOption: true, onChange: (val) => { this.form.id_kampung = val; } }
                    };

                    Object.keys(configs).forEach(id => {
                        const el = document.getElementById(id);
                        if (el && !el.tomselect) new TomSelect(el, configs[id]);
                    });
                },

                nextStep() {
                    if (this.step === 1) {
                        if (this.form.is_luar_kamus) {
                            if (!this.form.nama_item_manual || !this.form.permasalahan) return alert('Lengkapi Nama Usulan Manual dan Permasalahan.');
                        } else {
                            if (!this.form.id_item_kamus || !this.form.permasalahan) return alert('Lengkapi Item Kamus dan Permasalahan.');
                        }
                        // ✅ Validasi Pokir
                        if (this.form.is_pokir && !this.form.id_dpr) return alert('Pilih Anggota DPRD untuk usulan Pokir.');
                    }
                    if (this.step === 2) {
                        if (!this.form.lokasi_pelapor || !this.form.lokasi_teks) return alert('Tentukan titik di peta dan isi lokasi detail.');
                    }
                    if (this.step === 3) {
                        if (!this.form.volume_nilai || !this.form.uraian_sasaran) return alert('Lengkapi Volume dan Uraian Sasaran.');
                    }
                    this.step++;
                },

                prevStep() { this.step--; },

                async submitForm() {
                    if (this.form.is_luar_kamus && Number(this.form.pembiayaan_lain) <= 0) {
                        return alert('Untuk usulan di Luar Kamus, Anda wajib mengisi Pembiayaan Lain-lain (> 0).');
                    }

                    try {
                        const url = '{{ route("operator.kelurahan.usulan.update-inisiatif") }}';
                        const payload = {
                            usulan_id: this.form.usulan_id,
                            sumber_usulan: this.form.sumber,
                            nama_dprd: this.form.nama_dprd,
                            is_luar_kamus: this.form.is_luar_kamus ? 1 : 0,
                            nama_item_manual: this.form.is_luar_kamus ? this.form.nama_item_manual : null,
                            id_item_kamus: this.form.is_luar_kamus ? null : this.form.id_item_kamus,
                            permasalahan: this.form.permasalahan,
                            lokasi_pekerjaan_teks: this.form.lokasi_teks,
                            lokasi_pelapor: this.form.lokasi_pelapor,
                            volume_nilai: this.form.volume_nilai,
                            volume_satuan: this.form.volume_satuan,
                            uraian_kelompok_sasaran: this.form.uraian_sasaran,
                            manfaat: this.form.manfaat,
                            sasaran_miskin: this.form.sasaran_m ? 1 : 0,
                            sasaran_difabel: this.form.sasaran_d ? 1 : 0,
                            sasaran_anak: this.form.sasaran_a ? 1 : 0,
                            sasaran_perempuan: this.form.sasaran_p ? 1 : 0,
                            sasaran_lansia: this.form.sasaran_l ? 1 : 0,
                            estimasi_harga_warga: this.form.sumber === 'WARGA' ? this.form.estimasi_harga_warga : 0,
                            estimasi_harga_operator: this.form.sumber === 'KELURAHAN'
                                ? this.form.estimasi_harga_operator
                                : null,
                            pembiayaan_kelurahan: this.form.pembiayaan_kelurahan,
                            pembiayaan_pd: this.form.pembiayaan_pd,
                            pembiayaan_lain: this.form.pembiayaan_lain,
                            is_luar_pagu: this.form.is_luar_pagu ? 1 : 0,
                            kewenangan_override: this.form.kewenangan_override,
                            id_skpd_override: this.form.id_skpd_override,
                            is_pokir: this.form.is_pokir ? 1 : 0,      // ✅ Payload Pokir
                            id_dpr: this.form.is_pokir ? this.form.id_dpr : null, // ✅ Payload ID DPR
                            id_kampung: this.form.id_kampung || null,
                        };

                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(payload)
                        });
                        
                        const data = await res.json();
                        
                        if (res.ok && data.success) {
                            window.location.href = data.redirect_url + '?sukses=edit_data';
                        } else {
                            if (data.errors) {
                                const errorMessages = Object.values(data.errors).flat().join('\n');
                                alert('Validasi gagal:\n' + errorMessages);
                            } else {
                                alert('Gagal: ' + (data.message || 'Unknown error'));
                            }
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Terjadi kesalahan koneksi atau server.');
                    }
                }
            }));
        });

        // ==========================================
        // 3. FUNGSI BANTUAN MANUAL (Tampil SKPD)
        // ==========================================
        function toggleSkpd() {
            const val = document.getElementById('selectKewenangan')?.value;
            const wrap = document.getElementById('wrapSkpd');
            if (wrap) {
                wrap.style.display = val === 'SKPD' ? '' : 'none';
            }
        }

        // ==========================================
        // 4. INISIALISASI QUILL (Form Balas Pertanyaan)
        // ==========================================
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Quill === 'undefined') return;
            
            document.querySelectorAll('[data-quill-jawaban]').forEach(function(editorEl) {
                const pid = editorEl.dataset.quillJawaban;
                const formEl = document.getElementById('form-jawaban-' + pid);
                const inputEl = document.getElementById('input-jawaban-' + pid);
                if (!formEl || !inputEl) return;

                const quill = new Quill(editorEl, {
                    theme: 'snow',
                    placeholder: 'Ketik balasan Anda untuk warga...',
                    modules: {
                        toolbar: [
                            ['bold', 'italic', 'underline'],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            ['blockquote'],
                            ['clean']
                        ]
                    }
                });

                formEl.addEventListener('submit', function(e) {
                    const text = quill.getText().trim();
                    if (text.length < 5) {
                        e.preventDefault();
                        alert('Jawaban minimal 5 karakter.');
                        quill.focus();
                        return;
                    }
                    inputEl.value = quill.root.innerHTML;
                });
            });
        });
        
        // ==========================================
        // 5. AGAR INPUT SASARAN TIDAK LUPA DIISI
        // ==========================================
        function cekSasaranKelurahan() {
            const checked = document.querySelectorAll('input[name="sasaran_miskin"]:checked, input[name="sasaran_difabel"]:checked, input[name="sasaran_anak"]:checked, input[name="sasaran_perempuan"]:checked, input[name="sasaran_lansia"]:checked');
            if (checked.length === 0) {
                return confirm('Data penerima sasaran kelompok khusus belum diisi. Yakin ingin melanjutkan?');
            }
            return true;
        }
    </script>
    @endpush

</x-layouts.operator>