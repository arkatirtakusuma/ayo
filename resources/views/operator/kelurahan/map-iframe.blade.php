<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        html, body { margin: 0; padding: 0; height: 100%; width: 100%; overflow: hidden; }
        #map { height: 100vh; width: 100vw; }
    </style>
</head>
<body>
    <div id="map"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const wkt = "{{ $lokasiWkt }}";
            if (!wkt) return;

            const coords = wkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
            if (coords && coords.length === 3) {
                const lng = parseFloat(coords[1]);
                const lat = parseFloat(coords[2]);

                const map = L.map('map').setView([lat, lng], 17);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(map);

                const customIcon = L.divIcon({
                    className: 'custom-pin',
                    html: "<div style='background-color:#2563EB; width:20px; height:20px; border-radius:50%; border:3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.4);'></div>",
                    iconSize: [20, 20],
                    iconAnchor: [10, 10]
                });

                L.marker([lat, lng], { icon: customIcon }).addTo(map);
                
                setTimeout(() => { map.invalidateSize(); }, 200);
            }
        });
    </script>
</body>
</html>