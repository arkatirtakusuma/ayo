<x-layouts.operator title="Detail Rekap Kota — AYO" activeMenu="rekap-kota">
    
    @push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #map-detail { height: 250px; width: 100%; z-index: 1; border-radius: 0.5rem; }
        /* ✅ FIX KONFLIK TAILWIND & LEAFLET */
        .leaflet-container img {
            max-width: none !important;
            max-height: none !important;
        }
    </style>
    @endpush

    <div class="max-w-5xl mx-auto space-y-4">

        {{-- Back Link --}}
        <a href="{{ route('operator.bappeda.rekap-kota', ['status' => 'semua']) }}"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-primary-600 transition mb-4">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Rekap Kota
        </a>

        {{-- Header --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm">
            <div class="flex items-start justify-between gap-4 flex-wrap">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight font-mono">
                        {{ $rekap->kode_ayo_snapshot }}
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        Masuk Rekap: {{ $rekap->ditandai_pada ? $rekap->ditandai_pada->format('d M Y, H:i') : '-' }} ·
                        SKPD Asal: {{ $rekap->skpdAsal?->nama ?? '-' }}
                    </p>
                </div>
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold bg-primary-100 text-primary-800 dark:bg-primary-500/20 dark:text-primary-300 uppercase">
                    {{ str_replace('_', ' ', $rekap->status->value) }}
                </span>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-4">
            
            {{-- Kolom Kiri: Detail Usulan --}}
            <div class="lg:col-span-2 space-y-4">
                
                {{-- Permasalahan --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Permasalahan Warga</h2>
                    <p class="text-sm text-slate-900 dark:text-slate-100 leading-relaxed">"{{ $rekap->usulan->permasalahan }}"</p>

                    @if ($rekap->usulan->manfaat)
                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                            <h3 class="text-xs font-semibold text-slate-500 mb-1">Manfaat</h3>
                            <p class="text-sm text-slate-700 dark:text-slate-300">{{ $rekap->usulan->manfaat }}</p>
                        </div>
                    @endif

                    @if ($rekap->usulan->uraian_kelompok_sasaran)
                        <div class="mt-3">
                            <h3 class="text-xs font-semibold text-slate-500 mb-1">Kelompok Sasaran</h3>
                            <p class="text-sm text-slate-700 dark:text-slate-300">{{ $rekap->usulan->uraian_kelompok_sasaran }}</p>
                        </div>
                    @endif
                </div>

                {{-- ✅ PETA LOKASI (Iframe Isolation) --}}
                @if (!empty($lokasiWkt))
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Titik Koordinat Peta</h2>
                        <iframe src="{{ route('rekap-kota.detail-iframe', $rekap->id) }}" 
                                style="width: 100%; height: 250px; border: none; border-radius: 0.5rem;" 
                                title="Peta Lokasi Usulan">
                        </iframe>
                    </div>
                @endif

                {{-- Lokasi Teks --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Lokasi Pekerjaan</h2>
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-primary-50 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="map-pin" class="w-4 h-4 text-primary-600"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-slate-900 dark:text-slate-100">{{ $rekap->usulan->lokasi_pekerjaan_teks ?? '—' }}</p>
                            @if ($rekap->usulan->contact_person || $rekap->usulan->contact_hp)
                                <p class="text-xs text-slate-500 mt-1">
                                    Kontak: {{ $rekap->usulan->contact_person ?? '—' }} · {{ $rekap->usulan->contact_hp ?? '—' }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Bukti Dukung --}}
                @php
                    $allBukti = $rekap->usulan->penerusanSkpd->flatMap->buktiDukung;
                @endphp

                @if ($allBukti->isNotEmpty())
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Bukti Dukung</h2>
                        <div class="space-y-2">
                            @foreach ($allBukti as $b)
                                <div class="p-3 rounded-lg border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="text-sm font-semibold text-slate-900 dark:text-white">Versi {{ $b->versi }} · {{ $b->jenis_file }}</div>
                                        <div class="text-xs text-slate-500">{{ $b->keterangan ?? 'Tanpa keterangan' }}</div>
                                    </div>
                                    <a href="{{ asset('storage/' . $b->path) }}" target="_blank" class="inline-flex items-center gap-1 text-xs text-primary-600 hover:underline">
                                        Lihat File <i data-lucide="external-link" class="w-3 h-3"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
                
                {{-- Riwayat Status --}}
                @if ($rekap->usulan->riwayatStatus->isNotEmpty())
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Riwayat Status Usulan</h2>
                        <div class="space-y-3">
                            @foreach ($rekap->usulan->riwayatStatus()->orderByDesc('waktu')->get() as $r)
                                <div class="flex gap-3 text-sm">
                                    <div class="w-2 h-2 rounded-full bg-primary-500 mt-1.5 flex-shrink-0"></div>
                                    <div class="flex-1">
                                        <p class="font-semibold text-slate-900 dark:text-slate-100">{{ \App\Enums\StatusUsulan::from($r->status_baru)->label() }}</p>
                                        @if ($r->catatan)
                                            <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">{{ $r->catatan }}</p>
                                        @endif
                                        <p class="text-[10px] text-slate-400 mt-0.5">{{ $r->waktu->translatedFormat('d M Y, H:i') }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Kolom Kanan: Info Ringkas --}}
            <div class="lg:col-span-1 space-y-4">
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-4 shadow-sm">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Informasi Pengusul & Kamus</h2>
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-slate-500 text-xs">Warga Pengusul</dt>
                            <dd class="text-slate-900 dark:text-white font-medium">{{ $rekap->usulan->warga?->name ?? 'Anonim' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 text-xs">Asal Wilayah</dt>
                            <dd class="text-slate-900 dark:text-white">{{ $rekap->usulan->wilayah?->nama ?? '-' }} ({{ $rekap->usulan->wilayah?->induk?->nama ?? '-' }})</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 text-xs">Kategori Kamus</dt>
                            <dd class="text-slate-900 dark:text-white">{{ $rekap->usulan->itemKamus?->kategori?->nama_kategori ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 text-xs">Item Kamus Dipilih</dt>
                            <dd class="text-slate-900 dark:text-white font-medium">{{ $rekap->usulan->hasSnapshot() ? $rekap->usulan->nama_item_snapshot : ($rekap->usulan->itemKamus?->nama_item ?? '-') }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- ✅ PANEL KEMBALIKAN KE WILAYAH --}}
                @if(in_array($rekap->status->value, ['BARU', 'DIBAHAS']))
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-4 shadow-sm">
                    <details>
                        <summary class="cursor-pointer text-sm font-semibold text-amber-600 dark:text-amber-400 hover:text-amber-700 flex items-center gap-2">
                            <i data-lucide="undo-2" class="w-4 h-4"></i>
                            Kembalikan Usulan (Salah Rute)
                        </summary>
                        <form method="POST" action="{{ route('rekap-kota.kembalikan', $rekap->id) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Kembalikan Ke <span class="text-red-500">*</span>
                                </label>
                                <select name="target" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">
                                    <option value="">— Pilih —</option>
                                    <option value="KELURAHAN">{{ label_kelurahan() }}</option>
                                    <option value="KECAMATAN">{{ label_wilayah() }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Alasan <span class="text-red-500">*</span>
                                </label>
                                <textarea name="alasan" rows="2" required minlength="5" maxlength="500"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white"
                                          placeholder="Contoh: Ini kewenangan kelurahan, bukan kota."></textarea>
                            </div>
                            <p class="text-[10px] text-amber-600 dark:text-amber-400">
                                ⚠ Usulan akan dihapus dari Rekap Kota dan dikembalikan ke antrean wilayah.
                            </p>
                            <button type="submit"
                                    class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2 transition">
                                Kembalikan Usulan
                            </button>
                        </form>
                    </details>
                </div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @if(!empty($lokasiWkt))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Ekstrak angka dari string "POINT(lng lat)"
            const wkt = "{{ $lokasiWkt }}";
            const coords = wkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
            
            if (coords && coords.length === 3) {
                const lng = parseFloat(coords[1]);
                const lat = parseFloat(coords[2]);

                // Inisialisasi Peta
                const map = L.map('map-detail').setView([lat, lng], 16);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(map);

                // Marker
                const customIcon = L.divIcon({
                    className: 'custom-pin',
                    html: "<div style='background-color:#2563EB; width:16px; height:16px; border-radius:50%; border:3px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.4);'></div>",
                    iconSize: [16, 16],
                    iconAnchor: [8, 8]
                });

                L.marker([lat, lng], { icon: customIcon }).addTo(map);
                
                // Fix untuk masalah ukuran render peta
                setTimeout(() => { map.invalidateSize(); }, 200);
            }
        });
    </script>
    @endif
    @endpush
</x-layouts.operator>