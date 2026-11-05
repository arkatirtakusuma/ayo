<x-layouts.operator title="Peta Sebaran Usulan — AYO" active-menu="peta">
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            .ts-wrapper .ts-control { padding: 8px 12px; border-radius: 8px; border-color: #cbd5e1; font-size: 14px;}
            
            /* Styling untuk tag pilihan (multiple select) */
            .ts-wrapper.multi .ts-control > div { background: #2563eb !important; color: white !important; border: none !important; }
            
            /* DARK MODE: Karena dropdown dipindah ke body, kita panggil via html.dark */
            .dark .ts-wrapper .ts-control { background-color: #0F1014; border-color: rgba(255,255,255,0.1); color: white; }
            html.dark .ts-dropdown { background-color: #16171C; border-color: rgba(255,255,255,0.1); color: white; box-shadow: 0 10px 25px rgba(0,0,0,0.5); z-index: 99999; }
            html.dark .ts-dropdown .option { color: #cbd5e1; }
            html.dark .ts-dropdown .option:hover, html.dark .ts-dropdown .active { background-color: rgba(59,130,246,0.15); color: white; }
            
            /* Light Mode Dropdown */
            .ts-dropdown { z-index: 99999; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        </style>
    @endpush

    <div class="mb-4 flex flex-col sm:flex-row items-start sm:items-center justify-between relative z-30 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Peta Sebaran Usulan</h1>
            <p class="text-sm text-slate-500">Visualisasi geospasial usulan warga berdasarkan wilayah Anda.</p>
        </div>
        <div class="flex gap-2">
            <select id="filter-status" onchange="applyFilter()" class="rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#16171C] text-sm px-3 py-2 text-slate-800 dark:text-white outline-none focus:border-primary-500">
                <option value="">Semua Status</option>
                <option value="USULAN_BARU">Usulan Baru</option>
                <option value="DIVERIFIKASI">Diverifikasi</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 lg:gap-6 relative z-0">
        
        <!-- Panel Kiri: Peta -->
        <div class="lg:col-span-3 bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 overflow-hidden">
            <iframe id="map-iframe" src="{{ route('operator.peta-usulan.iframe') }}" style="width: 100%; height: 600px; border: none; display: block;"></iframe>
        </div>

        <!-- Panel Kanan: Daftar Usulan -->
        <div class="lg:col-span-1 bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 flex flex-col" style="height: 600px;">
            
            <div class="p-4 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02] space-y-3">
                <h3 class="font-bold text-slate-800 dark:text-white flex justify-between items-center">
                    <span>Daftar Usulan</span>
                    <span id="count-usulan" class="text-primary-600 bg-primary-50 dark:bg-primary-500/10 px-2 py-0.5 rounded-full text-xs">0</span>
                </h3>
                
                <div class="flex flex-col gap-2">
                    <!-- Filter Kategori -->
                    <select id="filter-kategori" multiple data-placeholder="Cari & pilih kategori..." class="w-full">
                    </select>

                    <!-- Kolom Pencarian -->
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                        <input type="text" id="search-list" onkeyup="debounceSearch()" placeholder="Cari kode atau nama item..." 
                               class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white focus:border-primary-500 outline-none">
                    </div>
                </div>
            </div>

            <div id="list-usulan" class="p-4 overflow-y-auto space-y-3 flex-1 custom-scrollbar relative z-0">
                <div class="text-center text-sm text-slate-400 py-4">Memuat data...</div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        const allCategoriesFromDb = @json($kategoris);
        let rawUsulanData = []; 
        let searchTimeout = null;
        let tsKategori = null; 

        document.addEventListener('DOMContentLoaded', function() {
            tsKategori = new TomSelect("#filter-kategori", {
                plugins: ['remove_button'],
                create: false,
                maxItems: null,
                sortField: { field: "text", direction: "asc" },
                placeholder: 'Cari & pilih kategori...',
                dropdownParent: 'body', // KUNCI UTAMA: Render dropdown di luar panel
                onChange: function(value) {
                    filterAndRenderList(); 
                }
            });

            populateKategoriDropdown();
        });

        window.addEventListener('message', function(event) {
            if (event.data.type === 'updateList') {
                rawUsulanData = event.data.data; 
                filterAndRenderList(); 
            }
        });

        function populateKategoriDropdown() {
            if (!tsKategori) return;
            const currentValues = tsKategori.getValue(); 
            tsKategori.clearOptions();
            
            allCategoriesFromDb.forEach(cat => {
                tsKategori.addOption({value: cat.nama_kategori, text: cat.nama_kategori});
            });
            tsKategori.addOption({value: '__EMPTY__', text: 'Tanpa Kategori'});

            if (currentValues && currentValues.length > 0) {
                tsKategori.setValue(currentValues);
            }
        }

        function debounceSearch() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(filterAndRenderList, 300); 
        }

        function filterAndRenderList() {
            const searchQuery = document.getElementById('search-list').value.toLowerCase();
            const selectedKategoris = tsKategori ? tsKategori.getValue() : [];
            
            const filteredData = rawUsulanData.filter(item => {
                const matchKode = item.kode_ayo.toLowerCase().includes(searchQuery);
                const matchNama = item.nama_item_snapshot.toLowerCase().includes(searchQuery);
                const matchSearch = matchKode || matchNama;

                let matchKategori = true;
                if (selectedKategoris.length > 0) {
                    let isMatch = false;
                    if (item.kategori_item) {
                        isMatch = selectedKategoris.includes(item.kategori_item.nama_kategori);
                    } else {
                        isMatch = selectedKategoris.includes('__EMPTY__');
                    }
                    matchKategori = isMatch;
                }

                return matchSearch && matchKategori;
            });

            document.getElementById('count-usulan').innerText = filteredData.length;
            
            let listHtml = '';
            if (filteredData.length === 0) {
                listHtml = '<div class="text-center text-sm text-slate-400 py-4">Tidak ada usulan yang cocok.</div>';
            }

            filteredData.forEach(item => {
                let kategoriText = item.kategori_item ? item.kategori_item.nama_kategori : 'Tanpa Kategori';
                let kategoriColor = item.kategori_item ? 'text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-500/10' : 'text-slate-500 bg-slate-100 dark:bg-white/5';

                listHtml += `
                    <div class="p-3 border border-slate-200 dark:border-white/10 rounded-lg hover:bg-slate-50 dark:hover:bg-white/5 cursor-pointer transition" 
                         onclick="zoomMap(${item.lat}, ${item.lng})">
                        <div class="flex justify-between items-start mb-1">
                            <div class="text-[10px] font-bold text-slate-500">${item.kode_ayo}</div>
                            <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded ${kategoriColor}">${kategoriText}</span>
                        </div>
                        <div class="text-xs font-semibold text-slate-800 dark:text-slate-200 mt-1 line-clamp-2">${item.nama_item_snapshot}</div>
                        <div class="text-[10px] text-slate-500 mt-1 flex items-center gap-1">
                            <i data-lucide="map-pin" class="w-3 h-3"></i>
                            ${item.wilayah ? item.wilayah.nama : '-'}
                        </div>
                    </div>
                `;
            });

            document.getElementById('list-usulan').innerHTML = listHtml;
            if(window.lucide) lucide.createIcons();
        }

        function zoomMap(lat, lng) {
            const iframe = document.getElementById('map-iframe');
            iframe.contentWindow.postMessage({ type: 'zoom', lat: lat, lng: lng }, '*');
        }

        function applyFilter() {
            const status = document.getElementById('filter-status').value;
            const iframe = document.getElementById('map-iframe');
            iframe.contentWindow.postMessage({ type: 'filter', status: status }, '*');
        }
    </script>
    @endpush
</x-layouts.operator>