<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Usulan Publik</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
    <style>
        body, html { margin: 0; padding: 0; height: 100%; width: 100%; background: #0F1014; }
        #map { height: 100%; width: 100%; z-index: 1; }
        .leaflet-container img { max-width: none !important; max-height: none !important; }
        
        /* Styling Custom Cluster */
        .marker-cluster-custom {
            background-color: rgba(37, 99, 235, 0.8);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            border: 3px solid white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.5);
        }
    </style>
</head>
<body>
    <div id="map"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <script>
        // 1. Inisialisasi Peta
        var map = L.map('map').setView([-7.7956, 110.3695], 12);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // 2. Setup Marker Cluster (Opsi B: Pecah saat Zoom 16)
        var markers = L.markerClusterGroup({
            disableClusteringAtZoom: 16, 
            maxClusterRadius: 50,
            iconCreateFunction: function(cluster) {
                return L.divIcon({
                    html: '<div>' + cluster.getChildCount() + '</div>',
                    className: 'marker-cluster-custom',
                    iconSize: new L.Point(40, 40)
                });
            }
        });
        map.addLayer(markers);
        
        setTimeout(function() { map.invalidateSize(); }, 200);

        // 3. Fungsi Warna Marker
        function getCategoryColor(categoryName) {
            if (!categoryName) return '#9CA3AF';
            const colors = ['#EF4444', '#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#06B6D4', '#F97316'];
            let hash = 0;
            for (let i = 0; i < categoryName.length; i++) {
                hash = categoryName.charCodeAt(i) + ((hash << 5) - hash);
            }
            return colors[Math.abs(hash) % colors.length];
        }

        // 4. Fungsi Ambil Data Usulan (Marker)
        function fetchData(url) {
            markers.clearLayers();
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.json())
            .then(data => {
                data.forEach(item => {
                    let namaKategori = item.kategori_item ? item.kategori_item.nama_kategori : null;
                    let color = getCategoryColor(namaKategori);
                    let namaItem = item.nama_item_snapshot || item.nama_item_manual || 'Tanpa Nama';

                    let myIcon = L.divIcon({
                        className: 'custom-icon',
                        html: `<div style='background-color:${color}; width:16px; height:16px; border-radius:50%; border:3px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.4);'></div>`,
                        iconSize: [16, 16],
                        iconAnchor: [8, 8]
                    });

                    let marker = L.marker([item.lat, item.lng], { icon: myIcon });
                    let kecamatan = item.wilayah && item.wilayah.induk ? item.wilayah.induk.nama : '-';
                    let kelurahan = item.wilayah ? item.wilayah.nama : '-';
                    
                    marker.bindPopup(`
                        <div style="font-family:sans-serif;font-size:12px; min-width: 200px;">
                            <strong style="color:#2563EB;">${item.kode_ayo}</strong><br>
                            <span style="font-weight:bold;">${namaItem}</span><br>
                            <hr style="margin: 4px 0; border-color:#eee;">
                            <span style="color:#6b7280; font-size:11px;">Kategori: <b>${namaKategori || 'Tidak Ada'}</b></span><br>
                            <span style="color:#6b7280; font-size:11px;">${kecamatan}, ${kelurahan}</span><br>
                            <span style="color:#6b7280; font-size:11px;">Tahun: ${item.tahun_siklus}</span>
                        </div>
                    `);
                    markers.addLayer(marker);
                });

                window.parent.postMessage({ type: 'updateList', data: data }, '*');
            })
            .catch(err => console.error("Gagal load peta:", err));
        }

        // 5. Ambil URL & Filter dari Parameter
        const urlParams = new URLSearchParams(window.location.search);
        const urlGeoKel = urlParams.get('geo_kel');
        const urlGeoKec = urlParams.get('geo_kec');
        const filterKel = urlParams.get('f_kel');
        const filterKec = urlParams.get('f_kec');

        console.log("Filter Kel diterima:", filterKel);
        console.log("Filter Kec diterima:", filterKec);

        // 6. Fungsi Load Layer GeoJSON
        function loadBoundary(url, color, weight, tipeWilayah) {
            if (!url) return L.layerGroup();

            let layerGroup = L.layerGroup();
            
            fetch(url)
                .then(res => {
                    if (!res.ok) throw new Error('File GeoJSON tidak ditemukan');
                    return res.json();
                })
                .then(data => {
                    L.geoJSON(data, {
                        filter: function(feature) {
                            // ✅ CEK BERDASARKAN TIPE FILE
                            if (tipeWilayah === 'kelurahan' && filterKel) {
                                let featureKel = (feature.properties.KELURAHAN || '').toLowerCase().trim();
                                if (featureKel !== filterKel.toLowerCase().trim()) return false;
                            } 
                            else if (tipeWilayah === 'kecamatan' && filterKec) {
                                let featureKec = (feature.properties.KECAMATAN || '').toLowerCase().trim();
                                // Bersihkan awalan "KEC."
                                featureKec = featureKec.replace(/^(kec\.?|kecamatan)\s+/i, '');
                                if (featureKec !== filterKec.toLowerCase().trim()) return false;
                            }
                            return true; 
                        },
                        style: {
                            color: color,
                            weight: weight,
                            opacity: 1,
                            fillOpacity: 0.1,
                            fillColor: color
                        },
                        onEachFeature: function(feature, layer) {
                            let nama = feature.properties.KELURAHAN || feature.properties.KECAMATAN;
                            if (nama) {
                                layer.bindTooltip(nama, { permanent: true, direction: 'center', className: 'bg-transparent border-0 shadow-none text-slate-800 text-xs font-bold opacity-70' });
                            }
                        }
                    }).addTo(layerGroup);
                })
                .catch(err => console.warn("Gagal Load Batas:", err.message));
                
            return layerGroup;
        }

        // 7. Muat Kedua Layer (Kecamatan dibuat lebih tebal)
        const layerKelurahan = loadBoundary(urlGeoKel, '#3B82F6', 2, 'kelurahan'); 
        const layerKecamatan = loadBoundary(urlGeoKec, '#F59E0B', 4, 'kecamatan');

        // ✅ Paksa Tampil dan Taruh Kecamatan di Atas
        layerKelurahan.addTo(map); 
        layerKecamatan.addTo(map); 

        // Pastikan garis Kecamatan selalu berada di lapisan paling atas
        if (layerKecamatan.getLayers().length > 0) {
            layerKecamatan.eachLayer(function(layer) {
                if (layer.bringToFront) {
                    layer.bringToFront();
                }
            });
        }

        // 8. Layer Control (Checkbox)
        const overlayMaps = {
            "Batas Kelurahan": layerKelurahan,
            "Batas Kecamatan": layerKecamatan
        };
        L.control.layers(null, overlayMaps, { position: 'topright' }).addTo(map);

        // 9. Load Marker Usulan
        fetchData("{{ route('publik.peta-usulan.api') }}");

        // 10. Listener Komunikasi antar Iframe
        window.addEventListener('message', function(event) {
            if (event.data.type === 'zoom') map.setView([event.data.lat, event.data.lng], 18);
            else if (event.data.type === 'filter') fetchData(event.data.url);
        });
    </script>
</body>
</html>