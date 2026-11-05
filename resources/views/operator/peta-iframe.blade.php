<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Iframe</title>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />

    <style>
        body, html { margin: 0; padding: 0; height: 100%; width: 100%; }
        #map { height: 100%; width: 100%; z-index: 1; }
        .leaflet-container img { max-width: none !important; max-height: none !important; }
    </style>
</head>
<body>

    <div id="map"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <script>
        var map = L.map('map').setView([-7.7956, 110.3695], 13);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
    
        var markers = L.markerClusterGroup();
        map.addLayer(markers);
    
        setTimeout(function() { map.invalidateSize(); }, 200);
    
        // FUNGSI KONSISTENSI WARNA: Berdasarkan Nama Kategori
        function getCategoryColor(categoryName) {
            // Jika tidak ada kategori, kembalikan warna Abu-abu
            if (!categoryName || categoryName.trim() === '') {
                return '#9CA3AF'; 
            }
            
            // Palet warna cerah
            const colors = ['#EF4444', '#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#06B6D4', '#F97316'];
            
            // Buat hash unik dari teks nama kategori
            let hash = 0;
            for (let i = 0; i < categoryName.length; i++) {
                hash = categoryName.charCodeAt(i) + ((hash << 5) - hash);
            }
            
            // Modulo untuk mendapatkan index warna yang stabil
            let index = Math.abs(hash) % colors.length;
            return colors[index];
        }
    
        // Fungsi memuat data dari API
        function fetchData(status = '') {
            markers.clearLayers();
            let url = "{{ route('operator.peta-usulan.api') }}?status=" + status;
    
            fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                data.forEach(item => {
                    // Ambil nama kategori dari relasi (Pastikan API mengirim 'kategori_item')
                    let namaKategori = item.kategori_item ? item.kategori_item.nama_kategori : null;
                    
                    // Tentukan warna secara konsisten
                    let color = getCategoryColor(namaKategori);
    
                    let myIcon = L.divIcon({
                        className: 'custom-icon',
                        html: `<div style='background-color:${color}; width:18px; height:18px; border-radius:50%; border:3px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.4);'></div>`,
                        iconSize: [18, 18],
                        iconAnchor: [9, 9]
                    });
    
                    let marker = L.marker([item.lat, item.lng], { icon: myIcon });
                    marker.bindPopup(`
                        <div style="font-family:sans-serif;font-size:12px;">
                            <strong style="color:#2563EB;">${item.kode_ayo}</strong><br>
                            <span style="font-weight:bold;">${item.nama_item_snapshot}</span><br>
                            <span style="color:#6b7280; font-size:10px;">Kategori: ${namaKategori || 'Tidak Ada'}</span>
                        </div>
                    `);
                    markers.addLayer(marker);
                });
    
                // KIRIM DATA KE HALAMAN INDUK (Parent)
                window.parent.postMessage({ type: 'updateList', data: data }, '*');
            })
            .catch(err => console.error("Gagal load peta:", err));
        }
    
        // Load pertama kali
        fetchData();
    
        // Terima perintah zoom & filter dari halaman induk
        window.addEventListener('message', function(event) {
            if (event.data.type === 'zoom') {
                map.setView([event.data.lat, event.data.lng], 18);
            } else if (event.data.type === 'filter') {
                fetchData(event.data.status);
            }
        });
    </script>
</body>
</html>