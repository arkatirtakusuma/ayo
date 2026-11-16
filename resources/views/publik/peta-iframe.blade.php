<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Iframe</title>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" />

    <style>
        body, html { margin: 0; padding: 0; height: 100%; width: 100%; font-family: 'Plus Jakarta Sans', sans-serif; }
        #map { height: 100%; width: 100%; z-index: 1; }
        .leaflet-container img { max-width: none !important; max-height: none !important; }
        
        /* Styling Cluster Marker */
        .marker-cluster-small, .marker-cluster-medium, .marker-cluster-large { background-color: rgba(37, 99, 235, 0.25) !important; }
        .marker-cluster-small div, .marker-cluster-medium div, .marker-cluster-large div {
            background-color: #2563EB !important; color: #ffffff !important;
            border: 2px solid #ffffff !important; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3) !important;
            font-weight: 700 !important; border-radius: 50% !important; box-sizing: border-box !important;
            display: flex !important; align-items: center !important; justify-content: center !important;
            line-height: 1 !important; padding: 0 !important;
        }

        .boundary-tooltip {
            background: rgba(37, 99, 235, 0.95); color: white; border: none;
            border-radius: 6px; padding: 4px 10px; font-size: 11px; font-weight: 600;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }
        .boundary-tooltip::before { border-top-color: rgba(37, 99, 235, 0.95) !important; }

        /* ✅ Legend untuk Choropleth */
        .legend-box {
            background: white; padding: 10px; border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2); line-height: 18px; color: #333;
            font-size: 11px; z-index: 9999; display: none;
        }
        .legend-box i { width: 18px; height: 12px; float: left; margin-right: 8px; opacity: 0.8; }
        .legend-title { font-weight: bold; margin-bottom: 5px; display: block; border-bottom: 1px solid #ccc; padding-bottom: 4px;}
    </style>
</head>
<body>

    <div id="map"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
    <!-- ✅ Library Heatmap -->
    <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>

    <script>
        const qs = new URLSearchParams(window.location.search);
        const geoKel = qs.get('geo_kel');
        const geoKec = qs.get('geo_kec');

        var map = L.map('map', { zoomControl: false }).setView([-7.7956, 110.3695], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.control.zoom({ position: 'topleft' }).addTo(map);
        L.Control.geocoder({
            defaultMarkGeocode: false, position: 'topleft', placeholder: 'Cari alamat...',
        }).on('markgeocode', function (e) { map.fitBounds(e.geocode.bbox); }).addTo(map);

        // Layer Groups
        var markers = L.markerClusterGroup();
        var heatLayer = null;
        var layerKel = L.featureGroup();
        var layerKec = L.featureGroup();
        var geojsonKelData = null; // Simpan data mentah untuk pewarnaan ulang

        var currentViewMode = 'marker'; // Default

        function getCategoryColor(categoryName) {
            if (!categoryName || categoryName.trim() === '') return '#9CA3AF';
            const colors = ['#EF4444', '#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#06B6D4', '#F97316'];
            let hash = 0;
            for (let i = 0; i < categoryName.length; i++) hash = categoryName.charCodeAt(i) + ((hash << 5) - hash);
            return colors[Math.abs(hash) % colors.length];
        }

        function buildPopup(item) {
            const namaKategori = item.kategori_item ? item.kategori_item.nama_kategori : 'Tanpa Kategori';
            const wilayah = item.wilayah ? item.wilayah.nama : '-';
            
            // Label Sasaran Khusus
            let tags = '';
            if (item.sasaran_miskin) tags += '<span style="background:#fee2e2;color:#991b1b;padding:2px 6px;border-radius:4px;font-size:9px;margin-right:2px;display:inline-block;">Miskin</span>';
            if (item.sasaran_difabel) tags += '<span style="background:#e0e7ff;color:#3730a3;padding:2px 6px;border-radius:4px;font-size:9px;margin-right:2px;display:inline-block;">Difabel</span>';
            if (item.sasaran_anak) tags += '<span style="background:#dcfce7;color:#166534;padding:2px 6px;border-radius:4px;font-size:9px;margin-right:2px;display:inline-block;">Anak</span>';
            if (item.sasaran_perempuan) tags += '<span style="background:#fce7f3;color:#9d174d;padding:2px 6px;border-radius:4px;font-size:9px;margin-right:2px;display:inline-block;">Perempuan</span>';
            if (item.sasaran_lansia) tags += '<span style="background:#fef08a;color:#854d0e;padding:2px 6px;border-radius:4px;font-size:9px;margin-right:2px;display:inline-block;">Lansia</span>';

            return `
                <div style="font-family:sans-serif; font-size:12px; min-width:200px;">
                    <div style="font-weight:700; color:#2563EB;">${item.kode_ayo}</div>
                    <div style="font-weight:700; margin:4px 0;">${item.nama_item_snapshot || item.nama_item_manual || '-'}</div>
                    <div style="color:#6b7280; font-size:10px; margin-bottom:4px;">Kategori: ${namaKategori}</div>
                    <div style="color:#6b7280; font-size:10px; margin-bottom:8px;">Wilayah: ${wilayah}</div>
                    ${tags ? `<div>${tags}</div>` : ''}
                </div>
            `;
        }

        // ============ LOGIKA CHOROPLETH ============
        function getChoroplethColor(count, max) {
            if (count === 0) return '#e2e8f0'; // Abu-abu terang untuk 0
            const ratio = count / max;
            if (ratio > 0.8) return '#7f1d1d'; // Merah Tua
            if (ratio > 0.6) return '#b91c1c'; // Merah
            if (ratio > 0.4) return '#ea580c'; // Oranye
            if (ratio > 0.2) return '#f59e0b'; // Kuning
            return '#fef08a'; // Kuning Muda
        }

        function updateChoropleth(data) {
            // 1. Hitung jumlah usulan per wilayah (berdasarkan nama kelurahan)
            let counts = {};
            let maxCount = 1;
            
            data.forEach(item => {
                if (item.wilayah && item.wilayah.nama) {
                    const wName = item.wilayah.nama;
                    counts[wName] = (counts[wName] || 0) + 1;
                    if (counts[wName] > maxCount) maxCount = counts[wName];
                }
            });

            // 2. Warnai layer GeoJSON
            if (geojsonKelData) {
                geojsonKelData.eachLayer(function(layer) {
                    if (layer.feature && layer.feature.properties) {
                        const nama = layer.feature.properties.KELURAHAN || layer.feature.properties.NAMA || '';
                        const count = counts[nama] || 0;
                        layer.setStyle({
                            fillColor: getChoroplethColor(count, maxCount),
                            fillOpacity: 0.7,
                            weight: 1,
                            color: '#64748b',
                            dashArray: ''
                        });
                        
                        // Update Tooltip dengan jumlah
                        if (count > 0) {
                            layer.bindTooltip(`${nama} (${count} usulan)`, { sticky: true, className: 'boundary-tooltip' });
                        } else {
                            layer.bindTooltip(nama, { sticky: true, className: 'boundary-tooltip' });
                        }
                    }
                });
            }

            // 3. Tampilkan Legenda
            showLegend(maxCount);
        }

        function showLegend(maxCount) {
            // Hapus legenda lama jika ada
            if (window.legendControl) map.removeControl(window.legendControl);

            const legend = L.control({position: 'bottomright'});
            legend.onAdd = function (map) {
                var div = L.DomUtil.create('div', 'legend-box');
                div.style.display = 'block';
                div.innerHTML = '<span class="legend-title">Jumlah Usulan</span>';
                const steps = [maxCount, Math.ceil(maxCount*0.8), Math.ceil(maxCount*0.6), Math.ceil(maxCount*0.4), Math.ceil(maxCount*0.2), 0];
                
                // Filter duplikat jika maxCount kecil
                const uniqueSteps = [...new Set(steps)];
                
                for (let i = 0; i < uniqueSteps.length - 1; i++) {
                    div.innerHTML += `<i style="background:${getChoroplethColor(uniqueSteps[i] === 0 ? 0 : uniqueSteps[i+1]+1, maxCount)}"></i> ${uniqueSteps[i+1]+1} - ${uniqueSteps[i]}<br>`;
                }
                div.innerHTML += `<i style="background:#e2e8f0"></i> 0<br>`;
                return div;
            };
            legend.addTo(map);
            window.legendControl = legend;
        }

        function hideLegend() {
            if (window.legendControl) {
                map.removeControl(window.legendControl);
                window.legendControl = null;
            }
        }

        // ============ FUNGSI FETCH DATA ============
        function fetchData(params = {}) {
            // Bersihkan layer sebelumnya
            markers.clearLayers();
            if (heatLayer) map.removeLayer(heatLayer);
            hideLegend();
            
            // Kembalikan style asli batas wilayah jika sebelumnya choropleth
            if (geojsonKelData) {
                geojsonKelData.eachLayer(function(layer) {
                    layer.setStyle({ fillColor: '#2563EB', fillOpacity: 0.05, weight: 1.5, dashArray: '' });
                });
            }

            currentViewMode = params.viewMode || 'marker';

            const p = new URLSearchParams();
            Object.keys(params).forEach(k => {
                if (k === 'viewMode') return; // Jangan kirim ke API
                if (Array.isArray(params[k])) params[k].forEach(v => p.append(k + '[]', v));
                else if (params[k] !== '' && params[k] !== null) p.append(k, params[k]);
            });

            const url = "{{ route('publik.peta-usulan.api') }}?" + p.toString();

            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.json())
            .then(data => {
                if (currentViewMode === 'marker') {
                    // Render Marker Biasa
                    map.addLayer(markers);
                    
                    // Cek apakah ini Peta Tematik (filter sasaran aktif)
                    const isTematik = params.sasaran && params.sasaran !== '';

                    data.forEach(item => {
                        // Jika tematik, gunakan warna ungu (#8B5CF6). Jika tidak, gunakan warna kategori.
                        const color = isTematik ? '#8B5CF6' : getCategoryColor(item.kategori_item ? item.kategori_item.nama_kategori : null);
                        
                        const icon = L.divIcon({
                            className: 'custom-icon',
                            html: `<div style='background-color:${color}; width:18px; height:18px; border-radius:50%; border:3px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.4);'></div>`,
                            iconSize: [18, 18], iconAnchor: [9, 9]
                        });
                        const marker = L.marker([item.lat, item.lng], { icon: icon });
                        marker.bindPopup(buildPopup(item));
                        markers.addLayer(marker);
                    });
                } 
                else if (currentViewMode === 'heatmap') {
                    // Render Heatmap
                    map.removeLayer(markers); // Sembunyikan marker
                    const heatPoints = data.map(item => [item.lat, item.lng, 1]); // 1 adalah intensitas
                    
                    heatLayer = L.heatLayer(heatPoints, {
                        radius: 25, blur: 15, maxZoom: 17,
                        gradient: {0.4: 'blue', 0.6: 'lime', 0.8: 'yellow', 1: 'red'}
                    }).addTo(map);
                } 
                else if (currentViewMode === 'choropleth') {
                    // Render Choropleth
                    map.removeLayer(markers); // Sembunyikan marker
                    updateChoropleth(data);
                }
            })
            .catch(err => console.error('Gagal load peta:', err));
        }

        // ============ LOAD GEOJSON (BATAS WILAYAH) ============
        function getBoundaryName(props, tipe) {
            const keys = tipe === 'kelurahan'
                ? ['KELURAHAN', 'kelurahan', 'NAMA_KEL', 'NAMA', 'nama', 'name']
                : ['KECAMATAN', 'kecamatan', 'NAMA_KEC', 'NAMA', 'nama', 'name'];
            for (const k of keys) { if (props[k]) return props[k]; }
            return null;
        }

        function loadBoundary(url, featureGroup, tipe) {
            if (!url) return Promise.resolve();
            return fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(geojson => {
                    if (!geojson || !geojson.features) return;
                    var layer = L.geoJSON(geojson, {
                        style: {
                            color: tipe === 'kecamatan' ? '#EA580C' : '#2563EB',
                            weight: tipe === 'kecamatan' ? 3 : 1.5,
                            fillOpacity: 0.05,
                            dashArray: tipe === 'kecamatan' ? '6,4' : null,
                        },
                        onEachFeature: function (feature, layer) {
                            const nama = getBoundaryName(feature.properties, tipe);
                            if (nama) layer.bindTooltip(nama, { sticky: true, className: 'boundary-tooltip' });
                        },
                    }).addTo(featureGroup);

                    // Simpan referensi data GeoJSON untuk Choropleth
                    if (tipe === 'kelurahan') {
                        geojsonKelData = layer;
                    }
                });
        }

        Promise.all([ loadBoundary(geoKel, layerKel, 'kelurahan'), loadBoundary(geoKec, layerKec, 'kecamatan') ])
            .then(() => {
                layerKel.addTo(map);
                layerKec.addTo(map);
                layerKec.eachLayer(l => l.bringToFront());

                L.control.layers(null, { 'Batas Kelurahan': layerKel, 'Batas Kecamatan': layerKec }, { position: 'topright', collapsed: false }).addTo(map);

                if (layerKec.getLayers().length > 0) map.fitBounds(layerKec.getBounds(), { padding: [20, 20] });
                
                fetchData({ viewMode: 'marker' }); // Load pertama kali (marker)
            });

        window.addEventListener('message', function (event) {
            if (event.data && event.data.type === 'filter') {
                fetchData(event.data.params || {});
            }
        });

        setTimeout(() => { map.invalidateSize(); }, 200);
    </script>
</body>
</html>