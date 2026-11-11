<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Peta Lokasi</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body, html { margin: 0; padding: 0; height: 100%; width: 100%; background: #f8fafc; }
        #map { height: 100%; width: 100%; z-index: 1; }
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
        }
        .boundary-tooltip::before { border-top-color: rgba(37, 99, 235, 0.95) !important; }
    </style>
</head>
<body>
    <div id="map"></div>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        var lokasiWkt = "{{ $lokasiWkt }}";
        var geoKel = "{{ $urlGeoKelurahan }}";
        var geoKec = "{{ $urlGeoKecamatan }}";

        // 1. Inisialisasi Map
        var map = L.map('map').setView([-7.7956, 110.3695], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        var layerKel = L.featureGroup();
        var layerKec = L.featureGroup();

        // 2. Helper untuk membaca nama properti GeoJSON
        function getBoundaryName(props, tipe) {
            const keys = tipe === 'kelurahan'
                ? ['KELURAHAN', 'kelurahan', 'NAMA_KEL', 'NAMA', 'nama', 'name']
                : ['KECAMATAN', 'kecamatan', 'NAMA_KEC', 'NAMA', 'nama', 'name'];
            for (const k of keys) { if (props[k]) return props[k]; }
            return null;
        }

        // 3. Fungsi Memuat Batas Wilayah
        function loadBoundary(url, featureGroup, tipe) {
            if (!url) return Promise.resolve();
            return fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(geojson => {
                    if (!geojson || !geojson.features) return;
                    L.geoJSON(geojson, {
                        style: {
                            color: tipe === 'kecamatan' ? '#EA580C' : '#2563EB',
                            weight: tipe === 'kecamatan' ? 3 : 1.5,
                            fillOpacity: 0.05,
                            fillColor: tipe === 'kecamatan' ? '#EA580C' : '#2563EB',
                            dashArray: tipe === 'kecamatan' ? '6,4' : null,
                        },
                        onEachFeature: function (feature, layer) {
                            const nama = getBoundaryName(feature.properties, tipe);
                            if (nama) layer.bindTooltip(nama, { sticky: true, className: 'boundary-tooltip' });
                        },
                    }).addTo(featureGroup);
                })
                .catch(err => console.error('Gagal load geojson:', err));
        }

        // 4. Eksekusi Load, Layer Control, dan Marker
        Promise.all([
            loadBoundary(geoKel, layerKel, 'kelurahan'),
            loadBoundary(geoKec, layerKec, 'kecamatan')
        ]).then(() => {
            layerKel.addTo(map);
            layerKec.addTo(map);
            layerKec.eachLayer(l => l.bringToFront());

            // ✅ Checkbox Layer Control
            L.control.layers(null, {
                'Batas Kelurahan': layerKel,
                'Batas Kecamatan': layerKec,
            }, { position: 'topright', collapsed: false }).addTo(map);

            // ✅ Tampilkan Marker Pin & Zoom
            if (lokasiWkt) {
                var coords = lokasiWkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
                if (coords && coords.length === 3) {
                    var lng = parseFloat(coords[1]);
                    var lat = parseFloat(coords[2]);
                    
                    // Gunakan marker default (Pin) Leaflet
                    L.marker([lat, lng]).addTo(map);
                    
                    setTimeout(function() { 
                        map.setView([lat, lng], 16);
                        map.invalidateSize(); 
                    }, 200);
                }
            }
        });
    </script>
</body>
</html>