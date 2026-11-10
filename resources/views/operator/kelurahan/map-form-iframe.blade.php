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
        
        /* Sedikit penyesuaian agar kotak pencarian lebih lebar dan modern */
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

            // 3. Fungsi Update Marker & Kirim Pesan ke Modal Induk
            function updateMarker(lat, lng) {
                if (marker) {
                    marker.setLatLng([lat, lng]);
                } else {
                    marker = L.marker([lat, lng], { icon: customIcon }).addTo(map);
                }

                // Kirim koordinat ke form induk (Wizard)
                window.parent.postMessage({
                    type: 'SET_COORDINATE',
                    lat: lat,
                    lng: lng
                }, '*');
            }

            // 4. Event Listener saat Peta Diklik Manual
            map.on('click', function(e) {
                updateMarker(e.latlng.lat, e.latlng.lng);
            });

            // 5. Inisialisasi Fitur Pencarian (Geocoder)
            const geocoder = L.Control.geocoder({
                defaultMarkGeocode: false, // Kita handle sendiri markernya
                placeholder: 'Cari lokasi atau alamat...',
                errorMessage: 'Lokasi tidak ditemukan.',
                position: 'topleft',
                geocoder: L.Control.Geocoder.nominatim() // Menggunakan OpenStreetMap Gratis
            }).on('markgeocode', function(e) {
                // Saat user memilih hasil pencarian
                const bbox = e.geocode.bbox;
                const poly = L.polygon([
                    bbox.getSouthEast(),
                    bbox.getNorthEast(),
                    bbox.getNorthWest(),
                    bbox.getSouthWest()
                ]);
                
                // Peta zoom ke area yang dicari
                map.fitBounds(poly.getBounds());
                
                // Pindahkan marker & kirim koordinat ke modal
                const center = e.geocode.center;
                updateMarker(center.lat, center.lng);
            }).addTo(map);
        });
    </script>
</body>
</html>