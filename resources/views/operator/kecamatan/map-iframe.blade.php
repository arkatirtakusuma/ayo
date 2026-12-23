<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        html, body { margin: 0; padding: 0; height: 100%; width: 100%; overflow: hidden; }
        #map { height: 100vh; width: 100vw; }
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
        document.addEventListener('DOMContentLoaded', function() {
            const wkt    = "{{ $lokasiWkt ?? '' }}";
            const geoKel = "{{ $urlGeoKelurahan ?? '' }}";
            const geoKec = "{{ $urlGeoKecamatan ?? '' }}";
            const geoKam = "{{ $urlGeoKampung ?? '' }}"; // <-- BARU
            const fKel   = "{{ $namaKelurahan ?? '' }}";
            const fKec   = "{{ $namaKecamatan ?? '' }}";
            const fKam   = "{{ $namaKampung ?? '' }}";   // <-- BARU

            let pinLatLng = null;
            if (wkt) {
                const coords = wkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
                if (coords && coords.length === 3) {
                    pinLatLng = [parseFloat(coords[2]), parseFloat(coords[1])];
                }
            }

            const initialCenter = pinLatLng || [-7.7956, 110.3695];
            const initialZoom   = pinLatLng ? 17 : 13;
            const map = L.map('map').setView(initialCenter, initialZoom);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            const layerKam = L.featureGroup(); // <-- BARU
            const layerKel = L.featureGroup();
            const layerKec = L.featureGroup();

            function normaliseName(s) {
                if (!s) return '';
                return String(s).toLowerCase()
                    .replace(/^kec\.\s*/i, '').replace(/^kel\.\s*/i, '')
                    .replace(/^kecamatan\s+/i, '').replace(/^kelurahan\s+/i, '')
                    .replace(/^kampung\s+/i, '') // <-- BARU
                    .trim();
            }

            function getBoundaryName(props, tipe) {
                let keys = [];
                if (tipe === 'kelurahan') {
                    keys = ['KELURAHAN', 'kelurahan', 'NAMA_KEL', 'WADMKD', 'NAMOBJ', 'NAMA', 'nama', 'name'];
                } else if (tipe === 'kecamatan') {
                    keys = ['KECAMATAN', 'kecamatan', 'NAMA_KEC', 'WADMKC', 'NAMOBJ', 'NAMA', 'nama', 'name'];
                } else if (tipe === 'kampung') { // <-- BARU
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
                        
                        let styleColor = '#2563EB'; 
                        let styleDash = null;
                        let styleWeight = 1.5;
                        
                        if (tipeWilayah === 'kecamatan') {
                            styleColor = '#EA580C'; styleDash = '6,4'; styleWeight = 3;
                        } else if (tipeWilayah === 'kampung') { // <-- BARU
                            styleColor = '#10B981'; styleDash = '5,5'; styleWeight = 2;
                        }

                        L.geoJSON(geojson, {
                            style: {
                                color: styleColor, weight: styleWeight,
                                fillOpacity: 0.05, fillColor: styleColor, dashArray: styleDash,
                            },
                            filter: function (feature) {
                                if (tipeWilayah === 'kampung') {
                                    const props = feature.properties || {};
                                    // Prioritas 1: filter berdasarkan nama Kampung
                                    if (fKam) {
                                        return normaliseName(props.kampung) === normaliseName(fKam);
                                    }
                                    // Prioritas 2: filter berdasarkan nama Kelurahan
                                    if (fKel) {
                                        return normaliseName(props.kelurahan) === normaliseName(fKel);
                                    }
                                    // Prioritas 3: filter berdasarkan nama Kemantren
                                    if (fKec) {
                                        return normaliseName(props.kemantren) === normaliseName(fKec);
                                    }
                                    // Jika tidak ada parameter wilayah, jangan tampilkan seluruh Kampung
                                    return false;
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
                loadBoundary(geoKam, layerKam, 'kampung'), // <-- Tambah Kampung
                loadBoundary(geoKel, layerKel, 'kelurahan'),
                loadBoundary(geoKec, layerKec, 'kecamatan')
            ]).then(() => {
                layerKam.addTo(map);
                layerKel.addTo(map);
                layerKec.addTo(map);
                layerKec.eachLayer(l => l.bringToFront());

                L.control.layers(null, {
                    'Batas Kampung': layerKam,      // <-- BARU
                    'Batas Kelurahan': layerKel,
                    'Batas Kecamatan': layerKec,
                }, { position: 'topright', collapsed: true }).addTo(map);

                if (!pinLatLng) {
                    setTimeout(() => {
                        if (fKam && layerKam.getLayers().length > 0) { // <-- BARU
                            map.fitBounds(layerKam.getBounds(), { padding: [20, 20] });
                        } else if (layerKel.getLayers().length > 0) {
                            map.fitBounds(layerKel.getBounds(), { padding: [20, 20] });
                        } else if (layerKec.getLayers().length > 0) {
                            map.fitBounds(layerKec.getBounds(), { padding: [20, 20] });
                        }
                    }, 300);
                }
            });

            if (pinLatLng) L.marker(pinLatLng).addTo(map);
            setTimeout(() => { map.invalidateSize(); }, 200);
        });
    </script>
</body>
</html>