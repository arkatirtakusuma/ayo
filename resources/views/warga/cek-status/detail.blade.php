<x-layouts.publik title="Detail Usulan — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">
    
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <link rel="stylesheet" href="https://cdn.quilljs.com/1.3.6/quill.snow.css" />
        <style>
            #map-detail-warga { height: 300px; width: 100%; z-index: 1; border-radius: 1rem; }
            .leaflet-container img { max-width: none !important; max-height: none !important; }
            .ql-toolbar.ql-snow { border-color: #e2e8f0; border-top-left-radius: 0.75rem; border-top-right-radius: 0.75rem; background-color: #f8fafc; border-bottom: none; }
            .ql-container.ql-snow { border-color: #e2e8f0; border-bottom-left-radius: 0.75rem; border-bottom-right-radius: 0.75rem; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; }
            
            /* ✅ Style Tooltip Peta */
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
            .leaflet-tooltip-kampung {
                background: rgba(16, 185, 129, 0.95) !important;
                color: #ffffff !important;
                border: none !important;
                box-shadow: 0 2px 6px rgba(0,0,0,0.2) !important;
                border-radius: 6px !important;
                padding: 4px 10px !important;
                font-size: 11px !important;
                font-weight: 700 !important;
            }
            .leaflet-tooltip-kampung::before { border-top-color: rgba(16, 185, 129, 0.95) !important; }
        </style>
    @endpush

    @php
        // ✅ Menyiapkan label dinamis sesuai tenant
        $lblKec = function_exists('label_wilayah') ? label_wilayah() : 'Kecamatan';
        $lblKel = function_exists('label_kelurahan') ? label_kelurahan() : 'Kelurahan';
        $lblKam = function_exists('label_kampung') ? label_kampung() : 'Kampung';
    @endphp

    {{-- ========== HERO SECTION ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-7xl mx-auto px-6 text-center">
            <p class="text-sm font-semibold text-blue-300 uppercase tracking-widest mb-2">Hasil pelacakan usulan:</p>
            <h1 class="text-4xl md:text-6xl font-black font-mono tracking-tight mb-4 text-white">
                {{ $usulan->kode_ayo }}
            </h1>
            <p class="text-base text-slate-400 font-medium mb-6">Pantau perkembangan aspirasi Anda secara berkala.</p>
            <div>
                <a href="{{ route('cek-status.form') }}" class="inline-flex items-center gap-2 text-sm font-bold text-white/80 hover:text-white bg-white/10 hover:bg-white/20 border border-white/20 px-5 py-2.5 rounded-xl transition backdrop-blur-md">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Lacak Status
                </a>
            </div>
        </div>
    </section>

    {{-- ========== AREA KONTEN ========== --}}
    <div class="relative -mt-10 z-10 pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            @if (session('sukses'))
                <x-alert type="success" class="mb-4 shadow-lg">{{ session('sukses') }}</x-alert>
            @endif
            @if (session('error'))
                <x-alert type="error" class="mb-4 shadow-lg">{{ session('error') }}</x-alert>
            @endif
            @if ($errors->any())
                <x-alert type="error" class="mb-4 shadow-lg">
                    @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                </x-alert>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- KOLOM KIRI (2/3) -->
                <div class="lg:col-span-2 space-y-6">
                    
                    {{-- KARTU UTAMA (Detail Usulan) --}}
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 md:p-8 shadow-xl">
                        
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-6 pb-6 border-b border-slate-100">
                            <div>
                                <h2 class="text-2xl font-black text-slate-900">Detail Usulan</h2>
                                <p class="text-sm text-slate-500 mt-1">Informasi lengkap mengenai aspirasi yang diajukan.</p>
                            </div>
                            <div>
                                <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-bold {{ status_warna_warga($usulan) }}">
                                    {{ status_label_warga($usulan) }}
                                </span>
                            </div>
                        </div>

                        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-6 mb-6">
                            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Usulan / Permasalahan:</div>
                            <p class="text-lg text-slate-800 font-serif font-bold leading-relaxed">
                                "{{ $usulan->permasalahan }}"
                            </p>
                            @if($usulan->estimasi_harga_warga > 0)
                                <div class="mt-4 pt-4 border-t border-slate-200 flex items-center gap-2 text-sm text-slate-700">
                                    <i data-lucide="wallet" class="w-4 h-4 text-primary-500"></i>
                                    <span>Estimasi Biaya Warga: <strong class="text-slate-900">Rp {{ number_format($usulan->estimasi_harga_warga, 0, ',', '.') }}</strong></span>
                                </div>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                            <div class="bg-slate-50 border border-slate-100 rounded-xl p-4">
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5">
                                    <i data-lucide="user" class="w-3.5 h-3.5"></i> Pengusul
                                </div>
                                <div class="text-sm font-bold text-slate-900">{{ $usulan->warga->name ?? 'Anonim' }}</div>
                            </div>

                            <div class="bg-slate-50 border border-slate-100 rounded-xl p-4">
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5">
                                    <i data-lucide="tag" class="w-3.5 h-3.5"></i> Kategori
                                </div>
                                <div class="text-sm font-bold text-slate-900">{{ $usulan->kategoriItem->nama_kategori ?? '-' }}</div>
                            </div>

                            <div class="bg-slate-50 border border-slate-100 rounded-xl p-4">
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5">
                                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i> Item Kamus
                                </div>
                                <div class="text-sm font-bold text-slate-900 leading-snug">{{ $usulan->namaItemTampil() }}</div>
                            </div>
                        </div>

                        @if(in_array($usulan->status->value, ['DITOLAK_KELURAHAN', 'DITOLAK_KECAMATAN', 'DITOLAK_SKPD']) && $usulan->penolakan->isNotEmpty())
                            @php $penolakan = $usulan->penolakan->last(); @endphp
                            <div class="bg-red-50 border border-red-200 rounded-2xl p-5 mb-6">
                                <div class="flex items-start gap-3">
                                    <i data-lucide="x-circle" class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5"></i>
                                    <div>
                                        <h3 class="text-sm font-bold text-red-800 mb-1">
                                            Usulan Ditolak ({{ str_replace('_', ' ', $penolakan->level->value) }})
                                        </h3>
                                        <p class="text-xs text-red-700 mb-2">
                                            <strong>Alasan:</strong> {{ str_replace('_', ' ', $penolakan->alasan->value) }}
                                        </p>
                                        <p class="text-xs text-red-700 italic">
                                            "{{ $penolakan->catatan }}"
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Peta Lokasi --}}
                        @if (!empty($lokasiWkt))
                            <div class="mb-6">
                                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Titik Lokasi Usulan:</div>
                                <div id="map-detail-warga" class="border border-slate-200"></div>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-6 border-t border-slate-100">
                            <div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> Wilayah
                                </div>
                                <div class="text-sm font-bold text-slate-900">
                                    {{ $usulan->wilayah->nama ?? '-' }}, {{ $usulan->wilayah->induk->nama ?? '-' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i> Tanggal Usulan
                                </div>
                                <div class="text-sm font-bold text-slate-900">
                                    {{ \Carbon\Carbon::parse($usulan->created_at)->translatedFormat('d F Y, H:i') }} WIB
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Kartu Tanya Progres --}}
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 md:p-8 shadow-xl">
                        @auth
                            <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2 mb-6">
                                <i data-lucide="message-circle" class="w-5 h-5 text-primary-600"></i> Tanya Progres
                            </h3>

                            @if($periodeBuka ?? true)
                                <form id="form-tanya" action="{{ route('cek-status.tanya', $usulan->kode_ayo) }}" method="POST" class="mb-8">
                                    @csrf
                                    <label class="block text-xs font-bold text-slate-700 mb-2">
                                        Pertanyaan Anda <span class="text-red-500">*</span>
                                    </label>
                                    <div class="quill-editor-wrapper mb-4">
                                        <div id="editor-pertanyaan"></div>
                                    </div>
                                    <input type="hidden" name="pertanyaan" id="input-pertanyaan" value="{{ old('pertanyaan') }}">
                                    @error('pertanyaan')
                                        <p class="text-xs text-red-600 mb-2">{{ $message }}</p>
                                    @enderror
                                    <button type="submit" class="bg-slate-900 hover:bg-black text-white px-6 py-2.5 rounded-xl text-sm font-bold transition shadow-md">
                                        Kirim Pertanyaan
                                    </button>
                                </form>
                            @else
                                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6">
                                    <p class="text-xs text-amber-700">Periode konsultasi untuk usulan ini sudah ditutup.</p>
                                </div>
                            @endif

                            <div class="space-y-6">
                                @forelse($usulan->pertanyaanProgres ?? [] as $tanya)
                                    @php
                                        $pRaw = $tanya->pertanyaan ?? '';
                                        $pIsHtml = $pRaw !== strip_tags($pRaw);
                                        $jRaw = $tanya->jawaban ?? '';
                                        $jIsHtml = $jRaw !== strip_tags($jRaw);
                                    @endphp
                                    <div class="border-l-4 border-primary-500 pl-4">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="text-xs font-bold text-slate-800">{{ $tanya->nama_penanya ?? 'Warga' }}</span>
                                            <span class="text-[10px] font-medium text-slate-500">{{ \Carbon\Carbon::parse($tanya->diajukan_pada)->diffForHumans() }}</span>
                                        </div>
                                        <div class="wysiwyg-content text-sm text-slate-600 mb-3">
                                            {!! $pIsHtml ? $pRaw : nl2br(e($pRaw)) !!}
                                        </div>

                                        @if($tanya->jawaban)
                                            <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                                                <div class="text-[10px] font-bold text-primary-600 mb-1 flex items-center gap-1.5">
                                                    <i data-lucide="corner-down-right" class="w-3 h-3"></i> Balasan Operator:
                                                </div>
                                                <div class="wysiwyg-content text-sm text-slate-700">
                                                    {!! $jIsHtml ? $jRaw : nl2br(e($jRaw)) !!}
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-[10px] text-slate-400 italic flex items-center gap-1">
                                                <i data-lucide="clock" class="w-3 h-3"></i> Menunggu jawaban...
                                            </span>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-500 text-center py-6 border border-dashed border-slate-200 rounded-xl">Belum ada pertanyaan.</p>
                                @endforelse
                            </div>

                        @else
                            <div class="text-center py-6">
                                <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i data-lucide="lock" class="w-8 h-8 text-slate-400"></i>
                                </div>
                                <h3 class="text-base font-bold text-slate-900 mb-2">Ingin Bertanya?</h3>
                                <p class="text-sm text-slate-500 mb-5 max-w-sm mx-auto">Untuk menjaga privasi dan memudahkan operator menghubungi Anda kembali, silakan masuk ke akun Anda terlebih dahulu untuk mengirim pertanyaan.</p>
                                <a href="{{ route('warga.masuk') }}" class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white px-6 py-2.5 rounded-xl text-sm font-bold shadow-md transition">
                                    <i data-lucide="log-in" class="w-4 h-4"></i> Masuk untuk Bertanya
                                </a>
                            </div>
                        @endauth
                    </div>
                </div>

                <!-- KOLOM KANAN (Progres) -->
                <div class="space-y-6">
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 md:p-8 shadow-xl sticky top-24">
                        <h3 class="text-lg font-bold text-slate-900 mb-8">Progres Usulan</h3>

                        <div class="relative border-l-2 border-slate-100 ml-4 space-y-8 pb-4">
                            
                            {{-- Step 1 --}}
                            <div class="relative pl-8">
                                <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full bg-primary-600 border-4 border-white flex items-center justify-center text-white text-xs font-bold shadow-sm">1</div>
                                <h4 class="text-sm font-bold text-slate-900">Diterima Sistem</h4>
                                <p class="text-xs text-slate-500 mt-1">Usulan berhasil masuk ke sistem.</p>
                            </div>

                            {{-- Step 2 --}}
                            <div class="relative pl-8">
                                @php $step2 = in_array($usulan->status->value ?? $usulan->status, ['DIVERIFIKASI', 'DITERUSKAN_KE_KECAMATAN', 'KEWENANGAN_KECAMATAN', 'DITERUSKAN_KE_SKPD', 'DITINDAKLANJUTI', 'DITANGGAPI_BELUM_TINDAK', 'SELESAI', 'MASUK_REKAP_KOTA']); @endphp
                                <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full {{ $step2 ? 'bg-primary-600 text-white border-primary-600 shadow-sm' : 'bg-slate-100 text-slate-400 border-slate-200' }} border-4 border-white flex items-center justify-center text-xs font-bold">2</div>
                                <h4 class="text-sm font-bold {{ $step2 ? 'text-slate-900' : 'text-slate-400' }}">Diverifikasi {{ label_kelurahan() }}</h4>
                                <p class="text-xs {{ $step2 ? 'text-slate-500' : 'text-slate-400' }} mt-1">
                                    {{ $step2 ? 'Usulan telah diperiksa dan disetujui.' : 'Menunggu pemeriksaan kelurahan.' }}
                                </p>
                            </div>

                            {{-- Step 3 --}}
                            <div class="relative pl-8">
                                @php 
                                    $step3 = in_array($usulan->status->value ?? $usulan->status, [
                                        'DITERUSKAN_KE_KECAMATAN', 'KEWENANGAN_KECAMATAN', 'DITERUSKAN_KE_SKPD', 'DITINDAKLANJUTI', 'DITANGGAPI_BELUM_TINDAK', 'SELESAI', 'MASUK_REKAP_KOTA'
                                    ]); 
                                @endphp
                                <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full {{ $step3 ? 'bg-primary-600 text-white border-primary-600 shadow-sm' : 'bg-slate-100 text-slate-400 border-slate-200' }} border-4 border-white flex items-center justify-center text-xs font-bold">3</div>
                                <h4 class="text-sm font-bold {{ $step3 ? 'text-slate-900' : 'text-slate-400' }}">Diteruskan / Diputuskan</h4>
                                <p class="text-xs {{ $step3 ? 'text-slate-500' : 'text-slate-400' }} mt-1">
                                    {{ $step3 ? 'Diteruskan ke instansi terkait.' : 'Menunggu keputusan kelurahan.' }}
                                </p>
                            </div>

                            {{-- Step 4 --}}
                            <div class="relative pl-8">
                                @php 
                                    $step4 = $usulan->rekapKota !== null || in_array($usulan->status->value ?? $usulan->status, ['DITINDAKLANJUTI', 'DITANGGAPI_BELUM_TINDAK', 'SELESAI']); 
                                @endphp
                                <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full {{ $step4 ? 'bg-primary-600 text-white border-primary-600 shadow-sm' : 'bg-slate-100 text-slate-400 border-slate-200' }} border-4 border-white flex items-center justify-center text-xs font-bold">4</div>
                                <h4 class="text-sm font-bold {{ $step4 ? 'text-slate-900' : 'text-slate-400' }}">Pembahasan / Tindak Lanjut</h4>
                                <p class="text-xs {{ $step4 ? 'text-slate-500' : 'text-slate-400' }} mt-1">
                                    @if($usulan->rekapKota && $usulan->rekapKota->status->value === 'DIBAHAS')
                                        Sedang dibahas TAPD/Lintas Sektor.
                                    @else
                                        {{ $step4 ? 'Proses tindak lanjut instansi.' : 'Menunggu proses tindak lanjut.' }}
                                    @endif
                                </p>
                            </div>

                            {{-- Step 5 --}}
                            <div class="relative pl-8">
                                @php 
                                    $step5 = optional($usulan->rekapKota)->hasil_musrenbang_kota !== null || in_array($usulan->status->value ?? $usulan->status, ['SELESAI', 'KEWENANGAN_KELURAHAN']); 
                                @endphp
                                <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full {{ $step5 ? 'bg-green-500 text-white border-green-500 shadow-sm' : 'bg-slate-100 text-slate-400 border-slate-200' }} border-4 border-white flex items-center justify-center text-xs font-bold">5</div>
                                <h4 class="text-sm font-bold {{ $step5 ? 'text-green-600' : 'text-slate-400' }}">Hasil Akhir / Selesai</h4>
                                <p class="text-xs {{ $step5 ? 'text-green-600 font-medium' : 'text-slate-400' }} mt-1">
                                    @if($step5)
                                        {{ status_label_warga($usulan) }}
                                    @else
                                        Menunggu hasil akhir.
                                    @endif
                                </p>
                            </div>

                        </div>

                        @auth
                            @if(in_array($usulan->status->value ?? $usulan->status, ['USULAN_BARU', 'DIKEMBALIKAN_KE_WARGA']) && auth()->id() === $usulan->id_warga)
                                <div class="mt-8 pt-6 border-t border-slate-100">
                                    <a href="{{ route('warga.usulan.edit', $usulan->id) }}" class="w-full flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 rounded-xl transition shadow-lg shadow-primary-600/20">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i> Edit Usulan Ini
                                    </a>
                                </div>
                            @endif
                        @endauth
                    </div>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

    @if(!empty($lokasiWkt))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const wkt = "{{ $lokasiWkt }}";
            const coords = wkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
            
            if (coords && coords.length === 3) {
                const lng = parseFloat(coords[1]);
                const lat = parseFloat(coords[2]);
                
                // Inisialisasi peta (zoom awal 16 ke titik usulan)
                const map = L.map('map-detail-warga').setView([lat, lng], 16);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { 
                    attribution: '&copy; OpenStreetMap' 
                }).addTo(map);
                
                // Pin Lokasi Usulan
                const pinIcon = L.divIcon({
                    className: 'custom-pin',
                    html: `
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#EF4444" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="width: 36px; height: 36px; filter: drop-shadow(0px 3px 4px rgba(0,0,0,0.4)); margin-left: -8px; margin-top: -32px;">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3" fill="#ffffff"></circle>
                        </svg>
                    `,
                    iconSize: [20, 36], 
                    iconAnchor: [10, 36]
                });
                
                L.marker([lat, lng], { icon: pinIcon }).addTo(map);

                // ✅ LOGIKA BATAS WILAYAH (Opsi B: Berdasarkan Data Usulan)
                const usulanKel = "{{ $usulan->wilayah->nama ?? '' }}".toLowerCase().trim();
                const usulanKec = "{{ $usulan->wilayah->induk->nama ?? '' }}".toLowerCase().trim();
                const usulanKam = "{{ $usulan->kampung?->nama ?? '' }}".toLowerCase().trim();
                
                const urlGeoKel = "{{ $urlGeoKelurahan }}";
                const urlGeoKec = "{{ $urlGeoKecamatan }}";
                const urlGeoKam = "{{ $urlGeoKampung }}";

                function normaliseName(s) {
                    return String(s || '').toLowerCase().trim()
                        .replace(/^(kec\.?|kecamatan|kel\.?|kelurahan|kampung|kam\.?|padukuhan)\s+/i, '');
                }

                function getBoundaryName(props, tipe) {
                    if (tipe === 'kelurahan') return props.KELURAHAN || props.kelurahan || props.NAMA_KEL || props.NAMA || props.nama || props.name || '';
                    if (tipe === 'kecamatan') return props.KECAMATAN || props.kecamatan || props.kemantren || props.kapanewon || props.NAMA_KEC || props.NAMA || props.nama || props.name || '';
                    if (tipe === 'kampung') return props.KAMPUNG || props.kampung || props.padukuhan || props.NAMA_KAMPUNG || props.NAMA || props.nama || props.name || '';
                    return '';
                }

                function loadBoundary(url, tipe) {
                    let lg = L.featureGroup();
                    if (!url) return lg;
                    fetch(url).then(res => res.json()).then(data => {
                        L.geoJSON(data, {
                            filter: function(f) {
                                const n = normaliseName(getBoundaryName(f.properties, tipe));
                                if (tipe === 'kelurahan') return !usulanKel || n === normaliseName(usulanKel);
                                if (tipe === 'kecamatan') return !usulanKec || n === normaliseName(usulanKec);
                                if (tipe === 'kampung') {
                                    if (!usulanKam) return false; 
                                    return n === normaliseName(usulanKam);
                                }
                                return true;
                            },
                            style: function() {
                                if (tipe === 'kampung') return { color: '#10B981', weight: 2.5, fillOpacity: 0.12, fillColor: '#10B981', dashArray: '6,4' };
                                if (tipe === 'kelurahan') return { color: '#3B82F6', weight: 2, fillOpacity: 0.05, fillColor: '#3B82F6' };
                                return { color: '#F59E0B', weight: 3, fillOpacity: 0.05, fillColor: '#F59E0B' };
                            },
                            onEachFeature: function(feature, layer) {
                                const nama = getBoundaryName(feature.properties, tipe);
                                if (!nama) return;
                                if (tipe === 'kampung') {
                                    layer.bindTooltip('Kampung: ' + nama, { permanent: false, direction: 'center', className: 'leaflet-tooltip-kampung' });
                                } else {
                                    layer.bindTooltip(nama, { permanent: true, direction: 'center', className: 'leaflet-tooltip-custom' });
                                }
                            }
                        }).addTo(lg);
                    }).catch(() => {});
                    return lg;
                }

                const layerKam = loadBoundary(urlGeoKam, 'kampung');
                const layerKel = loadBoundary(urlGeoKel, 'kelurahan');
                const layerKec = loadBoundary(urlGeoKec, 'kecamatan');
                
                // Render layer di peta
                if (usulanKam) layerKam.addTo(map);
                layerKel.addTo(map);
                layerKec.addTo(map);

                // Kontrol Layer
                const layersControl = {};
                layersControl["Batas {{ ucfirst(strtolower($lblKec)) }}"] = layerKec;
                layersControl["Batas {{ ucfirst(strtolower($lblKel)) }}"] = layerKel;
                if (usulanKam) {
                    layersControl["Batas {{ ucfirst(strtolower($lblKam)) }}"] = layerKam;
                }
                L.control.layers(null, layersControl, { position: 'topright' }).addTo(map);

                setTimeout(() => { map.invalidateSize(); }, 200);
            }
        });
    </script>
    @endif

    @if($periodeBuka ?? true)
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const editorEl = document.getElementById('editor-pertanyaan');
            const inputEl = document.getElementById('input-pertanyaan');
            const formEl = document.getElementById('form-tanya');
            if (!editorEl || !inputEl || !formEl) return;

            const quill = new Quill(editorEl, {
                theme: 'snow',
                placeholder: 'Tuliskan pertanyaan Anda terkait usulan ini...',
                modules: {
                    toolbar: [
                        ['bold', 'italic', 'underline'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['clean']
                    ]
                }
            });

            const oldVal = inputEl.value;
            if (oldVal && oldVal.trim() !== '') {
                try { quill.clipboard.dangerouslyPasteHTML(oldVal); }
                catch (e) { quill.root.innerHTML = oldVal; }
            }

            formEl.addEventListener('submit', function(e) {
                const text = quill.getText().trim();
                if (text.length < 5) {
                    e.preventDefault();
                    alert('Pertanyaan minimal 5 karakter.');
                    quill.focus();
                    return;
                }
                inputEl.value = quill.root.innerHTML;
            });
        });
    </script>
    @endif
    @endpush

</x-layouts.publik>