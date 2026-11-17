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
    <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>

    <script>
        const qs = new URLSearchParams(window.location.search);
        const geoKel = qs.get('geo_kel');
        const geoKec = qs.get('geo_kec');
        const geoKam = qs.get('geo_kam'); // ✅ Ambil parameter geo_kam
        const fKel = qs.get('f_kel') || '';
        const fKec = qs.get('f_kec') || '';
        const allowedKel = (qs.get('kel') || '').split('|').map(s => s.trim()).filter(Boolean);

        var map = L.map('map', { zoomControl: false }).setView([-7.7956, 110.3695], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.control.zoom({ position: 'topleft' }).addTo(map);
        L.Control.geocoder({
            defaultMarkGeocode: false, position: 'topleft', placeholder: 'Cari alamat...',
        }).on('markgeocode', function (e) { map.fitBounds(e.geocode.bbox); }).addTo(map);

        var markers = L.markerClusterGroup();
        map.addLayer(markers);
        var heatLayer = null;
        var layerKel = L.featureGroup();
        var layerKec = L.featureGroup();
        var layerKam = L.featureGroup(); // ✅ Tambahan layer Kampung
        var geojsonKelData = null;
        var fetchAbortController = null;

        var currentViewMode = 'marker';

        // ✅ FUNGSI NORMALISASI
        function normaliseName(s) {
            if (!s) return '';
            return String(s).toLowerCase().replace(/^kec\.\s*/i, '').replace(/^kel\.\s*/i, '').trim();
        }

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
            return `
                <div style="font-family:sans-serif; font-size:12px; min-width:200px;">
                    <div style="font-weight:700; color:#2563EB;">${item.kode_ayo}</div>
                    <div style="font-weight:700; margin:4px 0;">${item.nama_item_snapshot || '-'}</div>
                    <div style="color:#6b7280; font-size:10px;">Kategori: ${namaKategori}</div>
                    <div style="color:#6b7280; font-size:10px;">Wilayah: ${wilayah}</div>
                </div>
            `;
        }

        // ============ CHOROPLETH ============
        function getChoroplethColor(count, max) {
            if (count === 0) return '#e2e8f0';
            const ratio = count / max;
            if (ratio > 0.8) return '#7f1d1d';
            if (ratio > 0.6) return '#b91c1c';
            if (ratio > 0.4) return '#ea580c';
            if (ratio > 0.2) return '#f59e0b';
            return '#fef08a';
        }

        function updateChoropleth(data) {
            let counts = {};
            let maxCount = 1;
            
            data.forEach(item => {
                if (item.wilayah && item.wilayah.nama) {
                    const wName = item.wilayah.nama;
                    counts[wName] = (counts[wName] || 0) + 1;
                    if (counts[wName] > maxCount) maxCount = counts[wName];
                }
            });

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
                        
                        if (count > 0) {
                            layer.bindTooltip(`${nama} (${count} usulan)`, { sticky: true, className: 'boundary-tooltip' });
                        } else {
                            layer.bindTooltip(nama, { sticky: true, className: 'boundary-tooltip' });
                        }
                    }
                });
            }
            showLegend(maxCount);
        }

        function showLegend(maxCount) {
            if (window.legendControl) map.removeControl(window.legendControl);
            const legend = L.control({position: 'bottomright'});
            legend.onAdd = function (map) {
                var div = L.DomUtil.create('div', 'legend-box');
                div.style.display = 'block';
                div.innerHTML = '<span class="legend-title">Jumlah Usulan</span>';
                const steps = [maxCount, Math.ceil(maxCount*0.8), Math.ceil(maxCount*0.6), Math.ceil(maxCount*0.4), Math.ceil(maxCount*0.2), 0];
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

        // ============ FETCH DATA ============
        function fetchData(params = {}) {
            if (fetchAbortController) fetchAbortController.abort();
            fetchAbortController = new AbortController();
            const signal = fetchAbortController.signal;

            markers.clearLayers();
            if (heatLayer) map.removeLayer(heatLayer);
            hideLegend();
            
            if (geojsonKelData) {
                geojsonKelData.eachLayer(function(layer) {
                    layer.setStyle({ fillColor: '#2563EB', fillOpacity: 0.05, weight: 1.5, dashArray: '' });
                });
            }

            currentViewMode = params.viewMode || 'marker';

            const p = new URLSearchParams();
            Object.keys(params).forEach(k => {
                if (k === 'viewMode') return;
                if (Array.isArray(params[k])) params[k].forEach(v => p.append(k + '[]', v));
                else if (params[k] !== '' && params[k] !== null) p.append(k, params[k]);
            });

            const url = "{{ route('operator.peta-usulan.api') }}?" + p.toString();

            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: signal })
            .then(res => res.json())
            .then(data => {
                if (signal.aborted) return;

                if (currentViewMode === 'marker') {
                    map.addLayer(markers);
                    data.forEach(item => {
                        const color = getCategoryColor(item.kategori_item ? item.kategori_item.nama_kategori : null);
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
                    map.removeLayer(markers);
                    const heatPoints = data.map(item => [item.lat, item.lng, 1]);
                    heatLayer = L.heatLayer(heatPoints, {
                        radius: 25, blur: 15, maxZoom: 17,
                        gradient: {0.4: 'blue', 0.6: 'lime', 0.8: 'yellow', 1: 'red'}
                    }).addTo(map);
                } 
                else if (currentViewMode === 'choropleth') {
                    map.removeLayer(markers);
                    updateChoropleth(data);
                }
            })
            .catch(err => {
                if (err.name !== 'AbortError') console.error('Gagal load peta:', err);
            });
        }

        // ============ LOAD BOUNDARY ============
        function getBoundaryName(props, tipe) {
            let keys = [];
            if (tipe === 'kelurahan') {
                keys = ['KELURAHAN', 'kelurahan', 'NAMA_KEL', 'NAMA', 'nama', 'name'];
            } else if (tipe === 'kecamatan') {
                keys = ['KECAMATAN', 'kecamatan', 'NAMA_KEC', 'NAMA', 'nama', 'name'];
            } else if (tipe === 'kampung') {
                keys = ['KAMPUNG', 'kampung', 'NAMA_KAMPUNG', 'NAMA', 'nama', 'name'];
            }
            for (const k of keys) { if (props[k]) return props[k]; }
            return null;
        }

        function loadBoundary(url, featureGroup, tipe) {
            if (!url) return Promise.resolve();
            return fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(geojson => {
                    if (!geojson || !geojson.features) return;
                    
                    let color = '#2563EB'; // default kelurahan
                    let weight = 1.5;
                    let dashArray = null;

                    if (tipe === 'kecamatan') {
                        color = '#EA580C'; weight = 3; dashArray = '6,4';
                    } else if (tipe === 'kampung') {
                        color = '#8F00FF'; weight = 1; dashArray = '5,4'; // Hijau, garis putus-putus rapat
                    }

                    var layer = L.geoJSON(geojson, {
                        style: { color: color, weight: weight, fillOpacity: 0.05, dashArray: dashArray },
                        filter: function (feature) {
                            const n = getBoundaryName(feature.properties, tipe);
                            
                            if (tipe === 'kelurahan') {
                                if (fKel) return normaliseName(n) === normaliseName(fKel);
                                if (allowedKel.length > 0) return allowedKel.some(k => normaliseName(k) === normaliseName(n));
                                if (fKec) return normaliseName(getBoundaryName(feature.properties, 'kecamatan')) === normaliseName(fKec);
                                return true;
                            }
                            
                            if (tipe === 'kampung') {
                                // Filter Kampung berdasarkan Kelurahan/Kecamatan user
                                const kelName = getBoundaryName(feature.properties, 'kelurahan');
                                const kecName = getBoundaryName(feature.properties, 'kecamatan');

                                if (fKel) return normaliseName(kelName) === normaliseName(fKel);
                                if (allowedKel.length > 0) return allowedKel.some(k => normaliseName(k) === normaliseName(kelName));
                                if (fKec) return normaliseName(kecName) === normaliseName(fKec);
                                return true;
                            }

                            if (tipe === 'kecamatan') {
                                if (fKec) return normaliseName(n) === normaliseName(fKec);
                                return true;
                            }
                            return true;
                        },
                        onEachFeature: function (feature, layer) {
                            const nama = getBoundaryName(feature.properties, tipe);
                            if (nama) layer.bindTooltip(nama, { sticky: true, className: 'boundary-tooltip' });
                        },
                    }).addTo(featureGroup);

                    if (tipe === 'kelurahan') geojsonKelData = layer;
                });
        }

        // ✅ PANGGIL SEMUA LAYER: KAMPUNG, KELURAHAN, KECAMATAN
        Promise.all([ 
            loadBoundary(geoKam, layerKam, 'kampung'), // Load Kampung pertama agar ada di lapisan bawah
            loadBoundary(geoKel, layerKel, 'kelurahan'), 
            loadBoundary(geoKec, layerKec, 'kecamatan') 
        ])
            .then(() => {
                layerKam.addTo(map);
                layerKel.addTo(map);
                layerKec.addTo(map);
                
                // Pastikan Kecamatan berada di urutan paling atas
                layerKec.eachLayer(l => l.bringToFront());
                
                // ✅ Masukkan Kampung ke Layer Control
                L.control.layers(null, { 
                    'Batas Kampung': layerKam,
                    'Batas Kelurahan': layerKel, 
                    'Batas Kecamatan': layerKec 
                }, { position: 'topright', collapsed: true }).addTo(map);
                
                if (layerKec.getLayers().length > 0) map.fitBounds(layerKec.getBounds(), { padding: [20, 20] });
                
                fetchData({ viewMode: 'marker' }); 
            })
            .catch(err => {
                console.error('Gagal load boundary:', err);
                fetchData({ viewMode: 'marker' }); 
            });

        window.addEventListener('message', function (event) {
            if (event.data && event.data.type === 'filter') {
                fetchData(event.data.params || {});
            } else if (event.data && event.data.type === 'zoom') {
                map.setView([event.data.lat, event.data.lng], 18);
            }
        });

        setTimeout(() => { map.invalidateSize(); }, 200);
    </script>
</body>
</html>