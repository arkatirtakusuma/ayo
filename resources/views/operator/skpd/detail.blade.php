<x-layouts.operator title="Detail Penerusan SKPD — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="semua">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    {{-- ✅ PERBAIKAN: Link kembali diarahkan ke Semua Usulan --}}
    <a href="{{ route('operator.skpd.semua') }}"
       class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        Kembali ke Semua Usulan
    </a>

    {{-- Header --}}
    <div class="mb-6 flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight font-mono">
                {{ $usulan->kode_ayo }}
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                {{ $penerusan->tanggal_terus->translatedFormat('d M Y, H:i') }} · 
                Diteruskan dari: {{ format_kelurahan($usulan->wilayah?->nama) }} ({{ format_wilayah($usulan->wilayah?->induk?->nama) }})
            </p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold bg-{{ $penerusan->status_tanggapan->value === 'MENUNGGU' ? 'blue' : ($penerusan->status_tanggapan->value === 'DITINDAKLANJUTI' ? 'emerald' : ($penerusan->status_tanggapan->value === 'DITOLAK' ? 'red' : 'slate')) }}-100 text-{{ $penerusan->status_tanggapan->value === 'MENUNGGU' ? 'blue' : ($penerusan->status_tanggapan->value === 'DITINDAKLANJUTI' ? 'emerald' : ($penerusan->status_tanggapan->value === 'DITOLAK' ? 'red' : 'slate')) }}-800 dark:bg-{{ $penerusan->status_tanggapan->value === 'MENUNGGU' ? 'blue' : ($penerusan->status_tanggapan->value === 'DITINDAKLANJUTI' ? 'emerald' : ($penerusan->status_tanggapan->value === 'DITOLAK' ? 'red' : 'slate')) }}-500/10 dark:text-{{ $penerusan->status_tanggapan->value === 'MENUNGGU' ? 'blue' : ($penerusan->status_tanggapan->value === 'DITINDAKLANJUTI' ? 'emerald' : ($penerusan->status_tanggapan->value === 'DITOLAK' ? 'red' : 'slate')) }}-400 whitespace-nowrap uppercase">
                {{ str_replace('_', ' ', $penerusan->status_tanggapan->value) }}
            </span>
            @if ($sisaWaktu['ada_deadline'] && $canProcess)
                <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold {{ $sisaWaktu['lewat'] ? 'bg-red-100 text-red-800 dark:bg-red-500/10 dark:text-red-400' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/10 dark:text-amber-400' }} whitespace-nowrap">
                    <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                    {{ $sisaWaktu['label'] }}
                </span>
            @endif
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-4">

        {{-- ============ KOLOM KIRI: KONTEN ============ --}}
        <div class="lg:col-span-2 space-y-4">

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Permasalahan</h2>
                <p class="text-sm text-slate-900 dark:text-slate-100 leading-relaxed">"{{ $usulan->permasalahan }}"</p>

                @if ($usulan->manfaat)
                    <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                        <h3 class="text-xs font-semibold text-slate-500 dark:text-slate-500 mb-1">Manfaat</h3>
                        <p class="text-sm text-slate-700 dark:text-slate-300">{{ $usulan->manfaat }}</p>
                    </div>
                @endif

                @if ($usulan->uraian_kelompok_sasaran)
                    <div class="mt-3">
                        <h3 class="text-xs font-semibold text-slate-500 dark:text-slate-500 mb-1">Kelompok Sasaran</h3>
                        <p class="text-sm text-slate-700 dark:text-slate-300">{{ $usulan->uraian_kelompok_sasaran }}</p>
                    </div>
                @endif
            </div>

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

                            if ($sumberUsulan === 'WARGA' && ($usulan->estimasi_harga_warga ?? 0) > 0) {
                                $estimasiTampilan = (float) $usulan->estimasi_harga_warga;
                            } elseif (
                                in_array($sumberUsulan, ['KELURAHAN', 'KECAMATAN']) &&
                                ($usulan->estimasi_harga_operator ?? 0) > 0
                            ) {
                                $estimasiTampilan = (float) $usulan->estimasi_harga_operator;
                            } else {
                                $estimasiTampilan = (float) (
                                    ($usulan->volume_nilai ?? 0) *
                                    (
                                        (($usulan->harga_satuan_min_snapshot ?? 0) +
                                        ($usulan->harga_satuan_max_snapshot ?? 0)) / 2
                                    )
                                );
                            }
                        @endphp

                        @if($estimasiTampilan > 0)
                            <div class="mt-3 mb-3 pt-3 border-t border-slate-100 dark:border-white/5 flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                <i data-lucide="wallet" class="w-4 h-4 text-primary-500"></i>
                                <span>Estimasi Anggaran: <strong>Rp {{ number_format($estimasiTampilan, 0, ',', '.') }}</strong></span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- PETA LOKASI (IFRAME) --}}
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
                            src="{{ route('operator.skpd.usulan.map', $penerusan->id) }}" 
                            width="100%" 
                            height="200" 
                            style="border:0; border-radius: 0.5rem;" 
                            allowfullscreen="" 
                            loading="lazy">
                        </iframe>
                    </div>
                @endif
            </div>

            {{-- Bukti dukung yang sudah diunggah --}}
            @if ($penerusan->buktiDukung->isNotEmpty())
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                        Bukti Dukung ({{ $penerusan->buktiDukung->count() }} versi)
                    </h2>
                    <div class="space-y-2">
                        @foreach ($penerusan->buktiDukung as $b)
                            @php
                                $color = match ($b->status_verifikasi->value) {
                                    'VALID' => 'emerald',
                                    'PERLU_PERBAIKAN' => 'amber',
                                    'TIDAK_VALID' => 'red',
                                    default => 'slate',
                                };
                            @endphp
                            <div class="p-3 rounded-lg border border-slate-200 dark:border-white/10 border-l-4 border-l-{{ $color }}-500 bg-white dark:bg-white/[0.02]">
                                <div class="flex items-start justify-between gap-2 mb-1 flex-wrap">
                                    <div class="text-xs font-semibold text-slate-900 dark:text-white">
                                        Versi {{ $b->versi }} · {{ $b->jenis_file }}
                                    </div>
                                    <span class="text-[10px] font-bold bg-{{ $color }}-100 text-{{ $color }}-800 dark:bg-{{ $color }}-500/15 dark:text-{{ $color }}-300 px-2 py-0.5 rounded-full uppercase">
                                        {{ str_replace('_', ' ', $b->status_verifikasi->value) }}
                                    </span>
                                </div>
                                <a href="{{ asset('storage/' . $b->path) }}" target="_blank" class="inline-flex items-center gap-1 text-xs text-primary-600 dark:text-primary-400 hover:underline font-mono break-all mt-1">
                                    <i data-lucide="external-link" class="w-3.5 h-3.5 flex-shrink-0"></i>
                                    Lihat File ({{ basename($b->path) }})
                                </a>
                                @if ($b->keterangan)
                                    <p class="text-xs text-slate-700 dark:text-slate-300 mt-1 italic">{{ $b->keterangan }}</p>
                                @endif
                                <p class="text-[10px] text-slate-500 mt-1">
                                    Diunggah {{ $b->uploader?->name ?? 'SKPD' }} · {{ $b->uploaded_at->format('d M Y, H:i') }}
                                </p>
                                @if ($b->catatan_verifikasi)
                                    <div class="mt-2 pt-2 border-t border-slate-200 dark:border-white/10">
                                        <p class="text-[11px] text-slate-700 dark:text-slate-300">
                                            <strong>Catatan Bappeda:</strong> {{ $b->catatan_verifikasi }}
                                        </p>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Form Upload Ulang Bukti (Jika diminta perbaikan) --}}
            @if ($penerusan->usulan->status === \App\Enums\StatusUsulan::BUKTI_PERLU_PERBAIKAN)
            <div class="mt-6 p-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl">
                <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-300 mb-2 flex items-center gap-2">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                    Bappeda meminta perbaikan bukti dukung
                </h3>
                <p class="text-xs text-amber-700 dark:text-amber-400 mb-4">
                    Silakan unggah file bukti dukung versi terbaru (PDF/Gambar, maks 5MB).
                </p>

                <form method="POST" action="{{ route('operator.skpd.unggah-bukti-perbaikan', $penerusan->id) }}" enctype="multipart/form-data" class="space-y-4" x-data="{ fileName: '' }">
                    @csrf
                    
                    <div>
                        <label for="file-upload" class="flex flex-col items-center justify-center w-full h-32 border-2 border-amber-300 dark:border-amber-500/50 border-dashed rounded-lg cursor-pointer bg-amber-50/50 dark:bg-amber-500/5 hover:bg-amber-100 dark:hover:bg-amber-500/10 transition">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                <i data-lucide="upload-cloud" class="w-8 h-8 mb-3 text-amber-500 dark:text-amber-400"></i>
                                <p class="mb-2 text-sm text-amber-800 dark:text-amber-300 font-semibold px-4 text-center truncate w-full" x-text="fileName ? fileName : 'Klik di sini untuk memilih file'"></p>
                                <p class="text-[11px] text-amber-600/70 dark:text-amber-400/70">Format: PDF, JPG, PNG (Maks. 5MB)</p>
                            </div>
                            <input id="file-upload" type="file" name="file_bukti" required accept=".jpg,.jpeg,.png,.pdf" class="hidden"
                                   x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Keterangan Perbaikan</label>
                        <textarea name="keterangan" rows="2" maxlength="500" placeholder="Jelaskan apa yang diperbaiki (opsional)" 
                                  class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500"></textarea>
                    </div>
                    
                    <button type="submit" class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2.5 transition shadow-sm">
                        Unggah Bukti Perbaikan
                    </button>
                </form>
            </div>
            @endif
            
            {{-- Riwayat status --}}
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
                                            $penerusanRiwayat = $usulan->penerusanSkpd
                                                ->where('tanggal_terus', '>=', $r->waktu->copy()->subMinutes(1))
                                                ->where('tanggal_terus', '<=', $r->waktu->copy()->addMinutes(1))
                                                ->first();
                                        @endphp
                                        @if ($penerusanRiwayat && $penerusanRiwayat->skpd)
                                            <p class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 mt-1">
                                                Tujuan: {{ $penerusanRiwayat->skpd->nama }}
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
        </div>

        {{-- ============ KOLOM KANAN: AKSI ============ --}}
        <div class="lg:col-span-1 space-y-4">

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Info</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">SKPD</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right">{{ $penerusan->skpd?->nama }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">Asal</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right">{{ format_kelurahan($usulan->wilayah?->nama) }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">Kategori</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right">{{ $usulan->itemKamus?->kategori?->nama_kategori ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">SLA Deadline</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right text-xs">
                            {{ $penerusan->sla_deadline?->translatedFormat('d M Y') ?? '—' }}
                            @if ($penerusan->perpanjangan_disetujui)
                                <br><span class="text-[10px] text-emerald-600 dark:text-emerald-400">+ Perpanjangan disetujui</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Info: perpanjangan pending --}}
            @if ($perpanjanganPending)
                <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4">
                    <div class="flex items-start gap-2">
                        <i data-lucide="clock" class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-blue-900 dark:text-blue-200 mb-1">Perpanjangan Pending</h3>
                            <p class="text-xs text-blue-700 dark:text-blue-300">
                                Diajukan {{ $perpanjanganPending->diajukan_pada->diffForHumans() }}. Menunggu approval Bappeda.
                            </p>
                            <p class="text-[11px] text-blue-800 dark:text-blue-200 mt-1 italic">
                                "{{ $perpanjanganPending->alasan }}"
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Aksi: jika masih bisa diproses --}}
            @if ($canProcess)

                {{-- 1. Tanggapi & Tindak Lanjut (dengan bukti) --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details open>
                        <summary class="cursor-pointer text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 flex items-center gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                            Tanggapi & Tindak Lanjut
                        </summary>
                        <form method="POST" action="{{ route('operator.skpd.tanggapi-tindak-lanjut', $penerusan->id) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Uraian Tanggapan <span class="text-red-500">*</span>
                                </label>
                                <textarea name="uraian_tanggapan" rows="3" required minlength="10" maxlength="2000"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 dark:focus:ring-emerald-500/20"
                                          placeholder="Jelaskan tindak lanjut yang sudah/akan dilakukan...">{{ old('uraian_tanggapan') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Path Bukti Dukung <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="bukti_path" required maxlength="255"
                                       value="{{ old('bukti_path') }}"
                                       placeholder="mis. bukti/{{ tahun_siklus_aktif() }}/trotoar-v1.jpg"
                                       class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 dark:focus:ring-emerald-500/20">
                                <p class="text-[10px] text-slate-500 mt-1">Sementara pakai placeholder path — upload file fisik akan ditambahkan nanti.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Keterangan Bukti</label>
                                <textarea name="bukti_keterangan" rows="2" maxlength="500"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 dark:focus:ring-emerald-500/20"
                                          placeholder="Deskripsi singkat bukti...">{{ old('bukti_keterangan') }}</textarea>
                            </div>
                            <button type="submit"
                                    class="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2.5 transition">
                                Kirim Tanggapan + Bukti
                            </button>
                        </form>
                    </details>
                </div>

                {{-- 2. Tanggapi Tanpa Tindak Lanjut --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details>
                        <summary class="cursor-pointer text-sm font-semibold text-sky-600 dark:text-sky-400 hover:text-sky-700 flex items-center gap-2">
                            <i data-lucide="message-square" class="w-4 h-4"></i>
                            Tanggapi Tanpa Tindak Lanjut
                        </summary>
                        <form method="POST" action="{{ route('operator.skpd.tanggapi-tanpa-tindak', $penerusan->id) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Uraian Tanggapan <span class="text-red-500">*</span>
                                </label>
                                <textarea name="uraian_tanggapan" rows="3" required minlength="10" maxlength="2000"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-sky-500"
                                          placeholder="Jelaskan alasan belum bisa ditindaklanjuti...">{{ old('uraian_tanggapan') }}</textarea>
                            </div>
                            <p class="text-[10px] text-amber-600 dark:text-amber-400">
                                ⚠ Usulan akan masuk Rekap {{ label_wilayah_induk() }} karena belum ditindaklanjuti.
                            </p>
                            <button type="submit"
                                    class="w-full rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold py-2.5 transition">
                                Kirim Tanggapan
                            </button>
                        </form>
                    </details>
                </div>

                {{-- 3. Tolak --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details>
                        <summary class="cursor-pointer text-sm font-semibold text-red-600 dark:text-red-400 hover:text-red-700 flex items-center gap-2">
                            <i data-lucide="x" class="w-4 h-4"></i>
                            Tolak Usulan
                        </summary>
                        <form method="POST" action="{{ route('operator.skpd.tolak', $penerusan->id) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Alasan <span class="text-red-500">*</span>
                                </label>
                                <select name="alasan_penolakan" required
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">
                                    <option value="">— Pilih —</option>
                                    <option value="BUKAN_KEWENANGAN">Bukan kewenangan SKPD</option>
                                    <option value="DI_LUAR_WILAYAH">Di luar wilayah kerja</option>
                                    <option value="SUDAH_ADA_PROGRAM">Sudah ada program lain</option>
                                    <option value="DATA_TIDAK_LENGKAP">Data tidak lengkap</option>
                                    <option value="LAINNYA">Lainnya</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Catatan <span class="text-red-500">*</span>
                                </label>
                                <textarea name="catatan_penolakan" rows="3" required minlength="10" maxlength="1000"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white"
                                          placeholder="Jelaskan alasan penolakan...">{{ old('catatan_penolakan') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Saran SKPD Pengganti <span class="text-[10px] text-slate-500">(wajib jika "Bukan Kewenangan")</span>
                                </label>
                                <select name="id_skpd_saran"
                                        data-searchable-select
                                        data-allow-empty="true"
                                        data-placeholder="Cari SKPD pengganti..."
                                        class="w-full">
                                    <option value="">— Tidak ada saran —</option>
                                    @foreach ($allSkpd as $s)
                                        <option value="{{ $s->id }}" {{ old('id_skpd_saran') == $s->id ? 'selected' : '' }}>{{ $s->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <p class="text-[10px] text-amber-600 dark:text-amber-400">
                                ⚠ Penolakan akan diverifikasi Bappeda dalam 7 hari.
                            </p>
                            <button type="submit"
                                    class="w-full rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold py-2.5 transition">
                                Tolak Usulan
                            </button>
                        </form>
                    </details>
                </div>

                {{-- 4. Kembalikan --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details>
                        <summary class="cursor-pointer text-sm font-semibold text-amber-600 dark:text-amber-400 hover:text-amber-700 flex items-center gap-2">
                            <i data-lucide="undo-2" class="w-4 h-4"></i>
                            Kembalikan ke {{ label_wilayah_lower() }}
                        </summary>
                        <form method="POST" action="{{ route('operator.skpd.kembalikan', $penerusan->id) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Alasan <span class="text-red-500">*</span>
                                </label>
                                <select name="alasan_pengembalian" required
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">
                                    <option value="">— Pilih —</option>
                                    <option value="SALAH_KIRIM_SKPD">Salah kirim SKPD</option>
                                    <option value="KATEGORI_TIDAK_SESUAI">Kategori tidak sesuai</option>
                                    <option value="BUKAN_KEWENANGAN_SKPD">Bukan kewenangan SKPD</option>
                                    <option value="LAINNYA">Lainnya</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Catatan <span class="text-red-500">*</span>
                                </label>
                                <textarea name="catatan_pengembalian" rows="3" required minlength="10" maxlength="1000"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white"
                                          placeholder="Jelaskan alasan pengembalian...">{{ old('catatan_pengembalian') }}</textarea>
                            </div>
                            <p class="text-[10px] text-amber-600 dark:text-amber-400">
                                ⚠ Usulan akan kembali ke {{ label_wilayah_lower() }}. SLA SKPD berhenti.
                            </p>
                            <button type="submit"
                                    class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2.5 transition">
                                Kembalikan
                            </button>
                        </form>
                    </details>
                </div>

                {{-- 5. Perpanjangan SLA (kalau belum ada pending) --}}
                @if (! $perpanjanganPending)
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                        <details>
                            <summary class="cursor-pointer text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 flex items-center gap-2 dark:hover:text-white">
                                <i data-lucide="clock" class="w-4 h-4"></i>
                                Ajukan Perpanjangan SLA
                            </summary>
                            <form method="POST" action="{{ route('operator.skpd.ajukan-perpanjangan', $penerusan->id) }}" class="mt-3 space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                        Alasan <span class="text-red-500">*</span>
                                    </label>
                                    <textarea name="alasan_perpanjangan" rows="3" required minlength="10" maxlength="1000"
                                              class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white"
                                              placeholder="Contoh: Menunggu pengadaan material dari vendor...">{{ old('alasan_perpanjangan') }}</textarea>
                                </div>
                                <p class="text-[10px] text-slate-500">
                                    ⓘ Perpanjangan +3 hari kalender, maksimal 1x per usulan. Harus disetujui Bappeda.
                                </p>
                                <button type="submit"
                                        class="w-full rounded-lg bg-slate-700 hover:bg-slate-800 text-white text-sm font-semibold py-2.5 transition">
                                    Ajukan Perpanjangan
                                </button>
                            </form>
                        </details>
                    </div>
                @endif

            @else
                {{-- Info: sudah diproses --}}
                <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/5 rounded-xl p-4 text-center">
                    <p class="text-sm text-slate-600 dark:text-slate-400">
                        Usulan sudah diproses. Tidak ada aksi tersedia.
                    </p>
                </div>
            @endif

        </div>
    </div>

    @push('scripts')
    <script>
        // Inisialisasi Tom Select khusus untuk halaman ini (jika belum global)
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
                if (el.tomselect) return;
                new TomSelect(el, {
                    placeholder: el.dataset.placeholder || 'Cari...',
                    allowEmptyOption: el.dataset.allowEmpty === 'true',
                    maxOptions: null,
                    searchField: ['text', 'optgroup'],
                    sortField: [{ field: 'optgroup', direction: 'asc' }, { field: '$order' }],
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
    </script>
    @endpush

</x-layouts.operator>