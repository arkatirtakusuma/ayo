<x-layouts.publik title="Buat Usulan Baru — AYO">
    
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            .custom-scrollbar::-webkit-scrollbar { width: 6px; }
            .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
            .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }
            .dark .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #475569; }
            #map-picker { z-index: 0; }

            /* ✅ CSS Kustom untuk Tom Select (Tanpa .ts-wrapper karena dropdownParent: body) */
            .ts-dropdown .optgroup-header {
                background-color: #f1f5f9 !important; /* Slate-100, lebih tegas */
                color: #0f172a !important; /* Slate-900 */
                font-weight: 900 !important;
                text-transform: uppercase !important;
                font-size: 0.75rem !important;
                letter-spacing: 0.05em !important;
                padding: 10px 12px !important;
                border-top: 1px solid #cbd5e1 !important; /* Slate-300 */
                border-bottom: 1px solid #cbd5e1 !important;
            }
            
            /* Kustom untuk Dark Mode */
            html.dark .ts-dropdown .optgroup-header {
                background-color: #1e293b !important; /* Slate-800 */
                color: #e2e8f0 !important; /* Slate-200 */
                border-top: 1px solid #475569 !important;
                border-bottom: 1px solid #475569 !important;
            }

            /* Jarak antar option agar tidak terlalu rapat */
            .ts-dropdown .option {
                padding: 10px 12px !important;
                border-bottom: 1px solid #f8fafc !important;
            }
            html.dark .ts-dropdown .option {
                border-bottom: 1px solid #1e293b !important;
            }
        </style>
    @endpush

    <div x-data="{ 
            step: 1, 
            isSubmitting: false,
            validateStep1() {
                if (document.getElementById('permasalahan').value.length < 15) {
                    alert('Mohon isi permasalahan minimal 15 karakter.');
                    return false;
                }
                if (document.getElementById('id_kamus').value === '') {
                    alert('Mohon pilih salah satu program (dari rekomendasi AI atau pilihan manual).');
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

        {{-- ✅ FORM INI SEKARANG MENGARAH KE REKOMENDASI (LANGKAH 1) --}}
        <form method="POST" action="{{ route('warga.usulan.rekomendasi') }}">
            @csrf
            
            <input type="hidden" name="id_kamus" id="id_kamus" value="{{ old('id_kamus') }}">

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

                    {{-- ✅ TOMBOL PILIH MANUAL (Selalu ada di dalam kotak AI) --}}
                    <div class="mt-4 pt-3 border-t border-blue-200 dark:border-blue-500/30 text-center">
                        <button type="button" id="btnShowManual" class="text-xs font-semibold text-blue-700 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-200 underline underline-offset-2 transition">
                            Rekomendasi kurang tepat? Cari Program Secara Manual
                        </button>
                    </div>
                </div>

                {{-- ✅ DROPDOWN PILIHAN MANUAL (Muncul jika AI menyerah) --}}
                <div id="manualSelectionBox" class="hidden mb-6 bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-2xl p-5">
                    <label class="block text-sm font-bold text-slate-900 dark:text-white mb-2">
                        Pilih Program / Kategori Manual <span class="text-red-500">*</span>
                    </label>
                    <p class="text-xs text-slate-500 mb-3">Karena AI tidak menemukan yang cocok, silakan cari program secara manual di bawah ini.</p>
                    <select id="manual_kamus" data-searchable-select data-allow-empty="false" data-placeholder="Ketik untuk mencari kamus usulan..." class="w-full">
                        <option value=""></option>
                        {{-- ✅ Grouping berdasarkan Kode & Nama Kategori --}}
                        @foreach ($allKamus->groupBy(fn($i) => ($i->kategori?->kode_kategori ?? '99') . '. ' . ($i->kategori?->nama_kategori ?? 'Lainnya')) as $kategoriLabel => $items)
                            <optgroup label="{{ $kategoriLabel }}">
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">{{ $item->kode }} - {{ $item->nama_item }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end pt-4 border-t border-slate-100 dark:border-white/5 mt-6">
                    {{-- ✅ TOMBOL INI AKAN SUBMIT FORM KE REKOMENDASI --}}
                    <button type="submit" class="w-full sm:w-auto bg-primary-600 hover:bg-primary-700 text-sm text-white font-bold rounded-xl px-10 py-3.5 transition shadow-lg shadow-primary-600/30 flex items-center justify-center gap-2">
                        Lanjut ke Lokasi & Harga <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
        </form>

        {{-- ================= STEP 2: PETA & HARGA (DIPINDAH KE KONFIRMASI) ================= --}}
        {{-- Catatan: Step 2 tidak ada di sini, karena setelah submit, user akan di-redirect ke halaman konfirmasi --}}
        
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const inputPermasalahan = document.getElementById('permasalahan');
            const aiBox = document.getElementById('aiRecommendation');
            const resultsBox = document.getElementById('kamusResults');
            const idKamusInput = document.getElementById('id_kamus');
            const manualBox = document.getElementById('manualSelectionBox');
            const btnShowManual = document.getElementById('btnShowManual');
            let debounceTimer;
            let tomSelectInstance = null;

            // ==========================================
            // 1. LOGIKA MENAMPILKAN KOTAK MANUAL (TANPA MENYEMBUNYIKAN AI)
            // ==========================================
            function showManualBox() {
                if (manualBox) manualBox.classList.remove('hidden');
                
                // Jika kotak manual dibuka, pastikan AI Box tetap terlihat
                if (aiBox) aiBox.classList.remove('hidden');

                // Inisialisasi Tom Select HANYA setelah kotak terlihat
                if (!tomSelectInstance && document.getElementById('manual_kamus')) {
                    tomSelectInstance = new TomSelect("#manual_kamus", {
                        placeholder: "Ketik nama program atau kategori...",
                        allowEmptyOption: false,
                        maxOptions: null,
                        dropdownParent: 'body', // Mencegah dropdown terpotong
                        onChange: function(value) {
                            idKamusInput.value = value;
                        }
                    });
                }
            }

            // ==========================================
            // 2. LOGIKA MENAMPILKAN KOTAK AI (SAAT USER MENGETIK)
            // ==========================================
            function showAiBox() {
                if (aiBox) aiBox.classList.remove('hidden');
                if (manualBox) manualBox.classList.add('hidden'); // Sembunyikan manual saat AI aktif
                if (idKamusInput) idKamusInput.value = ''; // Reset pilihan manual
                if (tomSelectInstance) tomSelectInstance.clear(); // Reset Tom Select
            }

            // Event listener untuk tombol "Rekomendasi kurang tepat? Cari Manual"
            if (btnShowManual) {
                btnShowManual.addEventListener('click', function(e) {
                    e.preventDefault();
                    showManualBox();
                });
            }

            // ==========================================
            // 3. LOGIKA FETCH AI (INPUT PERMASALAHAN)
            // ==========================================
            if (inputPermasalahan) {
                inputPermasalahan.addEventListener('input', function() {
                    clearTimeout(debounceTimer);
                    const text = this.value;

                    // Jika user mengetik ulang, tutup manual & tampilkan AI Box
                    showAiBox();

                    if (text.length < 15) {
                        if(aiBox) aiBox.classList.add('hidden');
                        idKamusInput.value = '';
                        resultsBox.innerHTML = '';
                        return;
                    }

                    debounceTimer = setTimeout(() => {
                        if(aiBox) aiBox.classList.remove('hidden');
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
                            // A. Server Error
                            if (data.error) {
                                resultsBox.innerHTML = `<div class="text-xs text-red-500 p-4 bg-red-50 dark:bg-red-500/10 rounded-xl">${data.error}</div>`;
                                return;
                            }

                            // B. AI Kosong (Threshold 70% tidak terpenuhi)
                            if (data.status === 'empty') {
                                resultsBox.innerHTML = `<div class="text-xs text-blue-700 dark:text-blue-300 italic p-4 text-center bg-white dark:bg-[#0F1014] rounded-xl border border-blue-100 dark:border-blue-500/20">${data.message}</div>`;
                                
                                // Tampilkan pesan AI, DAN munculkan manual box di bawahnya
                                showManualBox(); 
                                return;
                            }
                            
                            // C. Array Kosong
                            resultsBox.innerHTML = '';
                            if (Array.isArray(data) && data.length === 0) {
                                resultsBox.innerHTML = `<div class="text-xs text-blue-700 dark:text-blue-300 italic p-4 text-center bg-white dark:bg-[#0F1014] rounded-xl border border-blue-100 dark:border-blue-500/20">Belum ada program yang cocok. Anda tetap bisa melanjutkan pengisian manual.</div>`;
                                showManualBox(); 
                                return;
                            }

                            // D. Array Berisi Rekomendasi
                            if (Array.isArray(data)) {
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
                            }
                            window.lucide && lucide.createIcons();
                        })
                        .catch(err => {
                            resultsBox.innerHTML = `<div class="text-xs text-red-500 p-4 bg-red-50 dark:bg-red-500/10 rounded-xl">Gagal memuat rekomendasi: ${err.message}</div>`;
                        });
                    }, 800);
                });
            }
        });
    </script>
    @endpush
</x-layouts.publik>