<x-layouts.publik title="Konfirmasi Usulan — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">
    
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" />
        <style>
            #map-picker { z-index: 0; }
            .leaflet-tooltip-custom {
                background: rgba(255, 255, 255, 0.85) !important;
                border: 1px solid #cbd5e1 !important;
                box-shadow: none !important;
                border-radius: 6px !important;
                padding: 2px 6px !important;
                font-size: 10px !important;
                font-weight: 800 !important;
                text-transform: uppercase !important;
                color: #1e293b !important;
            }
            .leaflet-tooltip-kampung {
                background: rgba(16, 185, 129, 0.95) !important;
                color: #ffffff !important;
                border: none !important;
                box-shadow: 0 2px 6px rgba(0,0,0,0.2) !important;
                border-radius: 6px !important;
                padding: 4px 10px !important;
                font-size: 11px !important;
                font-weight: 700 !important;
            }
            .leaflet-tooltip-kampung::before { border-top-color: rgba(16, 185, 129, 0.95) !important; }
        </style>
    @endpush

    {{-- ========== HERO SECTION ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-7xl mx-auto px-6 text-center">
            <h1 class="text-3xl md:text-5xl font-black tracking-tighter leading-[1.1] mb-4">Konfirmasi Detail Usulan</h1>
            <p class="text-base text-slate-400 font-medium">Tentukan titik lokasi peta dan lengkapi data usulan Anda.</p>
        </div>
    </section>

    {{-- ========== AREA KONTEN ========== --}}
    <main class="relative -mt-10 z-10 pb-24">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 md:p-8">
                
                @if ($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-800 font-medium">
                        @foreach ($errors->all() as $error)<div>• {{ $error }}</div>@endforeach
                    </div>
                @endif

                <form action="{{ route('warga.usulan.simpan') }}" method="POST" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-6">
                    @csrf
                    
                    <input type="hidden" name="id_item_kamus" value="{{ session('usulan_baru.id_kamus') }}">
                    <input type="hidden" name="lokasi_pelapor" id="lokasi_pelapor" value="{{ old('lokasi_pelapor', session('usulan_baru.lokasi_pelapor') ?? '') }}" required>
                    <input type="hidden" name="contact_person" value="{{ auth()->user()->name }}">
                    <input type="hidden" name="contact_hp" value="{{ auth()->user()->no_hp }}">

                    <div class="bg-slate-50 rounded-xl p-5 border border-slate-100 mb-6">
                        <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Ringkasan Permasalahan:</div>
                        <div class="text-sm font-bold text-slate-800 italic leading-relaxed mb-4">"{{ session('usulan_baru.permasalahan') ?? 'Permasalahan...' }}"</div>
                        
                        <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 border-t border-slate-200 pt-4">Manfaat yang Diharapkan:</div>
                        <div class="text-sm text-slate-700 leading-relaxed">"{{ session('usulan_baru.manfaat') ?? 'Manfaat...' }}"</div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Tentukan Titik Lokasi <span class="text-red-500">*</span></label>
                        <p class="text-xs text-slate-500 mb-3">Geser pin atau klik pada peta untuk menandai lokasi persisnya.</p>
                        <div id="map-picker" class="w-full h-64 rounded-xl border border-slate-200 z-0"></div>
                        <div id="coord-display" class="text-sm font-mono text-slate-500 mt-3 font-semibold bg-slate-50 p-3 rounded-lg border border-slate-100">Koordinat: Belum dipilih (Klik Peta)</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-6 border-t border-slate-100">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Volume / Kuantitas <span class="text-red-500">*</span></label>
                            <div class="flex gap-2">
                                <input type="number" name="volume_nilai" value="{{ old('volume_nilai', session('usulan_baru.volume_nilai') ?? '') }}" required placeholder="Contoh: 100" class="w-full rounded-xl border border-slate-300 bg-slate-50 text-sm px-4 py-2.5 focus:bg-white focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition">
                                <input type="text" name="volume_satuan" value="{{ old('volume_satuan', session('usulan_baru.volume_satuan') ?? '') }}" required placeholder="Satuan (m2, meter)" class="w-full rounded-xl border border-slate-300 bg-slate-50 text-sm px-4 py-2.5 focus:bg-white focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Estimasi Biaya (Opsional)</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-slate-500 text-sm font-bold">Rp</span>
                                </div>
                                {{-- Input visible: hanya untuk display, TANPA name --}}
                                <input type="text" id="estimasi_display" inputmode="numeric"
                                       value="{{ old('estimasi_harga_warga', session('usulan_baru.estimasi_harga_warga') ?? '') }}"
                                       placeholder="5.000.000"
                                       class="w-full pl-10 rounded-xl border border-slate-300 bg-slate-50 text-sm px-4 py-2.5 focus:bg-white focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition">
                                {{-- Input hidden: nilai mentah yang dikirim ke backend --}}
                                <input type="hidden" name="estimasi_harga_warga" id="estimasi_raw"
                                       value="{{ old('estimasi_harga_warga', session('usulan_baru.estimasi_harga_warga') ?? '') }}">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Lokasi Detail (Teks)</label>
                            <input type="text" name="lokasi_pekerjaan_teks" value="{{ old('lokasi_pekerjaan_teks', session('usulan_baru.lokasi_pekerjaan_teks') ?? '') }}" placeholder="Contoh: Depan Masjid RT 05" class="w-full rounded-xl border border-slate-300 bg-slate-50 text-sm px-4 py-2.5 focus:bg-white focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Kontak Person</label>
                            <input type="text" value="{{ auth()->user()->name }}" disabled class="w-full rounded-xl border border-slate-300 bg-slate-100 text-slate-500 text-sm px-4 py-2.5 cursor-not-allowed">
                        </div>
                    </div>

                    <div class="pt-6 border-t border-slate-100 flex flex-col-reverse sm:flex-row justify-between items-center gap-4">
                        <a href="{{ route('warga.usulan.input') }}" class="text-sm font-bold text-slate-500 hover:text-slate-700 transition flex items-center gap-2"><i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali</a>
                        <button type="submit" :disabled="submitting" class="w-full sm:w-auto bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-primary-600/30 transition disabled:opacity-50 flex items-center justify-center gap-2">
                            <span x-show="!submitting">Simpan & Kirim Usulan</span>
                            <span x-show="submitting" class="flex items-center gap-2"><i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Memproses...</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </main>

    @php
        // ✅ Menyiapkan label dinamis sesuai tenant
        $lblKec = function_exists('label_wilayah') ? label_wilayah() : 'Kecamatan';
        $lblKel = function_exists('label_kelurahan') ? label_kelurahan() : 'Kelurahan';
        $lblKam = function_exists('label_kampung') ? label_kampung() : 'Kampung';
    @endphp

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const defaultLat = -7.7956;
            const defaultLng = 110.3695;
            let map = L.map('map-picker').setView([defaultLat, defaultLng], 14);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);

            const customIcon = L.divIcon({
                className: 'custom-pin',
                html: `
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#EF4444" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="width: 36px; height: 36px; filter: drop-shadow(0px 3px 4px rgba(0,0,0,0.4));">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3" fill="#ffffff"></circle>
                    </svg>
                `,
                iconSize: [36, 36],
                iconAnchor: [18, 36] // ✅ Titik tengah bawah (X=18, Y=36) pas di ujung pin
            });

            let marker = L.marker([defaultLat, defaultLng], { icon: customIcon, draggable: true });
            const inputLokasi = document.getElementById('lokasi_pelapor');

            // ✅ VARIABEL BARU: Mencegah pin meloncat jika warga sudah interaksi duluan
            let userInteracted = false;

            const isEditMode = inputLokasi.value !== '' && inputLokasi.value !== 'null';
            
            if (!isEditMode) {
                inputLokasi.value = `POINT(${defaultLng} ${defaultLat})`;
                document.getElementById('coord-display').innerText = `Koordinat: ${defaultLat.toFixed(6)}, ${defaultLng.toFixed(6)}`;
            } else {
                const coords = inputLokasi.value.match(/POINT\(([^ ]+) ([^)]+)\)/);
                if (coords && coords.length === 3) {
                    const lng = parseFloat(coords[1]);
                    const lat = parseFloat(coords[2]);
                    marker.setLatLng([lat, lng]);
                    document.getElementById('coord-display').innerText = `Koordinat: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                    map.setView([lat, lng], 16);
                }
            }
            marker.addTo(map);

            function updateCoordinate(lat, lng) {
                inputLokasi.value = `POINT(${lng} ${lat})`;
                document.getElementById('coord-display').innerText = `Koordinat: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            }

            // ✅ Set userInteracted = true saat peta diklik atau pin digeser
            map.on('click', function(e) { 
                userInteracted = true;
                marker.setLatLng(e.latlng); 
                updateCoordinate(e.latlng.lat, e.latlng.lng); 
            });
            marker.on('dragend', function() { 
                userInteracted = true;
                const pos = marker.getLatLng(); 
                updateCoordinate(pos.lat, pos.lng); 
            });

            L.Control.geocoder({ defaultMarkGeocode: false, placeholder: 'Cari alamat...', errorMessage: 'Lokasi tidak ditemukan.', position: 'topleft', geocoder: L.Control.Geocoder.nominatim() }).on('markgeocode', function(e) {
                userInteracted = true;
                const bbox = e.geocode.bbox;
                const poly = L.polygon([bbox.getSouthEast(), bbox.getNorthEast(), bbox.getNorthWest(), bbox.getSouthWest()]);
                map.fitBounds(poly.getBounds());
                const center = e.geocode.center;
                marker.setLatLng([center.lat, center.lng]);
                updateCoordinate(center.lat, center.lng);
            }).addTo(map);

            const userKel = "{{ auth()->user()->wilayah->nama ?? '' }}".toLowerCase().trim();
            const userKec = "{{ auth()->user()->wilayah->induk->nama ?? '' }}".toLowerCase().trim();
            const userKam = "{{ auth()->user()->kampung?->nama ?? '' }}".toLowerCase().trim();
            const urlGeoKel = "{{ $urlGeoKelurahan }}";
            const urlGeoKec = "{{ $urlGeoKecamatan }}";
            const urlGeoKam = "{{ $urlGeoKampung }}";

            function normaliseName(s) {
                return String(s || '').toLowerCase().trim()
                    .replace(/^(kec\.?|kecamatan|kel\.?|kelurahan|kampung|kam\.?|padukuhan)\s+/i, '');
            }

            function getBoundaryName(props, tipe) {
                if (tipe === 'kelurahan') return props.KELURAHAN || props.kelurahan || props.NAMA_KEL || props.NAMA || props.nama || props.name || '';
                if (tipe === 'kecamatan') return props.KECAMATAN || props.kecamatan || props.kemantren || props.kapanewon || props.NAMA_KEC || props.NAMA || props.nama || props.name || '';
                if (tipe === 'kampung') return props.KAMPUNG || props.kampung || props.padukuhan || props.NAMA_KAMPUNG || props.NAMA || props.nama || props.name || '';
                return '';
            }

            function loadBoundary(url, tipe) {
                let lg = L.featureGroup();
                if (!url) return lg;
                fetch(url).then(res => res.json()).then(data => {
                    L.geoJSON(data, {
                        filter: function(f) {
                            const n = normaliseName(getBoundaryName(f.properties, tipe));
                            if (tipe === 'kelurahan') return !userKel || n === normaliseName(userKel);
                            if (tipe === 'kecamatan') return !userKec || n === normaliseName(userKec);
                            if (tipe === 'kampung') {
                                if (!userKam) return false; 
                                return n === normaliseName(userKam);
                            }
                            return true;
                        },
                        style: function() {
                            if (tipe === 'kampung') return { color: '#10B981', weight: 2.5, fillOpacity: 0.12, fillColor: '#10B981', dashArray: '6,4' };
                            if (tipe === 'kelurahan') return { color: '#3B82F6', weight: 2, fillOpacity: 0.05, fillColor: '#3B82F6' };
                            return { color: '#F59E0B', weight: 3, fillOpacity: 0.05, fillColor: '#F59E0B' };
                        },
                        onEachFeature: function(feature, layer) {
                            const nama = getBoundaryName(feature.properties, tipe);
                            if (!nama) return;
                            if (tipe === 'kampung') {
                                layer.bindTooltip('Kampung Anda: ' + nama, { permanent: false, direction: 'center', className: 'leaflet-tooltip-kampung' });
                            } else {
                                layer.bindTooltip(nama, { permanent: true, direction: 'center', className: 'leaflet-tooltip-custom' });
                            }
                        }
                    }).addTo(lg);
                }).catch(() => {});
                return lg;
            }

            const layerKam = loadBoundary(urlGeoKam, 'kampung');
            const layerKel = loadBoundary(urlGeoKel, 'kelurahan');
            const layerKec = loadBoundary(urlGeoKec, 'kecamatan');
            
            if (userKam) layerKam.addTo(map);
            layerKel.addTo(map);
            layerKec.addTo(map);

            const layersControl = {};
            layersControl["Batas {{ ucfirst(strtolower($lblKec)) }}"] = layerKec;
            layersControl["Batas {{ ucfirst(strtolower($lblKel)) }}"] = layerKel;
            if (userKam) {
                layersControl["Batas {{ ucfirst(strtolower($lblKam)) }} Anda"] = layerKam;
            }
            
            L.control.layers(null, layersControl, { position: 'topright' }).addTo(map);

            setTimeout(() => { map.invalidateSize(); }, 300);
            
            // ✅ LOGIKA BARU: Auto-zoom dan Pindahkan Pin ke Tengah Wilayah
            setTimeout(() => {
                // Jangan lakukan apapun jika sedang edit, atau warga sudah klik/geser peta
                if (isEditMode || userInteracted) return; 
                
                let targetBounds = null;
                if (layerKam.getLayers().length > 0) targetBounds = layerKam.getBounds();
                else if (layerKel.getLayers().length > 0) targetBounds = layerKel.getBounds();
                else if (layerKec.getLayers().length > 0) targetBounds = layerKec.getBounds();

                if (targetBounds) {
                    map.fitBounds(targetBounds, { padding: [30, 30], maxZoom: 16 });
                    
                    // Pindahkan pin ke titik tengah (center) dari batas wilayah
                    const center = targetBounds.getCenter();
                    marker.setLatLng(center);
                    updateCoordinate(center.lat, center.lng);
                }
            }, 700); 
        });

        document.addEventListener('DOMContentLoaded', function () {
            const display = document.getElementById('estimasi_display');
            const raw = document.getElementById('estimasi_raw');
            if (!display || !raw) return;

            // Format awal jika ada nilai dari session/old (misal saat edit usulan)
            if (raw.value && !isNaN(raw.value)) {
                display.value = new Intl.NumberFormat('id-ID').format(parseInt(raw.value, 10));
            }

            // Saat user mengetik: format ulang dan sinkronkan ke hidden
            display.addEventListener('input', function (e) {
                // Ambil HANYA digit (hapus titik, koma, spasi, huruf)
                const digits = e.target.value.replace(/\D/g, '');
                raw.value = digits; // simpan angka mentah ke hidden
                e.target.value = digits ? new Intl.NumberFormat('id-ID').format(parseInt(digits, 10)) : '';
            });

            // Pastikan saat submit, hidden berisi nilai valid
            display.closest('form').addEventListener('submit', function () {
                if (!raw.value || raw.value === '') raw.value = '0';
            });
        });
    </script>
    @endpush
</x-layouts.publik>