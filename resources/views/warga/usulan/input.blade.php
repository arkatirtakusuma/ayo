<x-layouts.publik title="Buat Usulan Baru — AYO">
    
    @push('styles')
        <!-- Leaflet CSS -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <style>
            .custom-scrollbar::-webkit-scrollbar { width: 6px; }
            .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
            .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }
            .dark .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #475569; }
            
            /* Leaflet fix for hidden divs */
            #map-picker { z-index: 0; }
        </style>
    @endpush

    <!-- Alpine.js State -->
    <div x-data="{ 
            step: 1, 
            isSubmitting: false,
            validateStep1() {
                if (document.getElementById('permasalahan').value.length < 15) {
                    alert('Mohon isi permasalahan minimal 15 karakter.');
                    return false;
                }
                if (document.getElementById('id_kamus').value === '') {
                    alert('Mohon pilih salah satu rekomendasi AI terlebih dahulu.');
                    return false;
                }
                return true;
            },
            goToStep2() {
                if (this.validateStep1()) {
                    this.step = 2;
                    setTimeout(() => { window.dispatchEvent(new Event('init-map')); }, 200);
                }
            }
         }" 
         class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">

        {{-- Header --}}
        <div class="mb-8 text-center">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">Buat Usulan Baru</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 max-w-2xl mx-auto">
                Lengkapi detail aspirasi Anda. AI kami siap membantu mencocokkan dengan program pemerintah.
            </p>
        </div>

        {{-- Step Indicator --}}
        <div class="flex items-center justify-center mb-8 gap-4">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm transition-colors duration-300"
                     :class="step >= 1 ? 'bg-primary-600 text-white' : 'bg-slate-200 text-slate-500'">1</div>
                <span class="text-sm font-semibold" :class="step >= 1 ? 'text-slate-900 dark:text-white' : 'text-slate-400'">Detail Masalah</span>
            </div>
            <div class="w-12 h-0.5 bg-slate-200 dark:bg-white/10"></div>
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm transition-colors duration-300"
                     :class="step >= 2 ? 'bg-primary-600 text-white' : 'bg-slate-200 text-slate-500'">2</div>
                <span class="text-sm font-semibold" :class="step >= 2 ? 'text-slate-900 dark:text-white' : 'text-slate-400'">Lokasi & Harga</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-xl text-sm text-red-800 dark:text-red-400">
                @foreach ($errors->all() as $error)<div>• {{ $error }}</div>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('warga.usulan.simpan') }}" @submit="isSubmitting = true">
            @csrf
            
            <!-- Hidden Inputs -->
            <input type="hidden" name="id_item_kamus" id="id_kamus" value="{{ old('id_item_kamus') }}">
            <input type="hidden" name="lokasi_pelapor" id="lokasi_pelapor" value="{{ old('lokasi_pelapor') }}" required>
            <input type="hidden" name="contact_person" value="{{ auth()->user()->name }}">
            <input type="hidden" name="contact_hp" value="{{ auth()->user()->no_hp }}">

            {{-- ================= STEP 1: PERMASALAHAN & AI ================= --}}
            <div x-show="step === 1" x-transition.opacity.duration.300ms class="bg-white dark:bg-[#16171C] rounded-2xl shadow-sm border border-slate-200 dark:border-white/10 p-5 sm:p-8">
                
                <div class="mb-5">
                    <label class="block text-sm font-bold text-slate-900 dark:text-white mb-2">
                        Ceritakan Permasalahan / Usulan Anda <span class="text-red-500">*</span>
                    </label>
                    <textarea name="permasalahan" id="permasalahan" rows="4" required minlength="10"
                              class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-white/5 text-sm px-4 py-3 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20 transition resize-none placeholder:text-slate-400"
                              placeholder="Contoh: Jalan di RT 05 rusak parah dan berlubang, sering terjadi kecelakaan...">{{ old('permasalahan') }}</textarea>
                    <p class="text-[11px] text-slate-500 mt-2">Ketik minimal 15 karakter agar AI dapat mencari rekomendasi.</p>
                </div>

                {{-- AI Recommendation Box --}}
                <div id="aiRecommendation" class="hidden bg-blue-50/50 dark:bg-blue-500/5 border border-blue-200 dark:border-blue-500/30 rounded-2xl p-5 mb-6 transition-all duration-300">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="sparkles" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-blue-900 dark:text-white">Rekomendasi AI</h3>
                            <p class="text-[11px] text-blue-700 dark:text-blue-300 mt-0.5">Pilih salah satu program yang paling sesuai:</p>
                        </div>
                    </div>
                    <div id="kamusResults" class="space-y-2.5 max-h-[300px] overflow-y-auto custom-scrollbar pr-1">
                        <!-- Hasil AJAX -->
                    </div>
                </div>

                <div class="flex justify-end pt-4 border-t border-slate-100 dark:border-white/5 mt-6">
                    <button type="button" @click="goToStep2()" class="w-full sm:w-auto bg-primary-600 hover:bg-primary-700 text-sm text-white font-bold rounded-xl px-10 py-3.5 transition shadow-lg shadow-primary-600/30 flex items-center justify-center gap-2">
                        Lanjut ke Lokasi & Harga <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            {{-- ================= STEP 2: PETA & HARGA ================= --}}
            <div x-show="step === 2" x-cloak x-transition.opacity.duration.300ms class="space-y-6">
                
                <!-- Peta & Koordinat -->
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-sm border border-slate-200 dark:border-white/10 p-5 sm:p-8">
                    <label class="block text-sm font-bold text-slate-900 dark:text-white mb-2">Tentukan Titik Lokasi <span class="text-red-500">*</span></label>
                    <p class="text-xs text-slate-500 mb-4">Geser pin atau klik pada peta untuk menandai lokasi persisnya.</p>
                    <div id="map-picker" class="w-full h-64 rounded-xl border border-slate-300 dark:border-white/10 z-0"></div>
                    <div id="coord-display" class="text-sm font-mono text-slate-500 mt-3">Koordinat: Belum dipilih</div>
                </div>

                <!-- Harga & Volume (Opsional) -->
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-sm border border-slate-200 dark:border-white/10 p-5 sm:p-8">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Detail Volume & Harga <span class="text-slate-400 font-normal">(Opsional)</span></h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Volume / Kuantitas</label>
                            <input type="number" name="volume_nilai" value="{{ old('volume_nilai') }}" placeholder="Contoh: 100" class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Satuan</label>
                            <input type="text" name="volume_satuan" value="{{ old('volume_satuan') }}" placeholder="Contoh: Meter, Unit, m2" class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Estimasi Harga / Keterangan Biaya</label>
                        <input type="text" name="harga_satuan_teks" value="{{ old('harga_satuan_teks') }}" placeholder="Contoh: Rp 150.000 / meter atau 'Sesuai HPS'" class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                        <p class="text-[10px] text-slate-500 mt-1">Biarkan kosong jika Anda tidak mengetahui estimasi harganya.</p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-between items-center gap-3 pt-2">
                    <button type="button" @click="step = 1" class="w-full sm:w-auto px-6 py-3.5 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 font-bold rounded-xl transition text-sm flex items-center justify-center gap-2">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
                    </button>
                    <button type="submit" :disabled="isSubmitting" class="w-full sm:w-auto bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl px-10 py-3.5 transition shadow-lg shadow-primary-600/30 flex items-center justify-center gap-2 disabled:opacity-70">
                        <span x-show="!isSubmitting">Kirim Usulan</span>
                        <span x-show="isSubmitting" class="flex items-center gap-2"><i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Mengirim...</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // ==========================================
        // 1. LOGIKA AI RECOMMENDATION (TETAP SAMA)
        // ==========================================
        const inputPermasalahan = document.getElementById('permasalahan');
        const aiBox = document.getElementById('aiRecommendation');
        const resultsBox = document.getElementById('kamusResults');
        const idKamusInput = document.getElementById('id_kamus');
        let debounceTimer;

        inputPermasalahan.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const text = this.value;

            if (text.length < 15) {
                aiBox.classList.add('hidden');
                idKamusInput.value = '';
                resultsBox.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(() => {
                aiBox.classList.remove('hidden');
                resultsBox.innerHTML = `
                    <div class="flex items-center justify-center gap-2 text-xs text-blue-600 dark:text-blue-400 animate-pulse p-6 bg-white dark:bg-[#0F1014] rounded-xl border border-blue-100 dark:border-blue-500/20">
                        <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Mencari program yang cocok...
                    </div>
                `;
                window.lucide && lucide.createIcons();

                fetch('{{ route("warga.usulan.api-rekomendasi") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ text: text })
                })
                .then(res => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
                .then(data => {
                    if (data.error) {
                        resultsBox.innerHTML = `<div class="text-xs text-red-500 p-4 bg-red-50 dark:bg-red-500/10 rounded-xl">${data.error}</div>`;
                        return;
                    }
                    
                    resultsBox.innerHTML = '';
                    if (data.length === 0) {
                        resultsBox.innerHTML = `<div class="text-xs text-blue-700 dark:text-blue-300 italic p-4 text-center bg-white dark:bg-[#0F1014] rounded-xl border border-blue-100 dark:border-blue-500/20">Belum ada program yang cocok. Anda tetap bisa melanjutkan pengisian manual.</div>`;
                        return;
                    }

                    data.forEach(item => {
                        resultsBox.innerHTML += `
                            <label class="group flex items-start gap-3 p-3.5 bg-white dark:bg-[#0F1014] border border-slate-200 dark:border-white/10 rounded-xl cursor-pointer hover:border-blue-400 dark:hover:border-blue-500 transition-all has-[:checked]:border-primary-500 has-[:checked]:ring-1 has-[:checked]:ring-primary-500 has-[:checked]:bg-primary-50/30 dark:has-[:checked]:bg-primary-500/10 shadow-sm">
                                <input type="radio" name="pilihan_kamus" value="${item.id}" class="mt-0.5 w-4 h-4 text-primary-600 focus:ring-primary-500 border-slate-300 dark:border-white/20 dark:bg-white/5" onchange="document.getElementById('id_kamus').value = this.value">
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white leading-snug">${item.nama_item}</div>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                        <span class="text-[10px] px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-bold border border-emerald-200">${item.similarity}</span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-md bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-400 border border-slate-200">${item.kategori}</span>
                                    </div>
                                </div>
                            </label>
                        `;
                    });
                    window.lucide && lucide.createIcons();
                })
                .catch(err => {
                    resultsBox.innerHTML = `<div class="text-xs text-red-500 p-4 bg-red-50 dark:bg-red-500/10 rounded-xl">Gagal memuat rekomendasi: ${err.message}</div>`;
                });
            }, 800);
        });

        // ==========================================
        // 2. LOGIKA PETA LEAFLET (STEP 2)
        // ==========================================
        let mapPicker, markerPicker;

        window.addEventListener('init-map', function() {
            if (mapPicker) {
                mapPicker.invalidateSize(); // Fix render issue jika map tersembunyi
                return;
            }

            // Default center (bisa disesuaikan dengan wilayah user)
            const defaultLat = -7.7956;
            const defaultLng = 110.3695;

            mapPicker = L.map('map-picker').setView([defaultLat, defaultLng], 15);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(mapPicker);

            // Custom Icon
            const customIcon = L.divIcon({
                className: 'custom-pin',
                html: "<div style='background-color:#2563EB; width:20px; height:20px; border-radius:50%; border:3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.4);'></div>",
                iconSize: [20, 20],
                iconAnchor: [10, 10]
            });

            markerPicker = L.marker([defaultLat, defaultLng], { icon: customIcon, draggable: true }).addTo(mapPicker);

            // Fungsi update koordinat ke input hidden
            function updateCoordinate(lat, lng) {
                document.getElementById('lokasi_pelapor').value = `POINT(${lng} ${lat})`;
                document.getElementById('coord-display').innerText = `Koordinat: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            }

            // Set koordinat awal
            updateCoordinate(defaultLat, defaultLng);

            // Event Drag Marker
            markerPicker.on('dragend', function(e) {
                const position = markerPicker.getLatLng();
                updateCoordinate(position.lat, position.lng);
            });

            // Event Click Map
            mapPicker.on('click', function(e) {
                markerPicker.setLatLng(e.latlng);
                updateCoordinate(e.latlng.lat, e.latlng.lng);
            });
        });
    </script>
    @endpush
</x-layouts.publik>