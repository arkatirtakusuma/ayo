<x-layouts.operator title="Detail Usulan — AYO" activeMenu="antrean">

    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" />
    @endpush

    {{-- Flash messages --}}
    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    {{-- Back link --}}
    <a href="{{ route('operator.kelurahan.antrean') }}"
       class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        Kembali ke Antrean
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

                        @if($usulan->estimasi_harga_warga > 0)
                            <div class="mt-3 mb-3 pt-3 border-t border-slate-100 dark:border-white/5 flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                <i data-lucide="wallet" class="w-4 h-4 text-primary-500"></i>
                                <span>Estimasi Biaya Warga: <strong>Rp {{ number_format($usulan->estimasi_harga_warga, 0, ',', '.') }}</strong></span>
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
                            src="{{ route('operator.kelurahan.usulan.map', $usulan->id) }}" 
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
                                    
                                    {{-- ✅ TAMBAHKAN: Info SKPD Tujuan --}}
                                    @if ($r->status_baru === \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value)
                                        @php
                                            // Cari penerusan yang waktunya paling dekat dengan riwayat ini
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
                                        {{-- ✅ TAMBAHKAN INI UNTUK MENAMPILKAN CATATAN PENGEMBALIAN --}}
                                        @if ($r->status_baru === \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value)
                                            @php
                                                // Cari data penerusan yang dikembalikan tepat pada waktu riwayat ini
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
                                {{-- Pertanyaan --}}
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

                                {{-- Jawaban / Form Balas --}}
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

            {{-- ✅ TOMBOL UBAH KEPUTUSAN (Berdasarkan Sumber Usulan) --}}
            @if ($bisaUbahKeputusan ?? false)
                @if ($usulan->sumber_usulan === \App\Enums\SumberUsulan::WARGA)
                    {{-- Usulan Warga: Form standar --}}
                    <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
                        <h3 class="text-sm font-bold text-amber-800 dark:text-amber-300 mb-2 flex items-center gap-2">
                            <i data-lucide="pencil-line" class="w-4 h-4"></i> Ubah Keputusan
                        </h3>
                        <p class="text-xs text-amber-700 dark:text-amber-400 mb-3">
                            Jika Anda salah memilih kewenangan, Anda dapat mengembalikan usulan ke antrean.
                        </p>
                        <form method="POST" action="{{ route('operator.kelurahan.ubah-keputusan', $usulan->id) }}">
                            @csrf
                            <button type="submit" onclick="return confirm('Kembalikan keputusan? Usulan akan masuk kembali ke antrean verifikasi.')"
                                    class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2 transition">
                                Ubah Keputusan Sekarang
                            </button>
                        </form>
                    </div>
                @else
                    {{-- Usulan Inisiatif / Pokir: Arahkan ke Wizard --}}
                    <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
                        <h3 class="text-sm font-bold text-amber-800 dark:text-amber-300 mb-2 flex items-center gap-2">
                            <i data-lucide="pencil-line" class="w-4 h-4"></i> Edit Usulan
                        </h3>
                        <p class="text-xs text-amber-700 dark:text-amber-400 mb-3">
                            Usulan ini dibuat via Wizard. Anda akan diarahkan ke form Wizard untuk memperbaikinya.
                        </p>
                        <a href="{{ route('operator.kelurahan.semua', ['edit' => $usulan->id]) }}" 
                           class="w-full flex items-center justify-center rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2 transition">
                            Edit via Wizard
                        </a>
                    </div>
                @endif
            @endif

            @if ($canProcess)
                {{-- Form: Putuskan Kewenangan (PROGRESSIVE DISCLOSURE) --}}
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

                    {{-- Hidden Inputs untuk Alpine --}}
                    <input type="hidden" name="mode" x-model="mode">
                    <input type="hidden" name="id_kriteria" x-model="selectedKriteria">

                    {{-- Item Kamus --}}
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

                    {{-- SECTION 1: REKOMENDASI OTOMATIS (Tampil jika mode = kriteria) --}}
                    <div x-show="mode === 'kriteria'" x-transition class="mb-4">
                        <template x-if="recommendation">
                            <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4">
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center flex-shrink-0 mt-0.5">
                                        <i data-lucide="sparkles" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs text-emerald-700 dark:text-emerald-400 font-medium mb-1">Sistem merekomendasikan usulan ini untuk:</p>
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

                    {{-- Tombol Toggle Manual --}}
                    <div class="mb-4 text-center">
                        <button type="button" x-on:click="toggleMode()" 
                                class="text-xs font-semibold text-primary-600 hover:text-primary-800 dark:text-primary-400 dark:hover:text-primary-300 underline underline-offset-2 transition">
                            <span x-text="mode === 'kriteria' ? 'Rekomendasi kurang tepat? Ubah Keputusan Manual' : 'Kembali gunakan Rekomendasi Sistem'"></span>
                        </button>
                    </div>

                    {{-- SECTION 2: MANUAL OVERRIDE (Tampil jika mode = manual) --}}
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

                    {{-- Catatan --}}
                    <div class="mb-4">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Catatan (opsional)</label>
                        <textarea name="catatan" rows="2" maxlength="500"
                                    class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white"
                                    placeholder="Catatan verifikasi...">{{ old('catatan') }}</textarea>
                    </div>

                    {{-- INPUT KELOMPOK SASARAN --}}
                    <div class="mt-4 pt-4 border-t border-slate-200 dark:border-white/10">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Kelompok Sasaran (Form 2)</h4>
                        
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

                    {{-- INPUT PEMBIAYAAN --}}
                    <div class="mt-4 mb-4 pt-4 border-t border-slate-200 dark:border-white/10">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Rekapitulasi Pembiayaan (Form 2)</h4>
                        
                        @if($usulan->estimasi_harga_warga > 0)
                            <div class="mb-4 flex items-center gap-2 text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 p-2.5 rounded-lg border border-amber-200 dark:border-amber-500/20">
                                <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                                <span>Warga mengusulkan estimasi biaya sebesar <strong>Rp {{ number_format($usulan->estimasi_harga_warga, 0, ',', '.') }}</strong>.</span>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Pembiayaan {{ label_kelurahan() }} (Rp)</label>
                                <input type="number" name="pembiayaan_kelurahan" min="0" placeholder="0"
                                    value="{{ old('pembiayaan_kelurahan', $usulan->pembiayaan_kelurahan ?? 0) }}"
                                    class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Pembiayaan PD / {{ label_wilayah() }} (Rp)</label>
                                <input type="number" name="pembiayaan_pd" min="0" placeholder="0"
                                    value="{{ old('pembiayaan_pd', $usulan->pembiayaan_pd ?? 0) }}"
                                    class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Pembiayaan Lain-lain (Rp)</label>
                                <input type="number" name="pembiayaan_lain" min="0" placeholder="0"
                                    value="{{ old('pembiayaan_lain', $usulan->pembiayaan_lain ?? 0) }}"
                                    class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition mt-2">
                        Putuskan & Proses
                    </button>
                </form>

                {{-- Form: Tolak --}}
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

                {{-- KEMBALIKAN KE WARGA (Accordion) --}}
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
            @else
                <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/5 rounded-xl p-4 text-center">
                    <p class="text-sm text-slate-600 dark:text-slate-400">Usulan sudah diproses. Tidak ada aksi tersedia.</p>
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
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
                        // Beri tahu Alpine.js bahwa nilai berubah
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
                    // Jalankan pengecekan pertama kali dimuat
                    this.handleItemChange();
                },

                handleItemChange() {
                    this.recommendation = null;
                    this.selectedKriteria = '';
                    
                    const itemId = this.selectedItem;
                    if (!itemId || !kriteriaByItem[itemId] || kriteriaByItem[itemId].length === 0) {
                        this.mode = 'manual'; // Otomatis ke manual jika tidak ada kriteria
                        return;
                    }

                    // Ambil kriteria default (is_default = true) atau kriteria pertama
                    const kriteriaList = kriteriaByItem[itemId];
                    const defaultKriteria = kriteriaList.find(k => k.is_default) || kriteriaList[0];

                    this.selectedKriteria = defaultKriteria.id;
                    this.mode = 'kriteria';

                    // Format teks rekomendasi yang enak dibaca
                    let kewenangan = defaultKriteria.kewenangan_hasil;
                    if (kewenangan === 'KELURAHAN') kewenangan = '{{ label_kelurahan() }}';
                    if (kewenangan === 'KECAMATAN') kewenangan = '{{ label_wilayah() }}';
                    if (kewenangan === 'KOTA') kewenangan = '{{ label_wilayah_induk() }}';
                    
                    let subtext = 'Berdasarkan aturan kamus yang berlaku.';
                    if (defaultKriteria.skpd_pelaksana) {
                        subtext = 'Pelaksana: ' + (defaultKriteria.skpd_pelaksana.singkatan || defaultKriteria.skpd_pelaksana.nama);
                    }

                    this.recommendation = {
                        text: 'Teruskan ke ' + kewenangan,
                        subtext: subtext
                    };
                },

                toggleMode() {
                    if (this.mode === 'kriteria') {
                        this.mode = 'manual';
                    } else {
                        // Jika balik ke kriteria tapi tidak ada kriteria, cegah
                        if (!this.selectedKriteria) {
                            alert('Tidak ada kriteria otomatis untuk item ini. Silakan tetap gunakan form manual.');
                            return;
                        }
                        this.mode = 'kriteria';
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