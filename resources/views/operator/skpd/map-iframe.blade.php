<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        html, body { margin: 0; padding: 0; height: 100%; width: 100%; overflow: hidden; }
        #map { height: 100vh; width: 100vw; }
        .leaflet-container img { max-width: none !important; max-height: none !important; }
        
        /* Styling Tooltip Batas Wilayah */
        .boundary-tooltip {
            background: rgba(37, 99, 235, 0.95);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }
        .boundary-tooltip::before { border-top-color: rgba(37, 99, 235, 0.95) !important; }
    </style>
</head>
<body>
    <div id="map"></div>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const wkt = "{{ $lokasiWkt }}";
            const geoKel = "{{ $urlGeoKelurahan }}";
            const geoKec = "{{ $urlGeoKecamatan }}";

            // Inisialisasi Peta
            var map = L.map('map').setView([-7.7956, 110.3695], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            // Layer Groups untuk Batas Wilayah
            var layerKel = L.featureGroup();
            var layerKec = L.featureGroup();

            // Helper untuk membaca nama dari GeoJSON
            function getBoundaryName(props, tipe) {
                const keys = tipe === 'kelurahan'
                    ? ['KELURAHAN', 'kelurahan', 'NAMA_KEL', 'NAMA', 'nama', 'name']
                    : ['KECAMATAN', 'kecamatan', 'NAMA_KEC', 'NAMA', 'nama', 'name'];
                for (const k of keys) { if (props[k]) return props[k]; }
                return null;
            }

            // Fungsi Memuat Batas Wilayah
            function loadBoundary(url, featureGroup, tipeWilayah) {
                if (!url) return Promise.resolve();
                return fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(geojson => {
                        if (!geojson || !geojson.features) return;
                        L.geoJSON(geojson, {
                            style: {
                                color: tipeWilayah === 'kecamatan' ? '#EA580C' : '#2563EB',
                                weight: tipeWilayah === 'kecamatan' ? 3 : 1.5,
                                fillOpacity: 0.05,
                                fillColor: tipeWilayah === 'kecamatan' ? '#EA580C' : '#2563EB',
                                dashArray: tipeWilayah === 'kecamatan' ? '6,4' : null,
                            },
                            onEachFeature: function (feature, layer) {
                                const nama = getBoundaryName(feature.properties, tipeWilayah);
                                if (nama) layer.bindTooltip(nama, { sticky: true, className: 'boundary-tooltip' });
                            },
                        }).addTo(featureGroup);
                    })
                    .catch(err => console.error('Gagal load geojson:', err));
            }

            // Eksekusi Pemuatan Peta
            Promise.all([
                loadBoundary(geoKel, layerKel, 'kelurahan'),
                loadBoundary(geoKec, layerKec, 'kecamatan')
            ]).then(() => {
                // Masukkan layer ke peta
                layerKel.addTo(map);
                layerKec.addTo(map);
                layerKec.eachLayer(l => l.bringToFront()); // Kecamatan di atas

                // ✅ TAMBAHKAN CHECKBOX LAYER CONTROL (Kanan Atas)
                L.control.layers(null, {
                    'Batas Kelurahan': layerKel,
                    'Batas Kecamatan': layerKec,
                }, { 
                    position: 'topright', 
                    collapsed: false // Langsung terbuka tanpa harus diklik
                }).addTo(map);

                // Gambar Marker Pin & Zoom
                if (wkt) {
                    const coords = wkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
                    if (coords && coords.length === 3) {
                        const lng = parseFloat(coords[1]);
                        const lat = parseFloat(coords[2]);
                        
                        // ✅ Gunakan marker default (Pin)
                        L.marker([lat, lng]).addTo(map);
                        
                        // Auto zoom ke titik tersebut setelah layer dimuat
                        setTimeout(() => {
                            map.setView([lat, lng], 17);
                            map.invalidateSize();
                        }, 300);
                    }
                }
            });
        });
    </script>
</body>
</html>