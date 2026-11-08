<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Peta Lokasi</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body, html { margin: 0; padding: 0; height: 100%; width: 100%; background: #f8fafc; }
        #map { height: 100%; width: 100%; z-index: 1; }
    </style>
</head>
<body>
    <div id="map"></div>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        var lokasiWkt = "{{ $lokasiWkt }}";
        if (lokasiWkt) {
            var coords = lokasiWkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
            if (coords && coords.length === 3) {
                var lng = parseFloat(coords[1]);
                var lat = parseFloat(coords[2]);

                var map = L.map('map').setView([lat, lng], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(map);

                var customIcon = L.divIcon({
                    className: 'custom-pin',
                    html: "<div style='background-color:#2563EB; width:16px; height:16px; border-radius:50%; border:3px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.4);'></div>",
                    iconSize: [16, 16],
                    iconAnchor: [8, 8]
                });

                L.marker([lat, lng], { icon: customIcon }).addTo(map);
                
                setTimeout(function() { map.invalidateSize(); }, 200);
            }
        }
    </script>
</body>
</html>