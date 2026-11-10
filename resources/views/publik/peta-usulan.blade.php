<x-layouts.publik title="Peta Usulan Publik — AYO">
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            /* Tom Select Light Mode */
            .ts-wrapper .ts-control { 
                padding: 8px 12px; 
                border-radius: 8px; 
                border-color: #cbd5e1; 
                font-size: 14px; 
                background-color: white;
                height: 42px; /* <--- TAMBAHKAN INI */
                display: flex; /* <--- TAMBAHKAN INI */
                align-items: center; /* <--- TAMBAHKAN INI */
            }
            .ts-wrapper.multi .ts-control > div { background: #2563eb !important; color: white !important; border: none !important; }
            .ts-dropdown { z-index: 99999; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }

            /* Tom Select Dark Mode */
            html.dark .ts-wrapper .ts-control { background-color: #0F1014; border-color: rgba(255,255,255,0.1); color: white; }
            html.dark .ts-wrapper .ts-control .item { color: white; }
            html.dark .ts-dropdown { background-color: #16171C; border-color: rgba(255,255,255,0.1); color: white; }
            html.dark .ts-dropdown .option { color: #cbd5e1; }
            html.dark .ts-dropdown .option:hover, html.dark .ts-dropdown .active { background-color: rgba(59,130,246,0.15); color: white; }
        </style>
    @endpush

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6 text-center">
            <!-- Tambah dark:text-white -->
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">Peta Sebaran Usulan Warga</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                Visualisasi transparan sebaran usulan masyarakat berdasarkan wilayah dan kategori di 
                <span>
                    {{ app()->bound('tenant') ? app('tenant')->nama_pemda : 'Wilayah Anda' }}
                </span>.
            </p>
        </div>

        <!-- Filter Bar: Tambah dark:bg-[#16171C] dan dark:border-white/10 -->
        <div class="bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Tahun</label>
                <select id="f-tahun" class="w-full rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2">
                    @foreach($tahunTersedia as $th)
                        <option value="{{ $th }}" {{ $th == $tahunAktif ? 'selected' : '' }}>{{ $th }}</option>
                    @endforeach
                </select>
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Kecamatan</label>
                <select id="f-kecamatan" class="w-full rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2">
                    <option value="">Semua {{ label_wilayah() }}</option>
                    @foreach($kecamatans as $kec)
                        <option value="{{ $kec->id }}">{{ $kec->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{{ label_kelurahan() }}</label>
                <select id="f-kelurahan" class="w-full rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2" disabled>
                    <option value="">Pilih {{ label_wilayah() }} Dulu</option>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Kategori Usulan</label>
                <select id="f-kategori" multiple placeholder="Semua Kategori" class="w-full rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2"></select>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <div class="lg:col-span-3 bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 overflow-hidden">
                {{-- ✅ TAMBAHKAN id="map-iframe" DI SINI --}}
                <iframe id="map-iframe" src="{{ route('publik.peta-usulan.iframe', [
                    'geo_kel' => $urlGeoKelurahan, 
                    'geo_kec' => $urlGeoKecamatan,
                    'f_kel'   => $filterKelurahan ?? null, 
                    'f_kec'   => $filterKecamatan ?? null
                ]) }}" style="width: 100%; height: 600px; border: none; display: block;">
                </iframe>
            </div>

            <!-- Panel List: Tambah dark:bg -->
            <div class="lg:col-span-1 bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 flex flex-col" style="height: 600px;">
                <div class="p-4 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                    <h3 class="font-bold text-slate-800 dark:text-white flex justify-between items-center">
                        <span>Daftar Usulan</span>
                        <span id="list-count" class="text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-500/10 px-2 py-0.5 rounded-full text-xs">0</span>
                    </h3>
                </div>
                <div id="list-usulan" class="p-4 overflow-y-auto space-y-3 flex-1 custom-scrollbar">
                    <div class="text-center text-sm text-slate-400 dark:text-slate-500 py-4">Memuat data...</div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        const kelurahanData = @json($kelurahans);
        const kategoriData = @json($kategoris);

        let rawData = [];
        let tsKecamatan, tsKelurahan, tsKategori;

        document.addEventListener('DOMContentLoaded', function() {
            // Inisialisasi Tom Select Tahun
            tsTahun = new TomSelect("#f-tahun", { 
                create: false, 
                onChange: applyFilters // Panggil filter saat tahun berubah
            });

            tsKecamatan = new TomSelect("#f-kecamatan", { create: false, onChange: handleKecamatanChange });
            tsKelurahan = new TomSelect("#f-kelurahan", { create: false, onChange: applyFilters });
            tsKategori = new TomSelect("#f-kategori", {
                plugins: ['remove_button'],
                maxItems: null,
                onChange: applyFilters
            });

            kategoriData.forEach(k => tsKategori.addOption({value: k.id, text: k.nama_kategori}));

            applyFilters();
        });

        function handleKecamatanChange(kecamatanId) {
            tsKelurahan.clearOptions();
            tsKelurahan.clear();
            
            if (!kecamatanId) {
                tsKelurahan.disable();
                applyFilters();
                return;
            }

            tsKelurahan.enable();
            const filteredKelurahan = kelurahanData.filter(k => k.id_induk == kecamatanId);
            filteredKelurahan.forEach(k => tsKelurahan.addOption({value: k.id, text: k.nama}));
            tsKelurahan.refreshOptions();
            
            applyFilters();
        }

        function applyFilters() {
            let params = new URLSearchParams();
            let tahun = tsTahun ? tsTahun.getValue() : ''; 
            if (tahun) params.append('tahun', tahun);
            
            let kecamatan = tsKecamatan.getValue();
            if (kecamatan) params.append('kecamatan', kecamatan);
            
            let kelurahan = tsKelurahan.getValue();
            if (kelurahan) params.append('kelurahan', kelurahan);
            
            let kategoris = tsKategori.getValue();
            if (kategoris.length > 0) kategoris.forEach(kat => params.append('kategori[]', kat));

            let url = "{{ route('publik.peta-usulan.api') }}?" + params.toString();
            
            const iframe = document.getElementById('map-iframe');
            iframe.contentWindow.postMessage({ type: 'filter', url: url }, '*');
        }

        window.addEventListener('message', function(event) {
            if (event.data.type === 'updateList') {
                rawData = event.data.data;
                renderList();
            }
        });

        function renderList() {
            document.getElementById('list-count').innerText = rawData.length;
            let html = '';

            if (rawData.length === 0) {
                html = '<div class="text-center text-sm text-slate-400 dark:text-slate-500 py-4">Tidak ada usulan yang cocok.</div>';
            }

            rawData.forEach(item => {
                let kec = item.wilayah && item.wilayah.induk ? item.wilayah.induk.nama : '-';
                let kel = item.wilayah ? item.wilayah.nama : '-';

                html += `
                    <div class="p-3 border border-slate-200 dark:border-white/10 rounded-lg hover:bg-slate-50 dark:hover:bg-white/5 cursor-pointer transition" 
                         onclick="zoomMap(${item.lat}, ${item.lng})">
                        <div class="text-[10px] font-bold text-slate-500 dark:text-slate-400 mb-1">${item.kode_ayo}</div>
                        <div class="text-xs font-semibold text-slate-800 dark:text-slate-200 line-clamp-2">${item.nama_item_snapshot}</div>
                        <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-2 flex items-center gap-1">
                            <i data-lucide="map-pin" class="w-3 h-3"></i> ${kec}, ${kel}
                        </div>
                    </div>
                `;
            });

            document.getElementById('list-usulan').innerHTML = html;
            if(window.lucide) lucide.createIcons();
        }

        function zoomMap(lat, lng) {
            const iframe = document.getElementById('map-iframe');
            iframe.contentWindow.postMessage({ type: 'zoom', lat: lat, lng: lng }, '*');
        }
    </script>
    @endpush
</x-layouts.publik>