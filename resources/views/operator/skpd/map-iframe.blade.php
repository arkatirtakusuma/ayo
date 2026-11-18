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
            const wkt    = "{{ $lokasiWkt ?? '' }}";
            const geoKel = "{{ $urlGeoKelurahan ?? '' }}";
            const geoKec = "{{ $urlGeoKecamatan ?? '' }}";
            const geoKam = "{{ $urlGeoKampung ?? '' }}";
            const fKel   = "{{ $namaKelurahan ?? '' }}";
            const fKec   = "{{ $namaKecamatan ?? '' }}";
            const fKam   = "{{ $namaKampung ?? '' }}";

            // Inisialisasi Peta
            var map = L.map('map').setView([-7.7956, 110.3695], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            var layerKam = L.featureGroup();
            var layerKel = L.featureGroup();
            var layerKec = L.featureGroup();

            function normaliseName(s) {
                if (!s) return '';
                return String(s).toLowerCase()
                    .replace(/^kec\.\s*/i, '').replace(/^kel\.\s*/i, '')
                    .replace(/^kecamatan\s+/i, '').replace(/^kelurahan\s+/i, '')
                    .replace(/^kampung\s+/i, '')
                    .trim();
            }

            function getBoundaryName(props, tipe) {
                let keys = [];
                if (tipe === 'kelurahan') {
                    keys = ['KELURAHAN', 'kelurahan', 'NAMA_KEL', 'WADMKD', 'NAMOBJ', 'NAMA', 'nama', 'name'];
                } else if (tipe === 'kecamatan') {
                    keys = ['KECAMATAN', 'kecamatan', 'NAMA_KEC', 'WADMKC', 'NAMOBJ', 'NAMA', 'nama', 'name'];
                } else if (tipe === 'kampung') {
                    keys = ['KAMPUNG', 'kampung', 'NAMA_KAM', 'NAMOBJ', 'NAMA', 'nama', 'name'];
                }
                for (const k of keys) { if (props[k]) return props[k]; }
                return null;
            }

            function loadBoundary(url, featureGroup, tipeWilayah) {
                if (!url) return Promise.resolve();
                return fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(geojson => {
                        if (!geojson || !geojson.features) return;
                        
                        let styleColor = '#2563EB'; // Biru (Kelurahan)
                        let styleDash = null;
                        let styleWeight = 1.5;
                        
                        if (tipeWilayah === 'kecamatan') {
                            styleColor = '#EA580C'; styleDash = '6,4'; styleWeight = 3;
                        } else if (tipeWilayah === 'kampung') {
                            styleColor = '#10B981'; styleDash = '5,5'; styleWeight = 2;
                        }

                        L.geoJSON(geojson, {
                            style: {
                                color: styleColor, weight: styleWeight,
                                fillOpacity: 0.05, fillColor: styleColor, dashArray: styleDash,
                            },
                            filter: function (feature) {
                                if (tipeWilayah === 'kampung') {
                                    if (fKam) return normaliseName(getBoundaryName(feature.properties, 'kampung')) === normaliseName(fKam);
                                    return true;
                                }
                                if (tipeWilayah === 'kelurahan') {
                                    if (fKel) return normaliseName(getBoundaryName(feature.properties, 'kelurahan')) === normaliseName(fKel);
                                    if (fKec) return normaliseName(getBoundaryName(feature.properties, 'kecamatan')) === normaliseName(fKec);
                                    return true;
                                }
                                if (tipeWilayah === 'kecamatan') {
                                    if (fKec) return normaliseName(getBoundaryName(feature.properties, 'kecamatan')) === normaliseName(fKec);
                                    return true;
                                }
                                return true;
                            },
                            onEachFeature: function (feature, layer) {
                                const nama = getBoundaryName(feature.properties, tipeWilayah);
                                if (nama) layer.bindTooltip(nama, { sticky: true, className: 'boundary-tooltip' });
                            },
                        }).addTo(featureGroup);
                    })
                    .catch(err => console.error('Gagal load geojson:', err));
            }

            Promise.all([
                loadBoundary(geoKam, layerKam, 'kampung'),
                loadBoundary(geoKel, layerKel, 'kelurahan'),
                loadBoundary(geoKec, layerKec, 'kecamatan')
            ]).then(() => {
                // Urutan addTo: Kampung (bawah) -> Kelurahan -> Kecamatan (atas)
                layerKam.addTo(map);
                layerKel.addTo(map);
                layerKec.addTo(map);
                layerKec.eachLayer(l => l.bringToFront()); 

                // Tambahkan Layer Control (Kanan Atas)
                L.control.layers(null, {
                    'Batas Kampung': layerKam,
                    'Batas Kelurahan': layerKel,
                    'Batas Kecamatan': layerKec,
                }, { position: 'topright', collapsed: false }).addTo(map);

                // Gambar Marker Pin & Zoom
                if (wkt) {
                    const coords = wkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
                    if (coords && coords.length === 3) {
                        const lng = parseFloat(coords[1]);
                        const lat = parseFloat(coords[2]);
                        
                        L.marker([lat, lng]).addTo(map);
                        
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