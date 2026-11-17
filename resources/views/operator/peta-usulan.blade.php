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
            .ts-wrapper.single .ts-control { flex-wrap: nowrap !important; overflow: hidden !important; white-space: nowrap !important; display: flex !important; align-items: center !important; }
            .ts-wrapper.single .ts-control .item { overflow: hidden !important; text-overflow: ellipsis !important; white-space: nowrap !important; max-width: calc(100% - 20px) !important; display: block !important; }
        </style>
    @endpush

    {{-- LAYOUT KIRI-KANAN --}}
    <div class="flex flex-col lg:flex-row gap-4" style="min-height: calc(100vh - 110px);">

        {{-- KOLOM KIRI: Judul & Filter --}}
        <div class="w-full lg:w-80 shrink-0 flex flex-col gap-4">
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
                        <select id="filter-tahun" data-searchable-select data-placeholder="Pilih Tahun..." class="w-full">
                            @foreach($tahunTersedia as $th)
                                <option value="{{ $th }}" {{ $th == $tahunAktif ? 'selected' : '' }}>{{ $th }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kelurahan (Khusus Kecamatan) --}}
                    @if($role === 'OP_KECAMATAN')
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">{{ label_kelurahan() }}</label>
                            <select id="filter-kelurahan" data-searchable-select data-allow-empty="false" data-placeholder="Semua {{ label_kelurahan() }}" class="w-full">
                                <option value="">Semua {{ label_kelurahan() }}</option>
                                @foreach($kelurahans as $kel)
                                    <option value="{{ $kel->id }}">{{ $kel->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- Filter Status Usulan (Kelurahan & Kecamatan) --}}
                    @if(in_array($role, ['OP_KELURAHAN', 'OP_KECAMATAN']))
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Status Usulan</label>
                            <select id="filter-status" data-searchable-select data-allow-empty="false" data-placeholder="Semua Status" class="w-full">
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
                            <select id="filter-status-tanggapan" data-searchable-select data-allow-empty="false" data-placeholder="Semua Status" class="w-full">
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

                    {{-- Filter Kategori --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Kategori</label>
                        <select id="filter-kategori" multiple data-placeholder="Semua kategori..." class="w-full"></select>
                    </div>

                    {{-- ✅ BARU: Filter Mode Tampilan --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Mode Tampilan</label>
                        <select id="filter-view-mode" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:border-primary-500 outline-none h-[42px]">
                            <option value="marker">Titik Usulan (Marker)</option>
                            <option value="heatmap">Titik Panas (Heatmap)</option>
                            <option value="choropleth">Pewarnaan Wilayah</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: Peta --}}
        <div class="flex-1 bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 overflow-hidden relative" style="min-height: 500px;">
            @php
                $iframeParams = http_build_query([
                    'geo_kam' => $urlGeoKampung,
                    'geo_kel' => $urlGeoKelurahan,
                    'geo_kec' => $urlGeoKecamatan,
                    'f_kam'   => $filterKampung ?? '',
                    'f_kel'   => $filterKelurahan ?? '',
                    'f_kec'   => $filterKecamatan ?? '',
                    'kel'     => implode('|', $allowedKelurahanNames ?? []),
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
        let tsKategori = null;

        document.addEventListener('DOMContentLoaded', function () {
            tsKategori = new TomSelect("#filter-kategori", {
                plugins: ['remove_button'],
                create: false,
                maxItems: null,
                sortField: { field: "text", direction: "asc" },
                placeholder: 'Cari & pilih kategori...',
                dropdownParent: 'body',
                onChange: function () { applyServerFilter(); }
            });

            ALL_CATEGORIES.forEach(cat => tsKategori.addOption({ value: cat.nama_kategori, text: cat.nama_kategori }));
            tsKategori.addOption({ value: '__EMPTY__', text: 'Tanpa Kategori' });

            setTimeout(() => {
                // ✅ Tambahkan 'filter-view-mode' ke dalam list listener
                ['filter-tahun', 'filter-kelurahan', 'filter-status', 'filter-status-tanggapan', 'filter-view-mode'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.addEventListener('change', applyServerFilter);
                });
            }, 150);
        });

        function applyServerFilter() {
            const params = {};

            const tahun = document.getElementById('filter-tahun')?.value;
            if (tahun) params.tahun = tahun;

            const kel = document.getElementById('filter-kelurahan')?.value;
            if (kel) params.kelurahan = kel;

            const status = document.getElementById('filter-status')?.value;
            if (status) params.status = status;

            const statusTanggapan = document.getElementById('filter-status-tanggapan')?.value;
            if (statusTanggapan) params.status_tanggapan = statusTanggapan;

            const kategori = tsKategori ? tsKategori.getValue() : [];
            if (kategori.length) params.kategori = kategori;

            // ✅ Kirim viewMode ke iframe
            const viewMode = document.getElementById('filter-view-mode')?.value;
            if (viewMode) params.viewMode = viewMode;

            const iframe = document.getElementById('map-iframe');
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.postMessage({ type: 'filter', params: params }, '*');
            }
        }
    </script>
    @endpush
</x-layouts.operator>