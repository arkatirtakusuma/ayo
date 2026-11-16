<x-layouts.operator title="Detail Usulan {{ label_wilayah() }} — AYO" active-menu="semua">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <a href="{{ route('operator.kecamatan.semua') }}"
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
            @php
                $sumber = $usulan->sumber_usulan instanceof \App\Enums\SumberUsulan ? $usulan->sumber_usulan->value : $usulan->sumber_usulan;
                if ($sumber === 'WARGA') {
                    $pembuat = ($usulan->warga?->name ?? 'Anonim') . ' (Warga)';
                } elseif ($sumber === 'KECAMATAN') {
                    $pembuat = ($usulan->contact_person ?? 'Operator') . ' (Operator ' . label_wilayah() . ' ' . $usulan->wilayah?->nama . ')';
                } elseif ($sumber === 'KELURAHAN') {
                    $pembuat = ($usulan->contact_person ?? 'Operator') . ' (Operator ' . label_kelurahan() . ' ' . $usulan->wilayah?->nama . ')';
                } elseif ($sumber === 'POKIR') {
                    $pembuat = ($usulan->contact_person ?? 'Anggota DPRD') . ' (Pokir DPRD)';
                } else {
                    $pembuat = ($usulan->contact_person ?? 'Sistem');
                }
            @endphp
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                {{ $usulan->created_at->translatedFormat('d M Y, H:i') }} · Oleh: {{ $pembuat }}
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
                            src="{{ route('operator.kecamatan.usulan.map', $usulan->id) }}" 
                            width="100%" 
                            height="200" 
                            style="border:0; border-radius: 0.5rem;" 
                            allowfullscreen="" 
                            loading="lazy">
                        </iframe>
                    </div>
                @endif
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
                                    
                                    {{-- ✅ Info SKPD Tujuan --}}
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
                                        
                                        {{-- ✅ Catatan Pengembalian --}}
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

        {{-- ============ KOLOM KANAN (AKSI & INFO) ============ --}}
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

            {{-- ✅ PERINGATAN & TARIK DARI KELURAHAN (Dipindah ke sini) --}}
            @if ($canTarik)
                <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
                    <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200 mb-1 flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i>
                        Usulan diputuskan {{ label_kelurahan_lower() }}
                    </h3>
                    <p class="text-xs text-amber-700 dark:text-amber-300 mb-3">
                        Status: <strong>{{ $usulan->status->label() }}</strong>. Jika keputusan {{ label_kelurahan_lower() }} tidak tepat, tarik usulan ke {{ label_wilayah_lower() }}.
                    </p>
                    
                    <details class="group">
                        <summary class="cursor-pointer text-xs font-bold text-amber-700 dark:text-amber-300 hover:text-amber-900 dark:hover:text-amber-100 inline-flex items-center gap-1">
                            <i data-lucide="arrow-down-to-line" class="w-3.5 h-3.5 transition-transform group-open:rotate-180"></i>
                            Tarik dari {{ label_kelurahan() }}
                        </summary>
                        <form method="POST" action="{{ route('operator.kecamatan.tarik', $usulan->id) }}" class="mt-3 space-y-2">
                            @csrf
                            <textarea name="alasan" rows="2" required maxlength="500"
                                      class="w-full rounded-lg border border-amber-300 dark:border-amber-500/30 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100 dark:focus:ring-amber-500/20"
                                      placeholder="Jelaskan alasan penarikan...">{{ old('alasan') }}</textarea>
                            <button type="submit" class="w-full px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg transition">
                                Tarik Sekarang
                            </button>
                        </form>
                    </details>
                </div>
            @endif

            {{-- AKSI UTAMA (ACCORDION) --}}
            @if ($canProcess)
                {{-- Form Putuskan --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details open>
                        <summary class="cursor-pointer text-sm font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 flex items-center gap-2 mb-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                            Putuskan Kewenangan
                        </summary>
                        <form method="POST" action="{{ route('operator.kecamatan.putuskan', $usulan->id) }}" id="formPutuskan"
                                x-data="keputusanForm({{ json_encode($kriteriaByItem) }}, '{{ old('id_item_kamus', $usulan->id_item_kamus) }}')"
                                class="mt-3 space-y-3">
                            @csrf
                            
                            <input type="hidden" name="mode" x-model="mode">
                            <input type="hidden" name="id_kriteria" x-model="selectedKriteria">

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Kategori & Item <span class="text-red-500">*</span>
                                </label>
                                <select name="id_item_kamus" id="selectItem" required
                                        x-model="selectedItem" x-on:change="handleItemChange()"
                                        data-searchable-select data-allow-empty="false" data-placeholder="Cari kategori atau item..." class="w-full">
                                    <option value=""></option>
                                    @foreach ($allItems->groupBy(fn ($i) => $i->kategori?->nama_kategori ?? 'Lainnya') as $kategori => $items)
                                        <optgroup label="{{ $kategori }}">
                                            @foreach ($items as $item)
                                                <option value="{{ $item->id }}">
                                                    {{ $item->nama_item }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Rekomendasi Otomatis --}}
                            <div x-show="mode === 'kriteria'" x-transition>
                                <template x-if="recommendation">
                                    <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-3">
                                        <div class="flex items-start gap-2">
                                            <i data-lucide="sparkles" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                                            <div>
                                                <p class="text-xs text-emerald-700 dark:text-emerald-400 font-medium">Sistem merekomendasikan:</p>
                                                <h4 class="text-sm font-bold text-emerald-900 dark:text-white" x-text="recommendation.text"></h4>
                                                <p class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-1" x-text="recommendation.subtext"></p>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="!recommendation">
                                    <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-2 text-xs text-amber-700 dark:text-amber-400 flex items-center gap-2">
                                        <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                                        Kriteria tidak tersedia. Gunakan Override Manual.
                                    </div>
                                </template>
                            </div>

                            {{-- Toggle Manual --}}
                            <div class="text-center">
                                <button type="button" x-on:click="toggleMode()" 
                                        class="text-[10px] font-semibold text-primary-600 hover:text-primary-800 dark:text-primary-400 dark:hover:text-primary-300 underline underline-offset-2 transition">
                                    <span x-text="mode === 'kriteria' ? 'Ganti ke Keputusan Manual' : 'Kembali gunakan Rekomendasi Sistem'"></span>
                                </button>
                            </div>

                            {{-- Form Manual --}}
                            <div x-show="mode === 'manual'" x-transition class="space-y-2 bg-slate-50 dark:bg-white/5 p-2 rounded-lg border border-slate-200 dark:border-white/10">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                        Kewenangan <span class="text-red-500">*</span>
                                    </label>
                                    <select name="kewenangan_manual" id="selectKewenangan" onchange="toggleSkpd()"
                                            class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-[#16171C] text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20">
                                        <option value="">— Pilih —</option>
                                        <option value="KECAMATAN"> {{ label_wilayah() }}</option>
                                        <option value="SKPD"> SKPD</option>
                                        <option value="KOTA"> {{ label_wilayah_induk() }}</option>
                                    </select>
                                </div>
                                <div id="wrapSkpd" style="display:none;">
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                        SKPD Tujuan <span class="text-red-500">*</span>
                                    </label>
                                    <select name="id_skpd_manual" id="selectSkpd" data-searchable-select data-allow-empty="true" data-placeholder="Cari SKPD..." class="w-full">
                                        <option value=""></option>
                                        @foreach ($allSkpd as $s)
                                            <option value="{{ $s->id }}">{{ $s->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                        Alasan Override <span class="text-red-500">*</span>
                                    </label>
                                    <textarea name="alasan_override" rows="2" maxlength="500"
                                                class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-[#16171C] text-sm px-3 py-2 text-slate-900 dark:text-white"
                                                placeholder="Alasan override...">{{ old('alasan_override') }}</textarea>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Catatan (opsional)</label>
                                <textarea name="catatan" rows="2" maxlength="500"
                                            class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500"
                                            placeholder="Catatan verifikasi...">{{ old('catatan') }}</textarea>
                            </div>

                            <button type="submit" class="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2.5 transition">
                                Putuskan & Proses
                            </button>
                        </form>
                    </details>
                </div>

                {{-- Form Kembalikan ke Kelurahan --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details>
                        <summary class="cursor-pointer text-sm font-semibold text-amber-600 dark:text-amber-400 hover:text-amber-700 flex items-center gap-2">
                            <i data-lucide="undo-2" class="w-4 h-4"></i>
                            Kembalikan ke {{ label_kelurahan() }}
                        </summary>
                        <form method="POST" action="{{ route('operator.kecamatan.kembalikan-kelurahan', $usulan->id) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Catatan Perbaikan <span class="text-red-500">*</span>
                                </label>
                                <textarea name="catatan_pengembalian" required minlength="10" maxlength="1000" rows="3"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500"
                                          placeholder="Jelaskan apa yang harus diperbaiki oleh {{ label_kelurahan() }}..."></textarea>
                            </div>
                            <p class="text-[10px] text-amber-600 dark:text-amber-400">
                                ⚠ Usulan akan dikembalikan ke {{ label_kelurahan() }}. SLA {{ label_kelurahan() }} akan berjalan kembali.
                            </p>
                            <button type="submit"
                                    class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2.5 transition">
                                    Kirim ke {{ label_kelurahan() }}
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
            @elseif ($bisaUbahKeputusan ?? false)
                {{-- ✅ TOMBOL UBAH KEPUTUSAN (Berdasarkan Sumber Usulan) --}}
                @if ($usulan->sumber_usulan === \App\Enums\SumberUsulan::WARGA)
                    {{-- Usulan Warga: Form standar --}}
                    <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
                        <h3 class="text-sm font-bold text-amber-800 dark:text-amber-300 mb-2 flex items-center gap-2">
                            <i data-lucide="pencil-line" class="w-4 h-4"></i> Ubah Keputusan
                        </h3>
                        <p class="text-xs text-amber-700 dark:text-amber-400 mb-3">
                            Jika Anda salah memilih kewenangan, Anda dapat mengembalikan usulan ke antrean.
                        </p>
                        <form method="POST" action="{{ route('operator.kecamatan.ubah-keputusan', $usulan->id) }}">
                            @csrf
                            <button type="submit" onclick="return confirm('Kembalikan keputusan? Usulan akan masuk kembali ke antrean verifikasi.')"
                                    class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2 transition">
                                Ubah Keputusan Sekarang
                            </button>
                        </form>
                    </div>
                @else
                    {{-- Usulan Inisiatif / Pokir: Desain disamakan dengan Kelurahan --}}
                    <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
                        <h3 class="text-sm font-bold text-amber-800 dark:text-amber-300 mb-2 flex items-center gap-2">
                            <i data-lucide="pencil-line" class="w-4 h-4"></i> Edit Usulan
                        </h3>
                        <p class="text-xs text-amber-700 dark:text-amber-400 mb-3">
                            Perbaiki data permasalahan, item kamus, atau titik lokasi peta jika ada kesalahan input.
                        </p>
                        <a href="{{ route('operator.kecamatan.semua', ['edit' => $usulan->id]) }}" 
                           class="w-full flex items-center justify-center rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2 transition">
                            Edit via Wizard
                        </a>
                    </div>
                @endif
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
        // Inisialisasi Tom Select
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
                if (el.tomselect) return;
                new TomSelect(el, {
                    placeholder: el.dataset.placeholder || 'Cari...',
                    allowEmptyOption: el.dataset.allowEmpty === 'true',
                    maxOptions: null,
                    searchField: ['text', 'optgroup'],
                    sortField: [{ field: 'optgroup', direction: 'asc' }, { field: '$order' }],
                    onChange: function(value) { el.dispatchEvent(new Event('change', { bubbles: true })); },
                    render: {
                        option: function(data, escape) { return '<div class="py-0.5">' + escape(data.text) + '</div>'; }
                    },
                });
            });
        });

        // Logika Alpine Progressive Disclosure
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

                    // Filter kriteria yang valid untuk Kecamatan (KECAMATAN, SKPD, KOTA)
                    const kriteriaList = kriteriaByItem[itemId];
                    const validKriteria = kriteriaList.filter(k => ['KECAMATAN', 'SKPD', 'KOTA'].includes(k.kewenangan_hasil));
                    
                    if (validKriteria.length === 0) {
                        this.mode = 'manual';
                        return;
                    }

                    const defaultKriteria = validKriteria.find(k => k.is_default) || validKriteria[0];

                    this.selectedKriteria = defaultKriteria.id;
                    this.mode = 'kriteria';

                    let kewenangan = defaultKriteria.kewenangan_hasil;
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
                        if (!this.selectedKriteria) {
                            alert('Tidak ada kriteria otomatis untuk item ini. Silakan tetap gunakan form manual.');
                            return;
                        }
                        this.mode = 'kriteria';
                    }
                }
            }));
        });

        function toggleSkpd() {
            const val = document.getElementById('selectKewenangan')?.value;
            const wrap = document.getElementById('wrapSkpd');
            if (wrap) wrap.style.display = val === 'SKPD' ? '' : 'none';
        }
    </script>
    @endpush
</x-layouts.operator>