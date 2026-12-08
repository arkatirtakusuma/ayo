<x-layouts.operator title="Peta Sebaran Usulan — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="peta">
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
    <div class="flex flex-col lg:flex-row gap-4 relative" style="height: calc(100vh - 120px); min-height: 500px;">

        {{-- ✅ PANEL PROFIL WILAYAH (Melayang di atas peta) --}}
        <div id="wilayah-profile-panel" class="hidden absolute bottom-4 right-4 z-[9999] w-80 bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 p-5" style="max-height: calc(100% - 32px); overflow-y: auto;">
            <button onclick="document.getElementById('wilayah-profile-panel').classList.add('hidden')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-700 dark:hover:text-white transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
            <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-0.5 pr-6" id="profile-wilayah-name">Nama Wilayah</h3>
            <p class="text-[10px] font-bold text-primary-600 dark:text-primary-400 uppercase tracking-wider mb-4" id="profile-wilayah-level">KAMPUNG</p>
            
            <div class="flex flex-col gap-3 mb-4">
                <div class="bg-slate-50 dark:bg-white/5 p-3 rounded-lg border border-slate-100 dark:border-white/10 flex justify-between items-center">
                    <div class="text-[10px] text-slate-500 uppercase font-bold tracking-wider">Total Usulan</div>
                    <div class="text-xl font-black text-slate-800 dark:text-white" id="profile-total-usulan">0</div>
                </div>
                <div class="bg-amber-50 dark:bg-amber-500/10 p-3 rounded-lg border border-amber-100 dark:border-amber-500/20 flex justify-between items-center">
                    <div class="text-[10px] text-amber-700 dark:text-amber-400 uppercase font-bold tracking-wider">Estimasi Warga</div>
                    <div class="text-sm font-black text-amber-600 dark:text-amber-400 text-right" id="profile-total-estimasi">Rp 0</div>
                </div>
                <div class="bg-emerald-50 dark:bg-emerald-500/10 p-3 rounded-lg border border-emerald-100 dark:border-emerald-500/20 flex justify-between items-center">
                    <div class="text-[10px] text-emerald-700 dark:text-emerald-400 uppercase font-bold tracking-wider">Pagu Disetujui</div>
                    <div class="text-sm font-black text-emerald-600 dark:text-emerald-400 text-right" id="profile-total-pagu">Rp 0</div>
                </div>
            </div>

            {{-- ✅ ACCORDION RINCIAN ANGGARAN --}}
            <div class="mb-4">
                <button type="button" onclick="document.getElementById('detail-anggaran-operator').classList.toggle('hidden')" class="w-full flex justify-between items-center bg-slate-100 dark:bg-white/5 hover:bg-slate-200 dark:hover:bg-white/10 px-3 py-2 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-300 transition">
                    <span>Rincian Alokasi Anggaran</span>
                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                </button>
                
                <div id="detail-anggaran-operator" class="hidden mt-2 space-y-2 text-xs">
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
                    <li class="text-slate-400 italic">Memuat data...</li>
                </ul>
            </div>
        </div>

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

        // ✅ Listener untuk menerima klik wilayah dari iframe peta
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
                document.getElementById('profile-top-kategori').innerHTML = '<li class="text-slate-400 italic">Memuat data...</li>';
                
                document.getElementById('wilayah-profile-panel').classList.remove('hidden');

                fetch(`{{ route('operator.peta-usulan.wilayah-profile') }}?nama=${encodeURIComponent(nama)}&level=${level}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.error) {
                            document.getElementById('profile-top-kategori').innerHTML = `<li class="text-red-500">${data.error}</li>`;
                            return;
                        }
                        
                        // ✅ Format Rupiah dengan Fallback (jika undefined, jadi 0)
                        const formatRp = (angka) => 'Rp ' + new Intl.NumberFormat('id-ID').format(angka || 0);

                        document.getElementById('profile-total-usulan').innerText = data.total_usulan || 0;
                        document.getElementById('profile-total-estimasi').innerText = formatRp(data.total_estimasi);
                        document.getElementById('profile-total-pagu').innerText = formatRp(data.total_pagu_wilayah);
                        
                        // ✅ Isi Breakdown (jika ada)
                        if (data.breakdown) {
                            document.getElementById('det-kelurahan').innerText = formatRp(data.breakdown.kelurahan);
                            document.getElementById('det-kecamatan').innerText = formatRp(data.breakdown.kecamatan);
                            document.getElementById('det-skpd').innerText = formatRp(data.breakdown.skpd);
                            document.getElementById('det-rekap').innerText = formatRp(data.breakdown.rekap);
                            document.getElementById('det-belum').innerText = formatRp(data.breakdown.belum);
                            document.getElementById('det-ditolak').innerText = formatRp(data.breakdown.ditolak);
                        }
                        
                        // ✅ Isi Top Kategori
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
                        console.error(err);
                        document.getElementById('profile-top-kategori').innerHTML = '<li class="text-red-500">Gagal memuat data</li>';
                });
            }
        });
    </script>
    @endpush
</x-layouts.operator>