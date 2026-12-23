<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Form Iframe</title>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" />

    <style>
        body, html { margin: 0; padding: 0; height: 100%; width: 100%; }
        #map { height: 100%; width: 100%; z-index: 1; }
        .leaflet-container img { max-width: none !important; max-height: none !important; }
        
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

        /* Jarak agar tombol cari dan zoom tidak menumpuk */
        .leaflet-topleft .leaflet-control-geocoder {
            margin-bottom: 10px !important;
        }
    </style>
</head>
<body>

    <div id="map"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
    <script>
        // ============ 1. PARAMETER URL ============
        const qs = new URLSearchParams(window.location.search);
        const geoKel = qs.get('geo_kel');
        const geoKec = qs.get('geo_kec');
        const geoKam = qs.get('geo_kam'); // <-- BARU
        const fKel   = qs.get('f_kel') || '';
        const fKec   = qs.get('f_kec') || '';
        const fKam   = qs.get('f_kam') || ''; // <-- BARU

        // ============ 2. INISIALISASI PETA ============
        var map = L.map('map', { zoomControl: false }).setView([-7.7956, 110.3695], 13);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.control.zoom({ position: 'topleft' }).addTo(map);

        L.Control.geocoder({
            defaultMarkGeocode: false,
            position: 'topleft',
            placeholder: 'Cari alamat...',
        }).on('markgeocode', function (e) {
            map.fitBounds(e.geocode.bbox);
        }).addTo(map);

        // ============ 3. VARIABEL MARKER & LAYER ============
        var currentMarker = null;
        var layerKam = L.featureGroup(); // <-- BARU
        var layerKel = L.featureGroup();
        var layerKec = L.featureGroup();

        // ============ 4. FUNGSI MENEMPATKAN MARKER ============
        function placeMarker(lat, lng) {
            if (currentMarker) map.removeLayer(currentMarker);
            currentMarker = L.marker([lat, lng], { draggable: true }).addTo(map);
            map.setView([lat, lng], 18);
            window.parent.postMessage({ type: 'SET_COORDINATE', lat: lat, lng: lng }, '*');
            currentMarker.on('dragend', function (e) {
                var pos = e.target.getLatLng();
                window.parent.postMessage({ type: 'SET_COORDINATE', lat: pos.lat, lng: pos.lng }, '*');
            });
        }

        // ============ 5. LISTENER KLIK PETA & PESAN DARI PARENT ============
        map.on('click', function(e) { placeMarker(e.latlng.lat, e.latlng.lng); });

        window.addEventListener('message', function(event) {
            if (event.data && event.data.type === 'set_coordinate') {
                placeMarker(event.data.lat, event.data.lng);
            }
        });

        // ============ 6. LOAD GEOJSON (BATAS WILAYAH) ============
        function normaliseName(s) {
            if (!s) return '';
            return String(s).toLowerCase()
                .replace(/^kec\.\s*/i, '').replace(/^kel\.\s*/i, '')
                .replace(/^kecamatan\s+/i, '').replace(/^kelurahan\s+/i, '')
                .replace(/^kampung\s+/i, '') // <-- BARU
                .trim();
        }

        function getBoundaryName(props, tipe) {
            if (!props) return null;

            const aliases = {
                kelurahan: [
                    'kelurahan',
                    'kalurahan',
                    'desa',
                    'nama_kel',
                    'nama_kalurahan',
                    'wadmkd',
                    'kelurahan_'
                ],
                kecamatan: [
                    'kecamatan',
                    'kemantren',
                    'kapanewon',
                    'nama_kec',
                    'nama_kemantren',
                    'nama_kapanewon',
                    'wadmkc'
                ],
                kampung: [
                    'kampung',
                    'padukuhan',
                    'dusun',
                    'lingkungan',
                    'nama_kampung',
                    'nama_padukuhan',
                    'namobj',
                    'nama',
                    'name'
                ]
            };

            const keys = aliases[tipe] || [];
            const propertyMap = {};

            Object.keys(props).forEach(key => {
                propertyMap[key.toLowerCase()] = props[key];
            });

            for (const key of keys) {
                const value = propertyMap[key.toLowerCase()];

                if (value !== undefined && value !== null && String(value).trim() !== '') {
                    return value;
                }
            }

            return null;
        }

        function loadBoundary(url, featureGroup, tipeWilayah) {
            if (!url) return Promise.resolve();
            return fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(geojson => {
                    if (!geojson || !geojson.features) return;
                    
                    // Set Style berdasarkan tipe wilayah
                    let styleColor = '#2563EB'; // Default Biru (Kelurahan)
                    let styleDash = null;
                    let styleWeight = 1.5;
                    
                    if (tipeWilayah === 'kecamatan') {
                        styleColor = '#EA580C'; // Oranye
                        styleDash = '6,4';
                        styleWeight = 3;
                    } else if (tipeWilayah === 'kampung') { // <-- BARU
                        styleColor = '#10B981'; // Hijau
                        styleDash = '5,5';
                        styleWeight = 2;
                    }

                    L.geoJSON(geojson, {
                        style: {
                            color: styleColor,
                            weight: styleWeight,
                            fillOpacity: 0.05,
                            fillColor: styleColor,
                            dashArray: styleDash,
                        },
                        filter: function (feature) {
                            if (tipeWilayah === 'kampung') {
                                const props = feature.properties || {};
                                // Prioritas 1: filter berdasarkan nama Kampung
                                if (fKam) {
                                    return normaliseName(props.kampung) === normaliseName(fKam);
                                }
                                // Prioritas 2: filter berdasarkan Kelurahan
                                if (fKel) {
                                    return normaliseName(props.kelurahan) === normaliseName(fKel);
                                }
                                // Prioritas 3: filter berdasarkan Kemantren/Kecamatan
                                if (fKec) {
                                    return normaliseName(props.kemantren) === normaliseName(fKec);
                                }
                                // Jika tidak ada identitas wilayah induk, jangan tampilkan semua kampung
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

        // ============ 7. EKSEKUSI, LAYER CONTROL & AUTO-ZOOM ============
        Promise.all([
            loadBoundary(geoKam, layerKam, 'kampung'), // <-- Tambah Kampung
            loadBoundary(geoKel, layerKel, 'kelurahan'),
            loadBoundary(geoKec, layerKec, 'kecamatan')
        ]).then(() => {
            // ✅ PENTING: Urutan AddTo menentukan tumpukan (Z-index)
            // Kampung ditambahkan duluan agar berada di bawah Kelurahan/Kecamatan
            layerKam.addTo(map);
            layerKel.addTo(map);
            layerKec.addTo(map);
            
            // Bawa Kecamatan ke paling depan (atas)
            layerKec.eachLayer(l => l.bringToFront());

            // ✅ LAYER CONTROL (Kampung paling atas list)
            L.control.layers(null, {
                'Batas Kampung': layerKam,      // <-- BARU
                'Batas Kelurahan': layerKel,
                'Batas Kecamatan': layerKec,
            }, { position: 'topright', collapsed: false }).addTo(map);

            // Auto-zoom
            setTimeout(() => {
                if (!currentMarker) {
                    if (fKam && layerKam.getLayers().length > 0) { // <-- BARU
                        map.fitBounds(layerKam.getBounds(), { padding: [20, 20] });
                    } else if (fKel && layerKel.getLayers().length > 0) {
                        map.fitBounds(layerKel.getBounds(), { padding: [20, 20] });
                    } else if (fKec && layerKec.getLayers().length > 0) {
                        map.fitBounds(layerKec.getBounds(), { padding: [20, 20] });
                    }
                }
            }, 300);
        });

        setTimeout(() => { map.invalidateSize(); }, 200);
    </script>
</body>
</html>