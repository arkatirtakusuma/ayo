<x-layouts.operator title="Peta Sebaran Usulan — AYO" active-menu="peta">
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            .ts-wrapper { width: 100% !important; }
            .ts-wrapper .ts-control { padding: 8px 12px; border-radius: 8px; border-color: #cbd5e1; font-size: 13px; min-height: 42px;}
            .ts-wrapper.multi .ts-control > div { background: #2563eb !important; color: white !important; border: none !important; }
            .dark .ts-wrapper .ts-control { background-color: #0F1014; border-color: rgba(255,255,255,0.1); color: white; }
            html.dark .ts-dropdown { background-color: #16171C; border-color: rgba(255,255,255,0.1); color: white; box-shadow: 0 10px 25px rgba(0,0,0,0.5); z-index: 99999; }
            html.dark .ts-dropdown .option { color: #cbd5e1; }
            html.dark .ts-dropdown .option:hover, html.dark .ts-dropdown .active { background-color: rgba(59,130,246,0.15); color: white; }
            .ts-dropdown { z-index: 99999; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
            .filter-panel::-webkit-scrollbar { width: 6px; }
            .filter-panel::-webkit-scrollbar-track { background: transparent; }
            .filter-panel::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
            .dark .filter-panel::-webkit-scrollbar-thumb { background: #334155; }
        </style>
    @endpush

    {{-- LAYOUT KIRI-KANAN (FIXED HEIGHT & SCROLL) --}}
    <div class="flex flex-col lg:flex-row gap-4" style="height: calc(100vh - 120px); min-height: 500px;">

        {{-- KOLOM KIRI: Judul & Filter (Bisa di-scroll) --}}
        <div class="w-full lg:w-80 shrink-0 flex flex-col gap-4 filter-panel overflow-y-auto pr-2">
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl p-5">
                <h1 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-1">
                    <i data-lucide="map" class="w-5 h-5 text-primary-600"></i>
                    Peta Sebaran
                </h1>
                <p class="text-xs text-slate-500 leading-relaxed mb-5">Visualisasi geospasial usulan warga berdasarkan wilayah Anda.</p>

                <div class="space-y-4">
                    {{-- Filter Tahun --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Tahun Siklus</label>
                        <select id="filter-tahun" class="w-full">
                            @foreach($tahunTersedia as $th)
                                <option value="{{ $th }}" {{ $th == $tahunAktif ? 'selected' : '' }}>{{ $th }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kelurahan (HANYA UNTUK KECAMATAN) --}}
                    @if($role === 'OP_KECAMATAN')
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">{{ label_kelurahan() }}</label>
                            <select id="filter-kelurahan" data-allow-empty="true" data-placeholder="Semua {{ label_kelurahan() }}" class="w-full">
                                <option value="">Semua {{ label_kelurahan() }}</option>
                                @foreach($kelurahans as $kel)
                                    <option value="{{ $kel->id }}">{{ $kel->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- Filter Kampung (SEMUA ROLE) --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">{{ label_kampung() }}</label>
                        <select id="filter-kampung" class="w-full" {{ $role === 'OP_KELURAHAN' ? '' : 'disabled' }}>
                            @if($role === 'OP_KECAMATAN')
                                <option value="">Pilih {{ label_kelurahan() }} Dulu</option>
                            @endif
                        </select>
                    </div>

                    {{-- Filter Status Usulan --}}
                    @if(in_array($role, ['OP_KELURAHAN', 'OP_KECAMATAN']))
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Status Usulan</label>
                            <select id="filter-status" data-allow-empty="true" data-placeholder="Semua Status" class="w-full">
                                <option value="">Semua Status</option>
                                @if($role === 'OP_KELURAHAN')
                                    <optgroup label="Belum Diproses">
                                        <option value="USULAN_BARU">Usulan Baru</option>
                                        <option value="DIVERIFIKASI">Diverifikasi {{ label_kelurahan() }}</option>
                                    </optgroup>
                                    <optgroup label="Diteruskan / Selesai">
                                        <option value="DITERUSKAN_KE_KECAMATAN">Diteruskan ke {{ label_wilayah() }}</option>
                                        <option value="KEWENANGAN_KELURAHAN">Kewenangan {{ label_kelurahan() }}</option>
                                        <option value="DITERUSKAN_KE_SKPD">Diteruskan ke SKPD</option>
                                        <option value="SELESAI">Selesai</option>
                                    </optgroup>
                                    <optgroup label="Ditolak / Dikembalikan">
                                        <option value="DIKEMBALIKAN_KE_KELURAHAN">Dikembalikan ke {{ label_kelurahan() }}</option>
                                        <option value="DIKEMBALIKAN_KE_WARGA">Dikembalikan ke Warga</option>
                                        <option value="DITOLAK_KELURAHAN">Ditolak {{ label_kelurahan() }}</option>
                                        <option value="DITOLAK_KECAMATAN">Ditolak {{ label_wilayah() }}</option>
                                    </optgroup>
                                @else
                                    <optgroup label="Belum Diproses">
                                        <option value="DITERUSKAN_KE_KECAMATAN">Diteruskan dari {{ label_kelurahan() }}</option>
                                        <option value="DIKEMBALIKAN_KE_KECAMATAN">Dikembalikan SKPD</option>
                                    </optgroup>
                                    <optgroup label="Diteruskan / Selesai">
                                        <option value="DITERUSKAN_KE_SKPD">Diteruskan ke SKPD</option>
                                        <option value="KEWENANGAN_KECAMATAN">Kewenangan {{ label_wilayah() }}</option>
                                        <option value="SELESAI">Selesai</option>
                                    </optgroup>
                                    <optgroup label="Ditolak">
                                        <option value="DITOLAK_KECAMATAN">Ditolak {{ label_wilayah() }}</option>
                                        <option value="DITOLAK_SKPD">Ditolak SKPD</option>
                                    </optgroup>
                                @endif
                            </select>
                        </div>
                    @endif

                    {{-- Filter Status Tanggapan (Khusus SKPD) --}}
                    @if($role === 'OP_SKPD')
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Status Tanggapan</label>
                            <select id="filter-status-tanggapan" class="w-full">
                                <option value="">Semua Status</option>
                                <option value="MENUNGGU">Menunggu Tanggapan</option>
                                <option value="DITINDAKLANJUTI">Ditindaklanjuti</option>
                                <option value="DITANGGAPI">Ditanggapi (Belum Tindak)</option>
                                <option value="DITOLAK">Ditolak</option>
                                <option value="DIKEMBALIKAN">Dikembalikan</option>
                                <option value="LEWAT_SLA">Lewat SLA</option>
                            </select>
                        </div>
                    @endif

                    {{-- Filter Kategori (MULTIPLE) --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Kategori</label>
                        <select id="filter-kategori" data-placeholder="Semua kategori..." class="w-full"></select>
                    </div>

                    {{-- Filter Mode Tampilan --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Mode Tampilan</label>
                        <select id="filter-view-mode" class="w-full">
                            <option value="marker">Titik Usulan (Klaster)</option>
                            <option value="marker_individual">Titik Individu (Tanpa Klaster)</option>
                            <option value="heatmap">Titik Panas (Heatmap)</option>
                            <option value="choropleth">Pewarnaan Wilayah (Kelurahan)</option>
                            <option value="choropleth_kampung">Pewarnaan Wilayah (Kampung)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: Peta (Mengisi sisa ruang) --}}
        <div class="flex-1 bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 overflow-hidden relative" style="min-height: 400px;">
            @php
                $iframeParams = http_build_query([
                    'geo_kam' => $urlGeoKampung,
                    'geo_kel' => $urlGeoKelurahan,
                    'geo_kec' => $urlGeoKecamatan,
                    'f_kam'   => $filterKampung ?? '',
                    'f_kel'   => $filterKelurahan ?? '',
                    'f_kec'   => $filterKecamatan ?? '',
                    'kel'     => implode('|', $allowedKelurahanNames ?? []),
                    'role'    => $role, // ✅ Pastikan ini ada
                ]);
            @endphp
            <iframe id="map-iframe"
                    src="{{ route('operator.peta-usulan.iframe') }}?{{ $iframeParams }}"
                    style="width: 100%; height: 100%; border: none; display: block;"
                    allow="geolocation">
            </iframe>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        const ALL_CATEGORIES = @json($kategoris);
        const KELURAHAN_DATA = @json($kelurahans);
        const KAMPUNG_DATA = @json($kampungs ?? []);
        const USER_ROLE = '{{ $role }}';

        let tsTahun, tsKelurahan, tsKampung, tsKategori, tsStatus, tsStatusTanggapan, tsViewMode;

        document.addEventListener('DOMContentLoaded', function () {
            
            // 1. Inisialisasi TomSelect untuk filter standar
            tsTahun = new TomSelect("#filter-tahun", { create: false, onChange: function(val) { populateKategori(val); applyServerFilter(); } });
            tsViewMode = new TomSelect("#filter-view-mode", { create: false, onChange: applyServerFilter });
            
            if (document.getElementById('filter-status')) {
                tsStatus = new TomSelect("#filter-status", { create: false, onChange: applyServerFilter });
            }
            if (document.getElementById('filter-status-tanggapan')) {
                tsStatusTanggapan = new TomSelect("#filter-status-tanggapan", { create: false, onChange: applyServerFilter });
            }

            // 2. Inisialisasi Cascading Kelurahan & Kampung
            if (document.getElementById('filter-kelurahan')) {
                tsKelurahan = new TomSelect("#filter-kelurahan", { create: false, onChange: handleKelurahanChange });
            }
            
            if (document.getElementById('filter-kampung')) {
                tsKampung = new TomSelect("#filter-kampung", { create: false, onChange: applyServerFilter });
                
                // ✅ FIX UTAMA: Jika Role adalah Kelurahan, langsung isi semua kampungnya
                if (USER_ROLE === 'OP_KELURAHAN') {
                    tsKampung.clearOptions();
                    tsKampung.addOption({ value: '', text: 'Semua Kampung' });
                    KAMPUNG_DATA.forEach(k => tsKampung.addOption({value: k.id, text: k.nama}));
                    tsKampung.enable();
                }
            }

            // 3. Inisialisasi Kategori (Multiple Select)
            tsKategori = new TomSelect("#filter-kategori", {
                create: false, maxItems: 1, // ✅ Hanya boleh pilih 1
                sortField: { field: "text", direction: "asc" },
                placeholder: 'Cari kategori...', dropdownParent: 'body',
                onChange: function () { applyServerFilter(); }
            });

            // 4. Logika Grouping Kategori & Sinkronisasi Tahun
            const kategoriMap = {};
            ALL_CATEGORIES.forEach(k => {
                if (!kategoriMap[k.nama_kategori]) kategoriMap[k.nama_kategori] = [];
                kategoriMap[k.nama_kategori].push({ id: k.id, tahun: k.tahun_kamus });
            });

            window.populateKategori = function(tahunDipilih) {
                const currentVal = tsKategori.getValue();
                tsKategori.clearOptions();
                tsKategori.clear();
                
                Object.keys(kategoriMap).forEach(nama => {
                    const items = kategoriMap[nama];
                    const matching = items.filter(i => String(i.tahun) === String(tahunDipilih));
                    if (matching.length > 0) {
                        tsKategori.addOption({
                            value: matching[0].id, 
                            text: nama,
                            all_ids: matching.map(i => i.id)
                        });
                    }
                });
                
                // Tambahkan opsi Tanpa Kategori
                tsKategori.addOption({ value: '__EMPTY__', text: 'Tanpa Kategori' });
                
                if (currentVal && tsKategori.options[currentVal]) tsKategori.setValue(currentVal);
            };

            // Panggil fungsi populate awal
            populateKategori(tsTahun.getValue());
            
            // ✅ Panggil filter agar saat load pertama langsung terfilter
            setTimeout(() => {
                applyServerFilter();
            }, 500); 
        });

        // Fungsi Cascading Kelurahan ke Kampung
        function handleKelurahanChange(kelurahanId) {
            if (!tsKampung) return;
            tsKampung.clearOptions();
            tsKampung.clear();
            
            if (!kelurahanId) {
                tsKampung.clearOptions();
                tsKampung.addOption({ value: '', text: 'Pilih Kelurahan Dulu' });
                tsKampung.disable();
                applyServerFilter();
                return;
            }

            tsKampung.enable();
            const filteredKampung = KAMPUNG_DATA.filter(k => k.id_induk == kelurahanId);
            filteredKampung.forEach(k => tsKampung.addOption({value: k.id, text: k.nama}));
            tsKampung.refreshOptions();
            applyServerFilter();
        }

        // Fungsi Kirim Filter ke Iframe
        function applyServerFilter() {
            const params = {};

            const tahun = tsTahun ? tsTahun.getValue() : '';
            if (tahun) params.tahun = tahun;

            const kel = tsKelurahan ? tsKelurahan.getValue() : '';
            if (kel) params.kelurahan = kel;

            const kamp = tsKampung ? tsKampung.getValue() : '';
            if (kamp) params.kampung = kamp;

            const status = tsStatus ? tsStatus.getValue() : '';
            if (status) params.status = status;

            const statusTanggapan = tsStatusTanggapan ? tsStatusTanggapan.getValue() : '';
            if (statusTanggapan) params.status_tanggapan = statusTanggapan;

                        // Handle Kategori (Single Select)
            const kategori = tsKategori ? tsKategori.getValue() : '';
            if (kategori) {
                let allIds = [];
                if (kategori === '__EMPTY__') {
                    allIds.push('__EMPTY__');
                } else {
                    const opt = tsKategori.options[kategori];
                    if (opt && opt.all_ids) {
                        allIds = allIds.concat(opt.all_ids); // Masukkan semua ID yang namanya sama
                    } else {
                        allIds.push(kategori);
                    }
                }
                params.kategori = allIds;
            }

            const viewMode = tsViewMode ? tsViewMode.getValue() : '';
            if (viewMode) params.viewMode = viewMode;

            const iframe = document.getElementById('map-iframe');
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.postMessage({ type: 'filter', params: params }, '*');
            }
        }
    </script>
    @endpush
</x-layouts.operator>