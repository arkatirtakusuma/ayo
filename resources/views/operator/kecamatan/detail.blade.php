<x-layouts.operator title="Detail Usulan {{ label_wilayah() }} — AYO" active-menu="antrean">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    {{-- Card Tarik dari Kelurahan --}}
    @if ($canTarik)
        <div class="mb-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                <div class="flex-1">
                    <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200 mb-1">
                        Usulan ini sudah diputuskan {{ label_kelurahan_lower() }}
                    </h3>
                    <p class="text-xs text-amber-700 dark:text-amber-300 mb-2">
                        Status: <strong>{{ $usulan->status->label() }}</strong>. Jika keputusan {{ label_kelurahan_lower() }} tidak tepat, tarik usulan untuk diproses di {{ label_wilayah_lower() }}.
                    </p>
                    <details class="mt-2">
                        <summary class="cursor-pointer text-xs font-semibold text-amber-700 dark:text-amber-300 hover:text-amber-900 dark:hover:text-amber-100 inline-flex items-center gap-1">
                            <i data-lucide="arrow-down-to-line" class="w-3.5 h-3.5"></i>
                            Tarik dari {{ label_kelurahan() }}
                        </summary>
                        <form method="POST" action="{{ route('operator.kecamatan.tarik', $usulan->id) }}" class="mt-3 space-y-2">
                            @csrf
                            <textarea name="alasan" rows="2" required maxlength="500"
                                      class="w-full rounded-lg border border-amber-300 dark:border-amber-500/30 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100 dark:focus:ring-amber-500/20"
                                      placeholder="Jelaskan alasan penarikan...">{{ old('alasan') }}</textarea>
                            <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg transition">
                                Tarik Sekarang
                            </button>
                        </form>
                    </details>
                </div>
            </div>
        </div>
    @endif

    <a href="{{ route('operator.kecamatan.antrean') }}"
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
                {{ format_kelurahan($usulan->wilayah?->nama) }} ·
                oleh {{ $usulan->warga?->name ?? 'Anonim' }}
            </p>
        </div>
        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold bg-blue-100 text-blue-800 dark:bg-blue-500/10 dark:text-blue-400 whitespace-nowrap">
            {{ $usulan->status->label() }}
        </span>
    </div>

    <div class="grid lg:grid-cols-3 gap-4">

        {{-- ============ KOLOM KIRI ============ --}}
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
                    </div>
                </div>
            </div>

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
                                    @if ($r->catatan)
                                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">{{ $r->catatan }}</p>
                                    @endif
                                    <p class="text-xs text-slate-400 dark:text-slate-600 mt-0.5">{{ $r->waktu->translatedFormat('d M Y, H:i') }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- ============ KOLOM KANAN ============ --}}
        <div class="lg:col-span-1 space-y-4">

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Info</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">Tahun Siklus</dt>
                        <dd class="text-slate-900 dark:text-slate-100 font-medium">{{ $usulan->tahun_siklus }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">Asal {{ label_kelurahan() }}</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right">{{ $usulan->wilayah?->nama ?? '—' }}</dd>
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

            @if ($canProcess)
                {{-- Form Putuskan --}}
                <form method="POST" action="{{ route('operator.kecamatan.putuskan', $usulan->id) }}" id="formPutuskan"
                      class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    @csrf

                    <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                        Putuskan Kewenangan
                    </h2>

                    <div class="mb-3">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Kategori & Item <span class="text-red-500">*</span>
                        </label>
                        <select name="id_item_kamus" id="selectItem" required
                                data-searchable-select
                                data-allow-empty="false"
                                data-placeholder="Cari kategori atau item..."
                                class="w-full">
                            <option value=""></option>
                            @foreach ($allItems->groupBy(fn ($i) => $i->kategori?->nama_kategori ?? 'Lainnya') as $kategori => $items)
                                <optgroup label="{{ $kategori }}">
                                    @foreach ($items as $item)
                                        <option value="{{ $item->id }}"
                                                {{ (int) old('id_item_kamus', $usulan->id_item_kamus ?? $allItems->first()?->id) === (int) $item->id ? 'selected' : '' }}>
                                            {{ $item->nama_item }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3 space-y-1.5">
                        <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="radio" name="mode" value="kriteria"
                                   {{ old('mode', 'kriteria') === 'kriteria' ? 'checked' : '' }}
                                   onchange="updateMode()" class="text-primary-600 focus:ring-primary-500">
                            Gunakan kriteria kamus
                        </label>
                        <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="radio" name="mode" value="manual"
                                   {{ old('mode') === 'manual' ? 'checked' : '' }}
                                   onchange="updateMode()" class="text-primary-600 focus:ring-primary-500">
                            Override manual
                        </label>
                    </div>

                    {{-- Bagian Kriteria --}}
                    <div id="sectionKriteria" class="mb-3">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Pilih Kriteria <span class="text-red-500">*</span>
                        </label>
                        <div id="listKriteria" class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                            @foreach ($allItems as $item)
                                @foreach ($kriteriaByItem[$item->id] ?? [] as $k)
                                    @php
                                        $bolehDiKecamatan = in_array($k->kewenangan_hasil->value, ['KECAMATAN', 'SKPD', 'KOTA']);
                                    @endphp
                                    <label class="kriteria-item flex items-start gap-2 p-2 rounded-lg border border-slate-200 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/5 cursor-pointer text-xs {{ ! $bolehDiKecamatan ? 'opacity-50' : '' }}"
                                           data-item-id="{{ $item->id }}">
                                        <input type="radio" name="id_kriteria" value="{{ $k->id }}"
                                               {{ ! $bolehDiKecamatan ? 'disabled' : '' }}
                                               {{ (int) old('id_kriteria', $k->is_default && $bolehDiKecamatan ? $k->id : 0) === (int) $k->id ? 'checked' : '' }}
                                               class="mt-0.5 text-primary-600 focus:ring-primary-500">
                                        <div class="flex-1 min-w-0">
                                            <div class="text-slate-900 dark:text-slate-100">
                                                <span class="text-slate-400 dark:text-slate-500 font-mono">P{{ $k->prioritas }}</span>
                                                {{ $k->nama_kriteria }}
                                            </div>
                                            <div class="text-[10px] text-slate-500 mt-0.5">
                                                → <strong>{{ $k->kewenangan_hasil->value }}</strong>
                                                @if ($k->skpdPelaksana)
                                                    ({{ $k->skpdPelaksana->singkatan ?? $k->skpdPelaksana->nama }})
                                                @endif
                                                @if ($k->is_default)
                                                    · <span class="text-emerald-600 dark:text-emerald-400">default</span>
                                                @endif
                                                @if (! $bolehDiKecamatan)
                                                    · <span class="text-red-500">tidak berlaku di {{ label_wilayah_lower() }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            @endforeach
                        </div>
                        <p id="noKriteria" class="hidden text-xs text-amber-600 dark:text-amber-400 mt-1.5">
                            ⚠ Kriteria belum tersedia. Gunakan override manual.
                        </p>
                    </div>

                    {{-- Bagian Manual --}}
                    <div id="sectionManual" class="mb-3 space-y-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                Kewenangan <span class="text-red-500">*</span>
                            </label>
                            <select name="kewenangan_manual" id="selectKewenangan" onchange="toggleSkpd()"
                                    class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20">
                                <option value="">— Pilih —</option>
                                <option value="KECAMATAN" {{ old('kewenangan_manual') === 'KECAMATAN' ? 'selected' : '' }}>{{ label_wilayah() }}</option>
                                <option value="SKPD" {{ old('kewenangan_manual') === 'SKPD' ? 'selected' : '' }}>SKPD</option>
                                <option value="KOTA" {{ old('kewenangan_manual') === 'KOTA' ? 'selected' : '' }}>{{ label_wilayah_induk() }}</option>
                            </select>
                        </div>
                        <div id="wrapSkpd" style="display:none;">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                SKPD Tujuan <span class="text-red-500">*</span>
                            </label>
                            {{-- ✅ Tambahkan data-searchable-select agar Tom Select aktif --}}
                            <select name="id_skpd_manual" id="selectSkpd"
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
                                      class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20"
                                      placeholder="Jelaskan alasan override...">{{ old('alasan_override') }}</textarea>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Catatan (opsional)</label>
                        <textarea name="catatan" rows="2" maxlength="500"
                                  class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20"
                                  placeholder="Catatan verifikasi...">{{ old('catatan') }}</textarea>
                    </div>

                    <button type="submit"
                            class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition">
                        Putuskan & Proses
                    </button>
                </form>

                {{-- Form Kembalikan ke Kelurahan (Accordion) --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details>
                        <summary class="cursor-pointer text-sm font-semibold text-amber-600 dark:text-amber-400 hover:text-amber-700 flex items-center gap-2">
                            <i data-lucide="undo-2" class="w-4 h-4"></i>
                            Kembalikan ke Kelurahan
                        </summary>
                        <form method="POST" action="{{ route('operator.kecamatan.kembalikan-kelurahan', $usulan->id) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Catatan Perbaikan <span class="text-red-500">*</span>
                                </label>
                                <textarea name="catatan_pengembalian" required minlength="10" maxlength="1000" rows="3"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500"
                                          placeholder="Jelaskan apa yang harus diperbaiki oleh Kelurahan..."></textarea>
                            </div>
                            <p class="text-[10px] text-amber-600 dark:text-amber-400">
                                ⚠ Usulan akan dikembalikan ke Kelurahan. SLA Kelurahan akan berjalan kembali.
                            </p>
                            <button type="submit"
                                    class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2.5 transition">
                                Kirim ke Kelurahan
                            </button>
                        </form>
                    </details>
                </div>

                {{-- Form Tolak --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details>
                        <summary class="cursor-pointer text-sm font-semibold text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 flex items-center gap-2">
                            <i data-lucide="x" class="w-4 h-4"></i>
                            Tolak Usulan
                        </summary>
                        <form method="POST" action="{{ route('operator.kecamatan.tolak', $usulan->id) }}" class="mt-3 space-y-2">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Alasan <span class="text-red-500">*</span>
                                </label>
                                <select name="alasan" required
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20">
                                    <option value="">— Pilih —</option>
                                    <option value="BUKAN_KEWENANGAN">Bukan kewenangan {{ label_wilayah_lower() }}</option>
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
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20"
                                          placeholder="Jelaskan alasan penolakan..."></textarea>
                            </div>
                            <button type="submit"
                                    class="w-full rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold py-2.5 transition">
                                Tolak Usulan
                            </button>
                        </form>
                    </details>
                </div>
            @elseif (! $canTarik)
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

        function updateMode() {
            const mode = document.querySelector('input[name="mode"]:checked')?.value;
            document.getElementById('sectionKriteria').style.display = mode === 'kriteria' ? '' : 'none';
            document.getElementById('sectionManual').style.display = mode === 'manual' ? '' : 'none';
            
            // Matikan input yang sedang tidak aktif agar tidak bentrok saat validasi
            if (mode === 'kriteria') {
                document.getElementById('selectKewenangan').disabled = true;
                document.getElementById('selectSkpd').disabled = true;
            } else {
                document.querySelectorAll('input[name="id_kriteria"]').forEach(r => r.disabled = true);
                document.getElementById('selectKewenangan').disabled = false;
                document.getElementById('selectSkpd').disabled = false;
            }

            if (window.lucide) lucide.createIcons();
        }

        function filterKriteria() {
            const itemId = document.getElementById('selectItem')?.value;
            if (!itemId) return;

            let visible = 0;
            let firstVisibleRadio = null;

            document.querySelectorAll('.kriteria-item').forEach(el => {
                const match = el.dataset.itemId === itemId;
                el.style.display = match ? '' : 'none';

                const radio = el.querySelector('input[name="id_kriteria"]');

                if (!match) {
                    if (radio) {
                        radio.disabled = true;
                        radio.checked = false;
                    }
                } else {
                    if (radio) {
                        radio.disabled = false;
                        if (! firstVisibleRadio) firstVisibleRadio = radio;
                    }
                    visible++;
                }
            });

            if (visible > 0) {
                const adaChecked = Array.from(document.querySelectorAll('input[name="id_kriteria"]'))
                    .some(r => !r.disabled && r.checked);

                if (! adaChecked && firstVisibleRadio) {
                    firstVisibleRadio.checked = true;
                }
            }

            const noKriteria = document.getElementById('noKriteria');
            if (visible === 0) {
                noKriteria?.classList.remove('hidden');
            } else {
                noKriteria?.classList.add('hidden');
            }
        }

        function toggleSkpd() {
            const val = document.getElementById('selectKewenangan')?.value;
            document.getElementById('wrapSkpd').style.display = val === 'SKPD' ? '' : 'none';
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateMode();
            filterKriteria();
            toggleSkpd();
            if (window.lucide) lucide.createIcons();
        });

        // ✅ VALIDASI SEBELUM KIRIM: Mencegah silent error
        document.getElementById('formPutuskan')?.addEventListener('submit', function(e) {
            const mode = document.querySelector('input[name="mode"]:checked')?.value;
            
            if (mode === 'kriteria') {
                const adaChecked = Array.from(document.querySelectorAll('input[name="id_kriteria"]'))
                    .some(r => !r.disabled && r.checked);
                if (!adaChecked) {
                    e.preventDefault();
                    alert('Anda memilih "Gunakan kriteria kamus", harap centang salah satu kriteria yang muncul di daftar!');
                    return false;
                }
            } else if (mode === 'manual') {
                const kewenangan = document.getElementById('selectKewenangan').value;
                if (!kewenangan) {
                    e.preventDefault();
                    alert('Anda memilih "Override manual", harap pilih Kewenangan terlebih dahulu!');
                    document.getElementById('selectKewenangan').focus();
                    return false;
                }
                
                if (kewenangan === 'SKPD') {
                    const skpd = document.getElementById('selectSkpd').value;
                    if (!skpd) {
                        e.preventDefault();
                        alert('Kewenangan SKPD dipilih, harap pilih SKPD Tujuannya!');
                        document.getElementById('selectSkpd').focus();
                        return false;
                    }
                }
            }
        });
    </script>
    @endpush
</x-layouts.operator>