<x-layouts.operator title="Peta Spasial Eksekutif — AYO" activeMenu="eksekutif-peta">
    
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            .ts-wrapper .ts-control { padding: 8px 12px; border-radius: 8px; border-color: #cbd5e1; font-size: 14px; background-color: white; height: 38px; display: flex; align-items: center; }
            .ts-wrapper.multi .ts-control > div { background: #2563eb !important; color: white !important; border: none !important; }
            .ts-dropdown { z-index: 99999; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
            html.dark .ts-wrapper .ts-control { background-color: #0F1014; border-color: rgba(255,255,255,0.1); color: white; }
            html.dark .ts-wrapper .ts-control .item { color: white; }
            html.dark .ts-dropdown { background-color: #16171C; border-color: rgba(255,255,255,0.1); color: white; }
            html.dark .ts-dropdown .option { color: #cbd5e1; }
            html.dark .ts-dropdown .option:hover, html.dark .ts-dropdown .active { background-color: rgba(59,130,246,0.15); color: white; }
        </style>
    @endpush

    <div class="max-w-7xl mx-auto">
        
        {{-- Header --}}
        <div class="mb-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-primary-600 flex items-center justify-center text-white shadow-lg shadow-primary-600/30">
                        <i data-lucide="map" class="w-5 h-5"></i>
                    </div>
                    Peta Spasial Usulan
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 ml-1">
                    Sebaran geospasial usulan warga di Tahun Anggaran <strong class="text-slate-700 dark:text-slate-300">{{ tahun_siklus_aktif() }}</strong>
                </p>
            </div>
            
            <div class="flex gap-2">
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 shadow-sm flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Live Data
                </div>
            </div>
        </div>

        {{-- FILTER BAR --}}
        <div class="bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 p-4 mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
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

        {{-- Iframe Container --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm overflow-hidden" 
             style="height: calc(100vh - 320px); min-height: 500px;">
            
            <iframe id="map-iframe" src="{{ route('publik.peta-usulan.iframe') }}" 
                    style="width: 100%; height: 100%; border: none; display: block;" 
                    title="Peta Spasial Usulan Eksekutif">
            </iframe>
        </div>

    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        const kelurahanData = @json($kelurahans);
        const kategoriData = @json($kategoris);

        let tsTahun, tsKecamatan, tsKelurahan, tsKategori;

        document.addEventListener('DOMContentLoaded', function() {
            tsTahun = new TomSelect("#f-tahun", { create: false, onChange: applyFilters });
            tsKecamatan = new TomSelect("#f-kecamatan", { create: false, onChange: handleKecamatanChange });
            tsKelurahan = new TomSelect("#f-kelurahan", { create: false, onChange: applyFilters });
            tsKategori = new TomSelect("#f-kategori", { plugins: ['remove_button'], maxItems: null, onChange: applyFilters });

            kategoriData.forEach(k => tsKategori.addOption({value: k.id, text: k.nama_kategori}));

            // Panggil filter pertama kali setelah iframe siap
            setTimeout(applyFilters, 1000);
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
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.postMessage({ type: 'filter', url: url }, '*');
            }
        }
    </script>
    @endpush
</x-layouts.operator>