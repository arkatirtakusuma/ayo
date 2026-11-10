<x-layouts.publik title="Konfirmasi Usulan — AYO">
    
    @push('styles')
        <!-- Leaflet CSS -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <!-- Leaflet Geocoder CSS -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" />
        <style>
            #map-picker { z-index: 0; }
            /* Styling Tooltip Batas Wilayah */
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
        </style>
    @endpush

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Konfirmasi Detail Usulan</h1>
            <p class="text-sm text-slate-500">Tentukan titik lokasi peta dan lengkapi data usulan Anda.</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-xl text-sm text-red-800 dark:text-red-400">
                @foreach ($errors->all() as $error)<div>• {{ $error }}</div>@endforeach
            </div>
        @endif

        <form action="{{ route('warga.usulan.simpan') }}" method="POST" 
              x-data="{ submitting: false }" 
              @submit="submitting = true" 
              class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
            @csrf
            
            {{-- Hidden Inputs (Dibutuhkan oleh Controller) --}}
            <input type="hidden" name="id_item_kamus" value="{{ session('usulan_baru.id_kamus') }}">
            <input type="hidden" name="lokasi_pelapor" id="lokasi_pelapor" value="{{ old('lokasi_pelapor') }}" required>
            <input type="hidden" name="contact_person" value="{{ auth()->user()->name }}">
            <input type="hidden" name="contact_hp" value="{{ auth()->user()->no_hp }}">

            <!-- Ringkasan Usulan -->
            <div class="bg-slate-50 dark:bg-white/5 rounded-xl p-4 border border-slate-100 dark:border-white/5 mb-6">
                <div class="text-xs text-slate-500 mb-1">Ringkasan Permasalahan:</div>
                <div class="text-sm font-semibold text-slate-800 dark:text-slate-200 line-clamp-2 italic">"{{ session('usulan_baru.permasalahan') ?? 'Permasalahan...' }}"</div>
            </div>

            <!-- 1. PETA LOKASI -->
            <div>
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                    Tentukan Titik Lokasi <span class="text-red-500">*</span>
                </label>
                <p class="text-xs text-slate-500 mb-3">Geser pin atau klik pada peta untuk menandai lokasi persisnya.</p>
                <div id="map-picker" class="w-full h-64 rounded-xl border border-slate-300 dark:border-white/10 z-0"></div>
                <div id="coord-display" class="text-sm font-mono text-slate-500 mt-3">Koordinat: Belum dipilih (Klik Peta)</div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-4 border-t border-slate-200 dark:border-white/10">
                <!-- 2. VOLUME -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Volume / Kuantitas <span class="text-red-500">*</span></label>
                    <div class="flex gap-2">
                        <input type="number" name="volume_nilai" value="{{ old('volume_nilai') }}" required placeholder="Contoh: 100" class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                        <input type="text" name="volume_satuan" value="{{ old('volume_satuan') }}" required placeholder="Satuan (m2, meter)" class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                    </div>
                </div>

                <!-- 3. HARGA -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Estimasi Biaya (Opsional)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <span class="text-slate-500 text-sm">Rp</span>
                        </div>
                        <input type="number" name="estimasi_harga_warga" value="{{ old('estimasi_harga_warga') }}" placeholder="Contoh: 5000000" class="w-full pl-9 rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                    </div>
                </div>

                <!-- 4. LOKASI TEKS -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Lokasi Detail (Teks)</label>
                    <input type="text" name="lokasi_pekerjaan_teks" value="{{ old('lokasi_pekerjaan_teks') }}" placeholder="Contoh: Depan Masjid RT 05" class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                </div>

                <!-- 5. KONTAK (Sudah ada di hidden input, tapi ditampilkan agar user yakin) -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Kontak Person</label>
                    <input type="text" value="{{ auth()->user()->name }}" disabled class="w-full rounded-xl border-slate-300 dark:border-white/10 bg-slate-100 dark:bg-white/10 text-slate-500 text-sm px-4 py-2.5 cursor-not-allowed">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 dark:border-white/10 flex justify-between items-center">
                <a href="{{ route('warga.usulan.input') }}" class="text-sm font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300">← Kembali</a>
                <button type="submit" :disabled="submitting" class="bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 px-8 rounded-xl shadow-md transition disabled:opacity-50">
                    <span x-show="!submitting">Simpan & Kirim Usulan</span>
                    <span x-show="submitting" class="flex items-center gap-2"><i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Memproses...</span>
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Setup Peta
            const defaultLat = -7.7956;
            const defaultLng = 110.3695;

            let map = L.map('map-picker').setView([defaultLat, defaultLng], 14);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            // 2. Setup Marker
            const customIcon = L.divIcon({
                className: 'custom-pin',
                html: "<div style='background-color:#2563EB; width:20px; height:20px; border-radius:50%; border:3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.4);'></div>",
                iconSize: [20, 20],
                iconAnchor: [10, 10]
            });

            let marker = L.marker([defaultLat, defaultLng], { icon: customIcon, draggable: true });
            const inputLokasi = document.getElementById('lokasi_pelapor');

            // Default value
            inputLokasi.value = `POINT(${defaultLng} ${defaultLat})`;
            document.getElementById('coord-display').innerText = `Koordinat: ${defaultLat.toFixed(6)}, ${defaultLng.toFixed(6)}`;
            marker.addTo(map);

            function updateCoordinate(lat, lng) {
                inputLokasi.value = `POINT(${lng} ${lat})`;
                document.getElementById('coord-display').innerText = `Koordinat: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            }

            map.on('click', function(e) {
                const lat = e.latlng.lat;
                const lng = e.latlng.lng;
                marker.setLatLng([lat, lng]);
                updateCoordinate(lat, lng);
            });

            marker.on('dragend', function(e) {
                const position = marker.getLatLng();
                updateCoordinate(position.lat, position.lng);
            });

            // 3. Fitur Pencarian (Geocoder)
            L.Control.geocoder({
                defaultMarkGeocode: false,
                placeholder: 'Cari alamat / tempat...',
                errorMessage: 'Lokasi tidak ditemukan.',
                position: 'topleft',
                geocoder: L.Control.Geocoder.nominatim()
            }).on('markgeocode', function(e) {
                const bbox = e.geocode.bbox;
                const poly = L.polygon([
                    bbox.getSouthEast(), bbox.getNorthEast(), bbox.getNorthWest(), bbox.getSouthWest()
                ]);
                map.fitBounds(poly.getBounds());
                const center = e.geocode.center;
                marker.setLatLng([center.lat, center.lng]);
                updateCoordinate(center.lat, center.lng);
            }).addTo(map);

            // 4. Load Batas Wilayah (GeoJSON)
            const userKel = "{{ auth()->user()->wilayah->nama ?? '' }}".toLowerCase().trim();
            const userKec = "{{ auth()->user()->wilayah->induk->nama ?? '' }}".toLowerCase().trim();
            
            // ✅ GUNAKAN VARIABEL DARI CONTROLLER
            const urlGeoKel = "{{ $urlGeoKelurahan }}";
            const urlGeoKec = "{{ $urlGeoKecamatan }}";

            function loadBoundary(url, color, weight, tipe) {
                if (!url) return L.featureGroup(); // ✅ Ubah ke featureGroup
                let lg = L.featureGroup();         // ✅ Ubah ke featureGroup
                
                fetch(url).then(res => res.json()).then(data => {
                    L.geoJSON(data, {
                        filter: function(f) {
                            if (tipe === 'kelurahan' && userKel) return (f.properties.KELURAHAN || '').toLowerCase().trim() === userKel;
                            if (tipe === 'kecamatan' && userKec) {
                                let fKec = (f.properties.KECAMATAN || '').toLowerCase().trim().replace(/^(kec\.?|kecamatan)\s+/i, '');
                                return fKec === userKec;
                            }
                            return true;
                        },
                        style: { color: color, weight: weight, fillOpacity: 0.05, fillColor: color },
                        onEachFeature: function(feature, layer) {
                            let nama = feature.properties.KELURAHAN || feature.properties.KECAMATAN;
                            if (nama) layer.bindTooltip(nama, { permanent: true, direction: 'center', className: 'leaflet-tooltip-custom' });
                        }
                    }).addTo(lg);
                }).catch(() => {});
                return lg;
            }

            const layerKel = loadBoundary(urlGeoKel, '#3B82F6', 2, 'kelurahan');
            const layerKec = loadBoundary(urlGeoKec, '#F59E0B', 3, 'kecamatan');

            layerKec.addTo(map);
            layerKel.addTo(map);

            // ✅ TAMBAHKAN LAYER CONTROL
            const overlayMaps = {
                "Batas Kelurahan": layerKel,
                "Batas Kecamatan": layerKec
            };
            L.control.layers(null, overlayMaps, { position: 'topright' }).addTo(map);

            setTimeout(() => { map.invalidateSize(); }, 300);
            
            // Peta otomatis zoom ke wilayah user
            setTimeout(() => {
                if (layerKel.getLayers().length > 0) map.fitBounds(layerKel.getBounds());
                else if (layerKec.getLayers().length > 0) map.fitBounds(layerKec.getBounds());
            }, 500);
        });
    </script>
    @endpush
</x-layouts.publik>