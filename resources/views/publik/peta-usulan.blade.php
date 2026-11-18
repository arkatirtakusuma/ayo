<x-layouts.publik title="Peta Usulan Publik — AYO">

    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            .ts-wrapper { width: 100% !important; }
            .ts-wrapper .ts-control { padding: 8px 12px; border-radius: 8px; border-color: #cbd5e1; font-size: 13px; min-height: 42px; }
            .ts-wrapper.single .ts-control { flex-wrap: nowrap !important; overflow: hidden !important; white-space: nowrap !important; display: flex !important; align-items: center !important; }
            .ts-wrapper.single .ts-control .item { overflow: hidden !important; text-overflow: ellipsis !important; white-space: nowrap !important; max-width: calc(100% - 20px) !important; display: block !important; }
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

    {{-- ========== SPACER GELAP PENGGANTI HERO ========== --}}
    <div class="relative w-full h-[80px] overflow-hidden bg-[#0A0F1E]">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute -bottom-10 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>

    {{-- ========== AREA KONTEN (Peta & Filter Full Screen) ========== --}}
    <main class="bg-slate-50 dark:bg-[#0F1014] flex-1">
        <div class="flex flex-col lg:flex-row gap-4 max-w-[1600px] mx-auto px-4 py-6" style="height: calc(100vh - 80px); min-height: 550px;">

            {{-- KOLOM KIRI: Filter Panel --}}
            <div class="w-full lg:w-80 shrink-0 flex flex-col gap-4 filter-panel overflow-y-auto pr-1">
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl p-5 shadow-sm">
                    <div class="mb-5">
                        <h1 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-1">
                            <i data-lucide="map" class="w-5 h-5 text-primary-600"></i>
                            Peta Usulan
                        </h1>
                        <p class="text-xs text-slate-500 leading-relaxed">Sebaran geospasial usulan TA <strong>{{ $tahunAktif }}</strong></p>
                    </div>

                    <div class="space-y-4">
                        {{-- Filter Tahun --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Tahun Siklus</label>
                            <select id="f-tahun" class="w-full">
                                @foreach($tahunTersedia as $th)
                                    <option value="{{ $th }}" {{ $th == $tahunAktif ? 'selected' : '' }}>{{ $th }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        {{-- Filter Kecamatan --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">{{ label_wilayah() }}</label>
                            <select id="f-kecamatan" class="w-full">
                                <option value="">Semua {{ label_wilayah() }}</option>
                                @foreach($kecamatans as $kec)
                                    <option value="{{ $kec->id }}">{{ $kec->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Filter Kelurahan --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">{{ label_kelurahan() }}</label>
                            <select id="f-kelurahan" class="w-full" disabled>
                                <option value="">Pilih {{ label_wilayah() }} Dulu</option>
                            </select>
                        </div>

                        {{-- ✅ Filter Kampung (BARU) --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">{{ label_kampung() }}</label>
                            <select id="f-kampung" class="w-full" disabled>
                                <option value="">Pilih {{ label_kelurahan() }} Dulu</option>
                            </select>
                        </div>

                        {{-- Filter Kategori --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Kategori</label>
                            <select id="f-kategori"></select>
                        </div>

                        {{-- Filter Sasaran Khusus --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Sasaran Khusus</label>
                            <select id="f-sasaran" class="w-full">
                                <option value="">Semua Sasaran</option>
                                <option value="anak">Anak</option>
                                <option value="perempuan">Perempuan</option>
                                <option value="lansia">Lansia</option>
                                <option value="difabel">Difabel</option>
                                <option value="miskin">Miskin</option>
                            </select>
                        </div>

                        {{-- Filter Mode Tampilan --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Mode Tampilan</label>
                            <select id="f-view-mode" class="w-full">
                                <option value="marker">Titik Usulan (Klaster)</option>
                                <option value="marker_individual">Titik Individu (Tanpa Klaster)</option> {{-- ✅ OPSI BARU --}}
                                <option value="heatmap">Titik Panas (Heatmap)</option>
                                <option value="choropleth">Pewarnaan Wilayah</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: Peta --}}
            <div class="flex-1 bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 overflow-hidden relative">
                <iframe id="map-iframe" 
                        src="{{ route('publik.peta-usulan.iframe') }}?geo_kel={{ urlencode($urlGeoKelurahan) }}&geo_kec={{ urlencode($urlGeoKecamatan) }}&geo_kam={{ urlencode($urlGeoKampung) }}" 
                        style="width: 100%; height: 100%; border: none; display: block;">
                </iframe>
            </div>

        </div>
    </main>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        const kelurahanData = @json($kelurahans);
        const kampungData = @json($kampungs); // ✅ BARU
        const kategoriData = @json($kategoris);

        let tsTahun, tsKecamatan, tsKelurahan, tsKampung, tsKategori, tsSasaran, tsViewMode;

        document.addEventListener('DOMContentLoaded', function() {
            tsTahun = new TomSelect("#f-tahun", { create: false, onChange: applyFilters });
            tsKecamatan = new TomSelect("#f-kecamatan", { create: false, onChange: handleKecamatanChange });
            tsKelurahan = new TomSelect("#f-kelurahan", { create: false, onChange: handleKelurahanChange }); // ✅ onChange diubah
            tsKampung = new TomSelect("#f-kampung", { create: false, onChange: applyFilters }); // ✅ BARU
            
            tsKategori = new TomSelect("#f-kategori", { 
                create: false, dropdownParent: 'body', placeholder: 'Semua Kategori', onChange: applyFilters,
                render: { item: function(data, escape) { let text = data.text; if (text && text.length > 25) { text = text.substring(0, 25) + '...'; } return '<div title="' + escape(data.text) + '">' + escape(text) + '</div>'; } }
            });
            
            tsSasaran = new TomSelect("#f-sasaran", { create: false, onChange: applyFilters });
            tsViewMode = new TomSelect("#f-view-mode", { create: false, onChange: applyFilters });

            if (kategoriData && Array.isArray(kategoriData)) {
                kategoriData.forEach(k => tsKategori.addOption({value: k.id, text: k.nama_kategori}));
            }
        });

        function handleKecamatanChange(kecamatanId) {
            tsKelurahan.clearOptions();
            tsKelurahan.clear();
            tsKampung.clearOptions();
            tsKampung.clear();
            
            if (!kecamatanId) {
                tsKelurahan.disable();
                tsKampung.disable();
                applyFilters();
                return;
            }

            tsKelurahan.enable();
            tsKampung.disable();
            const filteredKelurahan = kelurahanData.filter(k => k.id_induk == kecamatanId);
            filteredKelurahan.forEach(k => tsKelurahan.addOption({value: k.id, text: k.nama}));
            tsKelurahan.refreshOptions();
            
            applyFilters();
        }

        // ✅ FUNGSI BARU: Handle Cascading Kelurahan ke Kampung
        function handleKelurahanChange(kelurahanId) {
            tsKampung.clearOptions();
            tsKampung.clear();

            if (!kelurahanId) {
                tsKampung.disable();
                applyFilters();
                return;
            }

            tsKampung.enable();
            const filteredKampung = kampungData.filter(k => k.id_induk == kelurahanId);
            filteredKampung.forEach(k => tsKampung.addOption({value: k.id, text: k.nama}));
            tsKampung.refreshOptions();

            applyFilters();
        }

        function applyFilters() {
            let params = {};
            if (tsTahun && tsTahun.getValue()) params.tahun = tsTahun.getValue();
            if (tsKecamatan && tsKecamatan.getValue()) params.kecamatan = tsKecamatan.getValue();
            if (tsKelurahan && tsKelurahan.getValue()) params.kelurahan = tsKelurahan.getValue();
            if (tsKampung && tsKampung.getValue()) params.kampung = tsKampung.getValue(); // ✅ BARU
            if (tsKategori && tsKategori.getValue()) params.kategori = [tsKategori.getValue()];
            if (tsSasaran && tsSasaran.getValue()) params.sasaran = tsSasaran.getValue();
            if (tsViewMode) params.viewMode = tsViewMode.getValue();

            const iframe = document.getElementById('map-iframe');
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.postMessage({ type: 'filter', params: params }, '*');
            }
        }
    </script>
    @endpush

</x-layouts.publik>