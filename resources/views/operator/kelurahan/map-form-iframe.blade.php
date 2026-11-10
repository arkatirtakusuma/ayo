<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" />
    <style>
        html, body { margin: 0; padding: 0; height: 100%; width: 100%; overflow: hidden; }
        #map { height: 100vh; width: 100vw; cursor: crosshair; }
        
        .leaflet-control-geocoder {
            border-radius: 8px !important;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1) !important;
            border: none !important;
        }
        .leaflet-control-geocoder-form input {
            border-radius: 8px !important;
            padding: 8px 12px !important;
            font-family: inherit !important;
            width: 250px !important;
        }
        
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
</head>
<body>
    <div id="map"></div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const defaultLat = -7.7956;
            const defaultLng = 110.3695;

            // 1. Inisialisasi Peta
            const map = L.map('map').setView([defaultLat, defaultLng], 14);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            // 2. Siapkan Marker
            const customIcon = L.divIcon({
                className: 'custom-pin',
                html: "<div style='background-color:#2563EB; width:16px; height:16px; border-radius:50%; border:3px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.4);'></div>",
                iconSize: [16, 16],
                iconAnchor: [8, 8]
            });

            let marker = null;

            function updateMarker(lat, lng) {
                if (marker) {
                    marker.setLatLng([lat, lng]);
                } else {
                    marker = L.marker([lat, lng], { icon: customIcon }).addTo(map);
                }

                window.parent.postMessage({ type: 'SET_COORDINATE', lat: lat, lng: lng }, '*');
            }

            map.on('click', function(e) {
                updateMarker(e.latlng.lat, e.latlng.lng);
            });

            // 3. Fitur Pencarian (Geocoder)
            L.Control.geocoder({
                defaultMarkGeocode: false,
                placeholder: 'Cari lokasi atau alamat...',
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
                updateMarker(center.lat, center.lng);
            }).addTo(map);

            // 4. Load Batas Wilayah (GeoJSON) via Parameter
            const urlParams = new URLSearchParams(window.location.search);
            const urlGeoKel = urlParams.get('geo_kel');
            const urlGeoKec = urlParams.get('geo_kec');
            const fKel = urlParams.get('f_kel');
            const fKec = urlParams.get('f_kec');

            function loadBoundary(url, color, weight, tipe) {
                if (!url) return L.featureGroup(); // ✅ Ubah ke featureGroup
                let lg = L.featureGroup();         // ✅ Ubah ke featureGroup
                
                fetch(url).then(res => res.json()).then(data => {
                    L.geoJSON(data, {
                        filter: function(f) {
                            if (tipe === 'kelurahan' && fKel) {
                                let featureKel = (f.properties.KELURAHAN || '').toLowerCase().trim();
                                if (featureKel !== fKel.toLowerCase().trim()) return false;
                            }
                            if (tipe === 'kecamatan' && fKec) {
                                let featureKec = (f.properties.KECAMATAN || '').toLowerCase().trim().replace(/^(kec\.?|kecamatan)\s+/i, '');
                                if (featureKec !== fKec.toLowerCase().trim()) return false;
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

            // ✅ TAMBAHKAN INI: Menampilkan kotak centang layer di pojok kanan atas
            L.control.layers(null, {
                "Batas Kelurahan": layerKel,
                "Batas Kecamatan": layerKec
            }, { position: 'topright' }).addTo(map);

            setTimeout(() => { map.invalidateSize(); }, 300);

            // Peta otomatis zoom ke wilayah user
            setTimeout(() => {
                if (layerKel.getLayers().length > 0) map.fitBounds(layerKel.getBounds());
                else if (layerKec.getLayers().length > 0) map.fitBounds(layerKec.getBounds());
            }, 500);
        });
    </script>
</body>
</html>