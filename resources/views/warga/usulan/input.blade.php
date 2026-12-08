<x-layouts.publik title="Buat Usulan Baru — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">
    
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            .custom-scrollbar::-webkit-scrollbar { width: 6px; }
            .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
            .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }
            
            /* Tom Select Styling */
            .ts-dropdown .optgroup-header { background-color: #f1f5f9 !important; color: #0f172a !important; font-weight: 900 !important; text-transform: uppercase !important; font-size: 0.75rem !important; letter-spacing: 0.05em !important; padding: 10px 12px !important; border-top: 1px solid #cbd5e1 !important; border-bottom: 1px solid #cbd5e1 !important; }
            .ts-dropdown .option { padding: 10px 12px !important; border-bottom: 1px solid #f8fafc !important; }
            .ts-dropdown .option:hover, .ts-dropdown .active { background-color: #EFF6FF !important; color: #1d4ed8 !important; }
        </style>
    @endpush

    {{-- ========== HERO SECTION ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-7xl mx-auto px-6 text-center">
            <h1 class="text-3xl md:text-5xl font-black tracking-tighter leading-[1.1] mb-4">Buat Usulan Baru</h1>
            <p class="text-base text-slate-400 font-medium">Lengkapi detail aspirasi Anda. AI kami siap membantu mencocokkan dengan program pemerintah.</p>
        </div>
    </section>

    {{-- ========== AREA KONTEN ========== --}}
    <main class="relative -mt-10 z-10 pb-24">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div x-data="{ 
                    step: 1, 
                    isSubmitting: false,
                    validateStep1() {
                        if (document.getElementById('permasalahan').value.length < 15) { alert('Mohon isi permasalahan minimal 15 karakter.'); return false; }
                        if (document.getElementById('id_kamus').value === '') { alert('Mohon pilih salah satu program (dari rekomendasi AI atau pilihan manual).'); return false; }
                        return true;
                    },
                    goToStep2() {
                        if (this.validateStep1()) {
                            this.step = 2;
                            setTimeout(() => { window.dispatchEvent(new Event('init-map')); }, 200);
                        }
                    }
                 }" 
                 class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 md:p-8 space-y-6">

                {{-- Step Indicator --}}
                <div class="flex items-center justify-center mb-8 gap-4 border-b border-slate-100 pb-6">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm transition-colors duration-300"
                             :class="step >= 1 ? 'bg-primary-600 text-white shadow-md' : 'bg-slate-100 text-slate-500'">1</div>
                        <span class="text-sm font-bold" :class="step >= 1 ? 'text-slate-900' : 'text-slate-400'">Detail Masalah</span>
                    </div>
                    <div class="w-12 h-0.5 bg-slate-200"></div>
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm transition-colors duration-300"
                             :class="step >= 2 ? 'bg-primary-600 text-white shadow-md' : 'bg-slate-100 text-slate-500'">2</div>
                        <span class="text-sm font-bold" :class="step >= 2 ? 'text-slate-900' : 'text-slate-400'">Lokasi & Harga</span>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-800">
                        @foreach ($errors->all() as $error)<div>• {{ $error }}</div>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('warga.usulan.rekomendasi') }}">
                    @csrf
                    <input type="hidden" name="id_kamus" id="id_kamus" value="{{ old('id_kamus', session('usulan_baru.id_kamus') ?? '') }}">

                    {{-- ================= STEP 1: PERMASALAHAN & AI ================= --}}
                    <div x-show="step === 1" x-transition.opacity.duration.300ms>
                        
                        <div class="mb-5">
                            <label class="block text-sm font-bold text-slate-900 mb-2">
                                Ceritakan Permasalahan / Usulan Anda <span class="text-red-500">*</span>
                            </label>
                                <textarea name="permasalahan" id="permasalahan" rows="4" required minlength="10"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-50 text-sm px-4 py-3 text-slate-900 focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition resize-none placeholder:text-slate-400"
                                    placeholder="Contoh: Jalan di RT 05 rusak parah dan berlubang, sering terjadi kecelakaan...">{{ old('permasalahan', session('usulan_baru.permasalahan') ?? '') }}</textarea>
                            <p class="text-[11px] font-medium text-slate-500 mt-2">Ketik minimal 15 karakter agar AI dapat mencari rekomendasi.</p>
                        </div>

                        <div class="mb-5">
                            <label class="block text-sm font-bold text-slate-900 mb-2">
                                Manfaat yang Diharapkan <span class="text-red-500">*</span>
                            </label>
                            <textarea name="manfaat" id="manfaat" rows="3" required minlength="10"
                                      class="w-full rounded-xl border border-slate-300 bg-slate-50 text-sm px-4 py-3 text-slate-900 focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition resize-none placeholder:text-slate-400"
                                      placeholder="Contoh: Warga dapat melintas dengan aman, mengurangi risiko kecelakaan, dan memperlancar akses ekonomi.">{{ old('manfaat', session('usulan_baru.manfaat') ?? '') }}</textarea>
                        </div>

                        {{-- AI Recommendation Box --}}
                        <div id="aiRecommendation" class="hidden bg-blue-50/50 border border-blue-200 rounded-2xl p-5 mb-6 transition-all duration-300">
                            <div class="flex items-center gap-3 mb-3">
                                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="sparkles" class="w-4 h-4 text-blue-600"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-blue-900">Rekomendasi AI</h3>
                                    <p class="text-[11px] text-blue-700 mt-0.5">Pilih salah satu program yang paling sesuai:</p>
                                </div>
                            </div>
                            <div id="kamusResults" class="space-y-2.5 max-h-[300px] overflow-y-auto custom-scrollbar pr-1">
                                <!-- Hasil AJAX -->
                            </div>

                            <div class="mt-4 pt-3 border-t border-blue-200 text-center">
                                <button type="button" id="btnShowManual" class="text-xs font-bold text-blue-700 hover:text-blue-900 underline underline-offset-2 transition">
                                    Rekomendasi kurang tepat? Cari Program Secara Manual
                                </button>
                            </div>
                        </div>

                        {{-- DROPDOWN PILIHAN MANUAL --}}
                        <div id="manualSelectionBox" class="hidden mb-6 bg-slate-50 border border-slate-200 rounded-2xl p-5">
                            <label class="block text-sm font-bold text-slate-900 mb-2">
                                Pilih Program / Kategori Manual <span class="text-red-500">*</span>
                            </label>
                            <p class="text-xs text-slate-500 mb-3">Karena AI tidak menemukan yang cocok, silakan cari program secara manual di bawah ini.</p>
                            <select id="manual_kamus" data-searchable-select data-allow-empty="false" data-placeholder="Ketik untuk mencari kamus usulan..." class="w-full">
                                <option value=""></option>
                                @foreach ($allKamus->groupBy(fn($i) => ($i->kategori?->kode_kategori ?? '99') . '. ' . ($i->kategori?->nama_kategori ?? 'Lainnya')) as $kategoriLabel => $items)
                                    <optgroup label="{{ $kategoriLabel }}">
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}">{{ $item->kode }} - {{ $item->nama_item }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex justify-end pt-4 border-t border-slate-100 mt-6">
                            <button type="submit" class="w-full sm:w-auto bg-primary-600 hover:bg-primary-700 text-sm text-white font-bold rounded-xl px-10 py-3.5 transition shadow-lg shadow-primary-600/30 flex items-center justify-center gap-2">
                                Lanjut ke Lokasi & Harga <i data-lucide="arrow-right" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const idKamusInput = document.getElementById('id_kamus');
            
            // ✅ PERBAIKAN: Jika ini adalah mode Edit Usulan, tampilkan kotak manual secara otomatis
            // agar warga bisa melihat/mengubah pilihan program yang sudah dipilih sebelumnya.
            if (idKamusInput && idKamusInput.value !== '') {
                const btnShowManual = document.getElementById('btnShowManual');
                if (btnShowManual) {
                    btnShowManual.click(); // Simulasi klik untuk membuka dropdown manual
                }
            }
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            const inputPermasalahan = document.getElementById('permasalahan');
            const aiBox = document.getElementById('aiRecommendation');
            const resultsBox = document.getElementById('kamusResults');
            const idKamusInput = document.getElementById('id_kamus');
            const manualBox = document.getElementById('manualSelectionBox');
            const btnShowManual = document.getElementById('btnShowManual');
            let debounceTimer;
            let tomSelectInstance = null;

            function showManualBox() {
                if (manualBox) manualBox.classList.remove('hidden');
                if (aiBox) aiBox.classList.remove('hidden');
                if (!tomSelectInstance && document.getElementById('manual_kamus')) {
                    tomSelectInstance = new TomSelect("#manual_kamus", {
                        placeholder: "Ketik nama program atau kategori...",
                        allowEmptyOption: false,
                        maxOptions: null,
                        dropdownParent: 'body',
                        onChange: function(value) { idKamusInput.value = value; }
                    });
                }
            }

            function showAiBox() {
                if (aiBox) aiBox.classList.remove('hidden');
                if (manualBox) manualBox.classList.add('hidden');
                if (idKamusInput) idKamusInput.value = '';
                if (tomSelectInstance) tomSelectInstance.clear();
            }

            if (btnShowManual) {
                btnShowManual.addEventListener('click', function(e) { e.preventDefault(); showManualBox(); });
            }

            if (inputPermasalahan) {
                inputPermasalahan.addEventListener('input', function() {
                    clearTimeout(debounceTimer);
                    const text = this.value;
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
                            <div class="flex flex-col items-center justify-center gap-2 text-xs text-blue-600 animate-pulse p-6 bg-white rounded-xl border border-blue-100">
                                <i data-lucide="loader-2" class="w-6 h-6 animate-spin mb-1"></i>
                                <span class="font-bold text-sm">Menganalisis kesesuaian...</span>
                                <span class="text-[10px] text-blue-400">AI sedang membaca konteks usulan Anda.</span>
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
                            if (data.error) { resultsBox.innerHTML = `<div class="text-xs text-red-500 p-4 bg-red-50 rounded-xl">${data.error}</div>`; return; }
                            if (data.status === 'empty') {
                                resultsBox.innerHTML = `<div class="text-xs text-blue-700 italic p-4 text-center bg-white rounded-xl border border-blue-100">${data.message}</div>`;
                                showManualBox(); return;
                            }
                            resultsBox.innerHTML = '';
                            if (Array.isArray(data) && data.length === 0) {
                                resultsBox.innerHTML = `<div class="text-xs text-blue-700 italic p-4 text-center bg-white rounded-xl border border-blue-100">Belum ada program yang cocok. Anda tetap bisa melanjutkan pengisian manual.</div>`;
                                showManualBox(); return;
                            }
                            if (Array.isArray(data)) {
                                data.forEach(item => {
                                    resultsBox.innerHTML += `
                                        <label class="group flex items-start gap-3 p-3.5 bg-white border border-slate-200 rounded-xl cursor-pointer hover:border-blue-400 transition-all has-[:checked]:border-primary-500 has-[:checked]:ring-1 has-[:checked]:ring-primary-500 has-[:checked]:bg-primary-50/30 shadow-sm">
                                            <input type="radio" name="pilihan_kamus" value="${item.id}" class="mt-0.5 w-4 h-4 text-primary-600 focus:ring-primary-500 border-slate-300" onchange="document.getElementById('id_kamus').value = this.value">
                                            <div class="flex-1 min-w-0">
                                                
                                                {{-- Perhatikan tanda "<" di awal div di bawah ini --}}
                                                <div class="text-sm font-bold text-slate-900 dark:text-white leading-snug">${item.nama_item}</div>
                                                
                                                ${item.alasan ? `<div class="text-sm text-slate-700 mt-1 italic leading-tight">"${item.alasan}"</div>` : ''}
                                                
                                                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                                    <span class="text-[10px] px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold border border-emerald-200">${item.similarity}</span>
                                                    <span class="text-[10px] px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200">${item.kategori}</span>
                                                </div>
                                            </div>
                                        </label>
                                    `;
                                });
                            }
                            window.lucide && lucide.createIcons();
                        })
                        .catch(err => { resultsBox.innerHTML = `<div class="text-xs text-red-500 p-4 bg-red-50 rounded-xl">Gagal memuat rekomendasi: ${err.message}</div>`; });
                    }, 800);
                });
            }
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            const hasSession = {{ session()->has('edit_usulan_id') ? 'true' : 'false' }};
            const sessionKamus = "{{ session('usulan_baru.id_kamus') ?? '' }}";

            if (hasSession) {
                // 1. Paksa buka kotak pilihan manual
                const btnShowManual = document.getElementById('btnShowManual');
                if (btnShowManual) {
                    btnShowManual.click(); 
                }

                // 2. Tunggu TomSelect selesai inisialisasi, lalu pilih nilainya
                setTimeout(() => {
                    const manualSelect = document.getElementById('manual_kamus');
                    if (manualSelect && manualSelect.tomselect) {
                        if (sessionKamus && sessionKamus !== 'null' && sessionKamus !== '') {
                            manualSelect.tomselect.setValue(sessionKamus, true);
                            document.getElementById('id_kamus').value = sessionKamus;
                        }
                    }
                }, 600); // Waktu tunggu agar library TomSelect siap
            }
        });
    </script>
    @endpush
</x-layouts.publik>