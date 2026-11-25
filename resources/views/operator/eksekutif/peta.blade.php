<x-layouts.operator title="Peta Spasial Eksekutif — AYO" activeMenu="eksekutif-peta">
    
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
        </style>
    @endpush

    {{-- ✅ LAYOUT KIRI-KANAN --}}
    <div class="flex flex-col lg:flex-row gap-4" style="min-height: calc(100vh - 110px);">

        {{-- KOLOM KIRI: Judul & Filter --}}
        <div class="w-full lg:w-80 shrink-0 flex flex-col gap-4">
            <div id="wilayah-profile-panel" x-data="{ showDetail: false }" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl p-5 hidden relative shadow-lg">
                <button onclick="document.getElementById('wilayah-profile-panel').classList.add('hidden')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-700 transition"><i data-lucide="x" class="w-4 h-4"></i></button>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-0.5" id="profile-wilayah-name">Nama Wilayah</h3>
                <p class="text-[10px] font-bold text-primary-600 dark:text-primary-400 uppercase tracking-wider mb-4" id="profile-wilayah-level">KAMPUNG</p>
                
                <div class="flex flex-col gap-3 mb-4">
                    <div class="bg-slate-50 dark:bg-white/5 p-3 rounded-lg border border-slate-100 dark:border-white/10 flex justify-between items-center">
                        <div class="text-[10px] text-slate-500 uppercase font-bold tracking-wider">Total Usulan</div>
                        <div class="text-xl font-black text-slate-800 dark:text-white" id="profile-total-usulan">0</div>
                    </div>
                    <div class="bg-slate-50 dark:bg-white/5 p-3 rounded-lg border border-slate-100 dark:border-white/10 flex justify-between items-center">
                        <div class="text-[10px] text-slate-500 uppercase font-bold tracking-wider">Estimasi Warga</div>
                        <div class="text-sm font-black text-slate-600 dark:text-slate-300 text-right" id="profile-total-estimasi">Rp 0</div>
                    </div>
                    <div class="bg-emerald-50 dark:bg-emerald-500/10 p-3 rounded-lg border border-emerald-100 dark:border-emerald-500/20 flex justify-between items-center">
                        <div class="text-[10px] text-emerald-700 dark:text-emerald-400 uppercase font-bold tracking-wider">Pagu Wilayah</div>
                        <div class="text-sm font-black text-emerald-600 dark:text-emerald-400 text-right" id="profile-total-pagu">Rp 0</div>
                    </div>
                </div>

                {{-- Tombol Accordion --}}
                <div class="mb-4">
                    <button @click="showDetail = !showDetail" class="w-full flex justify-between items-center bg-slate-100 dark:bg-white/5 hover:bg-slate-200 dark:hover:bg-white/10 px-3 py-2 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-300 transition">
                        <span>Rincian Alokasi Anggaran</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 transition-transform" :class="showDetail ? 'rotate-180' : ''"></i>
                    </button>
                    
                    {{-- Isi Accordion --}}
                    <div x-show="showDetail" x-collapse x-cloak class="mt-2 space-y-2 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100 dark:border-white/5">
                            <span class="text-slate-600 dark:text-slate-400">🏘️ {{ label_kelurahan() }}</span>
                            <span class="font-bold text-slate-900 dark:text-white" id="det-kelurahan">Rp 0</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100 dark:border-white/5">
                            <span class="text-slate-600 dark:text-slate-400">🏙️ {{ label_wilayah() }}</span>
                            <span class="font-bold text-slate-900 dark:text-white" id="det-kecamatan">Rp 0</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100 dark:border-white/5">
                            <span class="text-slate-600 dark:text-slate-400">🏢 Diteruskan SKPD</span>
                            <span class="font-bold text-slate-900 dark:text-white" id="det-skpd">Rp 0</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100 dark:border-white/5">
                            <span class="text-slate-600 dark:text-slate-400">📋 Rekap {{ label_wilayah_induk() }}</span>
                            <span class="font-bold text-slate-900 dark:text-white" id="det-rekap">Rp 0</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100 dark:border-white/5">
                            <span class="text-slate-600 dark:text-slate-400">⏳ Belum Diputuskan</span>
                            <span class="font-bold text-slate-900 dark:text-white" id="det-belum">Rp 0</span>
                        </div>
                        <div class="flex justify-between py-1 text-red-500">
                            <span>❌ Ditolak</span>
                            <span class="font-bold" id="det-ditolak">Rp 0</span>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="text-[10px] text-slate-500 uppercase font-bold tracking-wider mb-2">Top Kategori</div>
                    <ul class="space-y-2 text-xs" id="profile-top-kategori">
                        <!-- List item -->
                    </ul>
                </div>
            </div>

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl p-5">
                <h1 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-1">
                    <i data-lucide="map" class="w-5 h-5 text-primary-600"></i>
                    Peta Eksekutif
                </h1>
                <p class="text-xs text-slate-500 leading-relaxed mb-5">Sebaran geospasial usulan TA <strong>{{ $tahunAktif }}</strong></p>

                <div class="space-y-4">
                    {{-- Filter Tahun --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Tahun Siklus</label>
                        <select id="f-tahun" class="w-full">
                            @foreach($tahunTersedia as $th)
                                <option value="{{ $th }}" {{ $th == $tahunAktif ? 'selected' : '' }}>{{ $th }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    {{-- Filter Kecamatan --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">{{ label_wilayah() }}</label>
                        <select id="f-kecamatan" class="w-full">
                            <option value="">Semua {{ label_wilayah() }}</option>
                            @foreach($kecamatans as $kec)
                                <option value="{{ $kec->id }}">{{ $kec->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kelurahan --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">{{ label_kelurahan() }}</label>
                        <select id="f-kelurahan" class="w-full" disabled>
                            <option value="">Pilih {{ label_wilayah() }} Dulu</option>
                        </select>
                    </div>

                    {{-- ✅ Filter Kampung (BARU) --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">{{ label_kampung() }}</label>
                        <select id="f-kampung" class="w-full" disabled>
                            <option value="">Pilih {{ label_kelurahan() }} Dulu</option>
                        </select>
                    </div>

                    {{-- Filter Kategori --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Kategori</label>
                        <select id="f-kategori"></select>
                    </div>

                    {{-- Filter Mode Tampilan --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">Mode Tampilan</label>
                        <select id="f-view-mode" class="w-full">
                            <option value="marker">Titik Usulan (Klaster)</option>
                            <option value="marker_individual">Titik Individu (Tanpa Klaster)</option>
                            <option value="heatmap">Titik Panas (Heatmap)</option>
                            <option value="choropleth">Pewarnaan Wilayah</option>
                            <option value="choropleth_kampung">Pewarnaan Wilayah (Kampung)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: Peta --}}
        <div class="flex-1 bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 overflow-hidden relative" style="min-height: 400px;">
            <iframe id="map-iframe" 
                    src="{{ route('publik.peta-usulan.iframe') }}?geo_kel={{ urlencode($urlGeoKelurahan) }}&geo_kec={{ urlencode($urlGeoKecamatan) }}&geo_kam={{ urlencode($urlGeoKampung) }}" 
                    style="width: 100%; height: 100%; border: none; display: block;">
            </iframe>
        </div>

    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        const kelurahanData = @json($kelurahans);
        const kampungData = @json($kampungs); // ✅ TAMBAHAN BARU
        const kategoriData = @json($kategoris);

        let tsTahun, tsKecamatan, tsKelurahan, tsKampung, tsKategori, tsViewMode;

        document.addEventListener('DOMContentLoaded', function() {
            tsTahun = new TomSelect("#f-tahun", { create: false, onChange: applyFilters });
            tsKecamatan = new TomSelect("#f-kecamatan", { create: false, onChange: handleKecamatanChange });
            
            // ✅ onChange Kelurahan diubah ke handleKelurahanChange
            tsKelurahan = new TomSelect("#f-kelurahan", { create: false, onChange: handleKelurahanChange });
            
            // ✅ Inisialisasi TomSelect Kampung
            tsKampung = new TomSelect("#f-kampung", { create: false, onChange: applyFilters });
            
            tsKategori = new TomSelect("#f-kategori", { 
                create: false, dropdownParent: 'body', placeholder: 'Semua Kategori', onChange: applyFilters,
                render: { item: function(data, escape) { let text = data.text; if (text && text.length > 25) { text = text.substring(0, 25) + '...'; } return '<div title="' + escape(data.text) + '">' + escape(text) + '</div>'; } }
            });
            
            tsViewMode = new TomSelect("#f-view-mode", { create: false, onChange: applyFilters });

            // ✅ 1. Kelompokkan semua kategori berdasarkan nama & simpan tahun kamusnya
            const kategoriMap = {};
            if (kategoriData && Array.isArray(kategoriData)) {
                kategoriData.forEach(k => {
                    if (!kategoriMap[k.nama_kategori]) {
                        kategoriMap[k.nama_kategori] = [];
                    }
                    kategoriMap[k.nama_kategori].push({
                        id: k.id,
                        tahun: k.tahun_kamus
                    });
                });
            }

            // ✅ 2. Fungsi untuk populate kategori sesuai tahun yang dipilih
            window.populateKategori = function(tahunDipilih) {
                const currentVal = tsKategori.getValue();
                tsKategori.clearOptions();
                tsKategori.clear();
                
                Object.keys(kategoriMap).forEach(nama => {
                    const items = kategoriMap[nama];
                    // Cari ID yang tahun_kamus-nya cocok dengan tahun siklus
                    const matchingItems = items.filter(item => String(item.tahun) === String(tahunDipilih));
                    
                    // Jika ada yang cocok (atau jika ingin menampilkan semua, hapus filter di atas)
                    if (matchingItems.length > 0) {
                        tsKategori.addOption({
                            value: matchingItems[0].id, 
                            text: nama,
                            all_ids: matchingItems.map(i => i.id) // Kumpulkan ID yang cocok
                        });
                    }
                });
                
                // Kembalikan pilihan sebelumnya jika masih ada
                if (currentVal) tsKategori.setValue(currentVal);
            };

            // Panggil pertama kali
            populateKategori(tsTahun.getValue());

            // ✅ 3. Update kategori setiap kali Tahun Siklus diganti
            tsTahun.on('change', function(val) {
                populateKategori(val);
                applyFilters();
            });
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
            if (tsKampung && tsKampung.getValue()) params.kampung = tsKampung.getValue(); // ✅ TAMBAHAN BARU
            if (tsKategori && tsKategori.getValue()) {
                const selectedOpt = tsKategori.options[tsKategori.getValue()];
                if (selectedOpt && selectedOpt.all_ids) {
                    params.kategori = selectedOpt.all_ids; // ✅ Kirim semua ID yang cocok
                } else {
                    params.kategori = [tsKategori.getValue()];
                }
            }
            if (tsViewMode) params.viewMode = tsViewMode.getValue();

            const iframe = document.getElementById('map-iframe');
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.postMessage({ type: 'filter', params: params }, '*');
            }
        }

        window.addEventListener('message', function(event) {
            if (event.data && event.data.type === 'show_wilayah_profile') {
                const nama = event.data.nama;
                const level = event.data.level;
                
                let levelLabel = '{{ label_kampung() }}';
                if (level === 'kecamatan') levelLabel = '{{ label_wilayah() }}';
                if (level === 'kelurahan') levelLabel = '{{ label_kelurahan() }}';

                document.getElementById('profile-wilayah-name').innerText = nama;
                document.getElementById('profile-wilayah-level').innerText = levelLabel;
                document.getElementById('profile-total-usulan').innerText = '...';
                document.getElementById('profile-total-estimasi').innerText = '...';
                document.getElementById('profile-total-pagu').innerText = '...';
                
                // Reset detail
                ['kelurahan','kecamatan','skpd','rekap','belum','ditolak'].forEach(k => document.getElementById('det-'+k).innerText = '...');
                
                document.getElementById('profile-top-kategori').innerHTML = '<li class="text-slate-400 italic">Memuat data...</li>';
                document.getElementById('wilayah-profile-panel').classList.remove('hidden');

                fetch(`{{ route('eksekutif.wilayah-profile') }}?nama=${encodeURIComponent(nama)}&level=${level}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.error) {
                            document.getElementById('profile-top-kategori').innerHTML = `<li class="text-red-500">${data.error}</li>`;
                            return;
                        }
                        
                        const formatRp = (angka) => 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);

                        document.getElementById('profile-total-usulan').innerText = data.total_usulan;
                        document.getElementById('profile-total-estimasi').innerText = formatRp(data.total_estimasi);
                        document.getElementById('profile-total-pagu').innerText = formatRp(data.total_pagu_wilayah);
                        
                        document.getElementById('det-kelurahan').innerText = formatRp(data.breakdown.kelurahan);
                        document.getElementById('det-kecamatan').innerText = formatRp(data.breakdown.kecamatan);
                        document.getElementById('det-skpd').innerText = formatRp(data.breakdown.skpd);
                        document.getElementById('det-rekap').innerText = formatRp(data.breakdown.rekap);
                        document.getElementById('det-belum').innerText = formatRp(data.breakdown.belum);
                        document.getElementById('det-ditolak').innerText = formatRp(data.breakdown.ditolak);
                        
                        const list = document.getElementById('profile-top-kategori');
                        list.innerHTML = '';
                        if (data.top_kategori.length === 0) {
                            list.innerHTML = '<li class="text-slate-400 italic">Belum ada kategori</li>';
                        } else {
                            data.top_kategori.forEach(k => {
                                list.innerHTML += `<li class="flex justify-between items-start border-b border-slate-100 dark:border-white/5 pb-2 pt-1 gap-2"><span class="font-medium text-slate-700 dark:text-slate-300 leading-snug break-words">${k.nama}</span> <span class="font-bold bg-slate-100 dark:bg-white/10 px-1.5 py-0.5 rounded flex-shrink-0 mt-0.5">${k.total}</span></li>`;
                            });
                        }
                        if(window.lucide) lucide.createIcons();
                    })
                    .catch(err => {
                        document.getElementById('profile-top-kategori').innerHTML = '<li class="text-red-500">Gagal memuat data</li>';
                    });
            }
        });
    </script>
    @endpush
</x-layouts.operator>