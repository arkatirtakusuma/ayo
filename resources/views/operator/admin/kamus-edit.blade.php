<x-layouts.operator title="Edit Kamus — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="kamus">

    <div class="max-w-5xl mx-auto space-y-6 pb-12">
        {{-- Header --}}
        <div class="flex items-center gap-4">
            <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $item->tahun_kamus]) }}" 
               class="w-10 h-10 rounded-full bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 flex items-center justify-center text-slate-500 hover:text-primary-600 hover:border-primary-300 dark:hover:border-primary-500/50 hover:bg-primary-50 dark:hover:bg-primary-500/20 transition shadow-sm">
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Edit Item Kamus</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5 flex items-center gap-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300 font-mono text-xs font-bold border border-slate-200 dark:border-white/5">{{ $item->kode }}</span>
                    <span>·</span>
                    <span>Tahun {{ $item->tahun_kamus }}</span>
                </p>
            </div>
        </div>

        {{-- Alerts --}}
        @if (session('sukses'))
            <x-alert type="success" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" title="Gagal">{{ session('error') }}</x-alert>
        @endif
        @if (session('warning'))
            <x-alert type="warning" title="Peringatan">{{ session('warning') }}</x-alert>
        @endif

        @php
            $krit = $item->kriteria->first();
            $kewenanganVal = $krit?->kewenangan_hasil?->value ?? '';
            $skpdVal = $krit?->id_skpd_pelaksana ?? '';
        @endphp

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl shadow-sm overflow-hidden"
             x-data="{ kewenangan: '{{ old('kewenangan', $kewenanganVal) }}' }">
            
            <form id="formEditKamus" method="POST" action="{{ route('operator.bappeda.kamus.update', $item->id) }}" class="relative flex flex-col">
                @csrf
                @method('PUT')
                <input type="hidden" name="_diff_confirmed" id="_diff_confirmed" value="">

                {{-- Error Validasi --}}
                @if ($errors->any())
                    <div class="p-4 bg-red-50 dark:bg-red-500/10 border-b border-red-200 dark:border-red-500/20 text-sm text-red-800 dark:text-red-400">
                        <div class="font-bold mb-1 flex items-center gap-2"><i data-lucide="alert-circle" class="w-4 h-4"></i> Terdapat kesalahan:</div>
                        <ul class="list-disc list-inside space-y-0.5 ml-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="p-6 md:p-8 space-y-8">
                    
                    {{-- ================= SECTION 1: INFORMASI DASAR ================= --}}
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-widest mb-4 flex items-center gap-2 border-b border-slate-100 dark:border-white/5 pb-2">
                            <i data-lucide="info" class="w-4 h-4 text-primary-600"></i> Informasi Dasar
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-5">

                            {{-- Baris 1: Kode (depan) + Nama Item --}}
                            <div class="md:col-span-3">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Kode Item</label>
                                <input type="text" value="{{ $item->kode }}" disabled
                                       class="w-full rounded-xl border border-slate-200 dark:border-white/5 bg-slate-100 dark:bg-white/5 text-sm px-4 py-2.5 text-slate-500 dark:text-slate-400 cursor-not-allowed font-mono font-bold">
                            </div>

                            <div class="md:col-span-9">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Item <span class="text-red-500">*</span></label>
                                {{-- Border diperjelas via inline style --}}
                                <div class="rounded-xl overflow-hidden" style="border: 1px solid #d1d3d6 !important;">
                                    <input type="text" name="nama_item" value="{{ old('nama_item', $item->nama_item) }}" required
                                           class="w-full border-0 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1014] focus:outline-none focus:ring-0">
                                </div>
                            </div>

                            {{-- Baris 2: Kategori (full width) --}}
                            <div class="md:col-span-12">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Kategori <span class="text-red-500">*</span></label>
                                <select name="id_kategori_item" required
                                        data-searchable-select
                                        data-allow-empty="false"
                                        data-placeholder="Cari kategori..."
                                        class="w-full">
                                    <option value=""></option>
                                    @foreach($kategoris as $kat)
                                        <option value="{{ $kat->id }}" {{ old('id_kategori_item', $item->id_kategori_item) == $kat->id ? 'selected' : '' }}>
                                            {{ $kat->kode_kategori }} - {{ $kat->nama_kategori }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Baris 3: Status Perubahan + Kewenangan (sebaris) --}}
                            <div class="md:col-span-6">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Status Perubahan <span class="text-red-500">*</span></label>
                                <div class="rounded-xl overflow-hidden" style="border: 1px solid #d1d3d6 !important;">
                                    <select name="status_perubahan" required
                                            class="w-full border-0 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1014] focus:outline-none focus:ring-0">
                                        <option value="TETAP" {{ old('status_perubahan', $item->status_perubahan) === 'TETAP' ? 'selected' : '' }}>TETAP (Tidak ada perubahan)</option>
                                        <option value="BERUBAH" {{ old('status_perubahan', $item->status_perubahan) === 'BERUBAH' ? 'selected' : '' }}>BERUBAH (Ada perubahan material)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="md:col-span-6">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Kewenangan</label>
                                <div class="rounded-xl overflow-hidden" style="border: 1px solid #d1d3d6 !important;">
                                    <select name="kewenangan" x-model="kewenangan"
                                            class="w-full border-0 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1014] focus:outline-none focus:ring-0">
                                        <option value="">Belum diatur</option>
                                        <option value="KELURAHAN" {{ old('kewenangan', $kewenanganVal) === 'KELURAHAN' ? 'selected' : '' }}>{{ label_kelurahan() }}</option>
                                        <option value="KECAMATAN" {{ old('kewenangan', $kewenanganVal) === 'KECAMATAN' ? 'selected' : '' }}>{{ label_wilayah() }}</option>
                                        <option value="SKPD" {{ old('kewenangan', $kewenanganVal) === 'SKPD' ? 'selected' : '' }}>SKPD</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Baris 4: SKPD Pengampu (conditional, full width) --}}
                            <div class="md:col-span-12" x-show="kewenangan === 'SKPD'" x-transition style="display: none;">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">SKPD Pengampu</label>
                                <select name="id_skpd_pelaksana"
                                        data-searchable-select
                                        data-allow-empty="true"
                                        data-placeholder="Cari SKPD...">
                                    <option value=""></option>
                                    @foreach($allSkpd as $skpd)
                                        <option value="{{ $skpd->id }}" {{ old('id_skpd_pelaksana', $skpdVal) == $skpd->id ? 'selected' : '' }}>
                                            {{ $skpd->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- ================= SECTION 2: HARGA & SATUAN ================= --}}
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-widest mb-4 flex items-center gap-2 border-b border-slate-100 dark:border-white/5 pb-2">
                            <i data-lucide="banknote" class="w-4 h-4 text-emerald-600"></i> Harga & Satuan
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                            
                            {{-- Satuan --}}
                            <div class="md:col-span-4">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Satuan</label>
                                <div class="rounded-xl overflow-hidden" style="border: 1px solid #d1d3d6 !important;">
                                    <input type="text" name="satuan" value="{{ old('satuan', $item->satuan) }}" placeholder="Misal: Meter, Unit, Orang"
                                           class="w-full border-0 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1014] focus:outline-none focus:ring-0">
                                </div>
                            </div>

                            {{-- Harga Min --}}
                            <div class="md:col-span-4">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Harga Min (Rp)</label>
                                <div class="rounded-xl overflow-hidden" style="border: 1px solid #d1d3d6 !important;">
                                    <input type="number" name="harga_satuan_min" value="{{ old('harga_satuan_min', $item->harga_satuan_min) }}"
                                           class="w-full border-0 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1014] focus:outline-none focus:ring-0">
                                </div>
                            </div>

                            {{-- Harga Max --}}
                            <div class="md:col-span-4">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Harga Max (Rp)</label>
                                <div class="rounded-xl overflow-hidden" style="border: 1px solid #d1d3d6 !important;">
                                    <input type="number" name="harga_satuan_max" value="{{ old('harga_satuan_max', $item->harga_satuan_max) }}"
                                           class="w-full border-0 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1014] focus:outline-none focus:ring-0">
                                </div>
                            </div>

                            {{-- Harga Teks --}}
                            <div class="md:col-span-12">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Harga Satuan Teks (Alternatif)</label>
                                <div class="rounded-xl overflow-hidden" style="border: 1px solid #d1d3d6 !important;">
                                    <textarea name="harga_satuan_teks" rows="2" placeholder="Gunakan ini jika harga tidak berupa angka murni..."
                                              class="w-full border-0 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1014] focus:outline-none focus:ring-0 resize-y">{{ old('harga_satuan_teks', $item->harga_satuan_teks) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ================= SECTION 3: DESKRIPSI LENGKAP ================= --}}
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-widest mb-4 flex items-center gap-2 border-b border-slate-100 dark:border-white/5 pb-2">
                            <i data-lucide="file-text" class="w-4 h-4 text-amber-600"></i> Deskripsi Lengkap
                        </h2>
                        <div class="space-y-6">
                            
                            {{-- Definisi --}}
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">Definisi Operasional</label>
                                <input type="hidden" name="definisi_operasional" id="input_definisi_edit" value="{{ old('definisi_operasional', $item->definisi_operasional) }}">
                                <div class="bg-white dark:bg-[#0F1014] rounded-xl border border-slate-300 dark:border-white/10 overflow-hidden shadow-sm">
                                    <div id="editor_definisi_edit" class="min-h-[150px] text-sm text-slate-800 dark:text-slate-200"></div>
                                </div>
                            </div>

                            {{-- Syarat --}}
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">Syarat & Ketentuan</label>
                                <input type="hidden" name="syarat_ketentuan" id="input_syarat_edit" value="{{ old('syarat_ketentuan', $item->syarat_ketentuan) }}">
                                <div class="bg-white dark:bg-[#0F1014] rounded-xl border border-slate-300 dark:border-white/10 overflow-hidden shadow-sm">
                                    <div id="editor_syarat_edit" class="min-h-[150px] text-sm text-slate-800 dark:text-slate-200"></div>
                                </div>
                            </div>

                        </div>
                    </div>

                    {{-- ================= SECTION 4: KEYWORDS AI ================= --}}
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-widest mb-4 flex items-center gap-2 border-b border-slate-100 dark:border-white/5 pb-2">
                            <i data-lucide="tags" class="w-4 h-4 text-indigo-600"></i> Keywords Pencarian AI
                        </h2>
                        <div class="bg-indigo-50/50 dark:bg-indigo-500/10 border border-indigo-100 dark:border-indigo-500/20 rounded-xl p-4">
                            <label class="block text-xs font-bold text-indigo-900 dark:text-indigo-300 mb-2">Kata Kunci / Sinonim (Opsional)</label>
                            
                            <!-- Input Tom Select -->
                            <input type="text" id="edit-keywords" value="{{ old('keywords', $item->keywords) }}">
                            <!-- Input Hidden -->
                            <input type="hidden" name="keywords" id="edit-hidden-keywords" value="{{ old('keywords', $item->keywords) }}">
                            
                            <p class="text-[11px] text-indigo-600/80 dark:text-indigo-400/80 mt-2">Ketik keyword lalu tekan <strong>Enter</strong> atau <strong>Koma</strong>. Memudahkan AI menangkap bahasa warga (misal: gorong-gorong, selokan).</p>
                        </div>
                    </div>

                </div>

                {{-- ================= STICKY FOOTER ACTIONS ================= --}}
                <div class="sticky bottom-0 bg-white dark:bg-[#16171C] border-t border-slate-200 dark:border-white/10 px-6 py-4 flex justify-between items-center z-10 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)]">
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium hidden sm:block">
                        <i data-lucide="shield-check" class="w-4 h-4 inline-block mr-1 text-emerald-500"></i> Perubahan akan dicatat dalam audit log.
                    </p>
                    <div class="flex gap-3 w-full sm:w-auto">
                        <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $item->tahun_kamus]) }}"
                           class="w-full sm:w-auto px-6 py-2.5 text-sm font-bold text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-white/5 border border-slate-300 dark:border-white/10 hover:bg-slate-100 dark:hover:bg-white/10 rounded-xl transition text-center">
                            Batal
                        </a>
                        <button type="submit" id="btnSubmitForm"
                                class="w-full sm:w-auto px-8 py-2.5 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 shadow-lg shadow-primary-600/30 rounded-xl transition disabled:opacity-70 disabled:cursor-wait flex items-center justify-center gap-2">
                            
                            {{-- Ikon Spinner CSS Murni --}}
                            <svg id="btn-spinner" class="hidden w-4 h-4 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>

                            <span id="btn-text">Simpan Perubahan</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <style>
        /* Perbaikan Warna Quill di Dark Mode */
        .dark .ql-toolbar.ql-snow { border-color: rgba(255,255,255,0.1) !important; background-color: rgba(255,255,255,0.02) !important; }
        .dark .ql-container.ql-snow { border-color: rgba(255,255,255,0.1) !important; }
        .dark .ql-snow .ql-stroke { stroke: #cbd5e1 !important; }
        .dark .ql-snow .ql-fill { fill: #cbd5e1 !important; }
        .dark .ql-snow .ql-picker { color: #cbd5e1 !important; }

        /* Mempercantik tombol X di dalam tag Tom Select */
        .ts-wrapper .item .remove {
            border-left: 1px solid rgba(0,0,0,0.1);
            padding: 0 6px;
            color: #ef4444;
            font-weight: bold;
            transition: all 0.2s;
        }
        .dark .ts-wrapper .item .remove {
            border-left: 1px solid rgba(255,255,255,0.2);
            color: #f87171;
        }
        .ts-wrapper .item .remove:hover {
            background-color: rgba(239, 68, 68, 0.1);
            border-radius: 0 3px 3px 0;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inisialisasi Tom Select untuk Keywords
            const elEditKeywords = document.getElementById('edit-keywords');
            let tsKeywords = null;

            if (elEditKeywords) {
                tsKeywords = new TomSelect('#edit-keywords', {
                    plugins: ['remove_button'],
                    delimiter: ',',
                    create: function(input) {
                        const cleanInput = input.replace(/,/g, '').trim();
                        if (!cleanInput) return null; 
                        return { value: cleanInput, text: cleanInput };
                    },
                    createOnBlur: true,
                    persist: false,
                    placeholder: 'Ketik keyword lalu Enter...',
                    dropdownParent: 'body',
                    onChange: function(values) {
                        const filteredValues = values.filter(v => v.trim() !== '');
                        document.getElementById('edit-hidden-keywords').value = filteredValues.join(', ');
                    }
                });
            }

            // ===== FITUR LOADING TOMBOL SIMPAN =====
            const formEditKamus = document.getElementById('formEditKamus');
            if (formEditKamus) {
                formEditKamus.addEventListener('submit', function() {
                    // 1. Pastikan keyword yang menggantung ikut tersimpan
                    if (tsKeywords) {
                        const currentText = tsKeywords.control_input.value.trim();
                        if (currentText !== '' && currentText !== ',') {
                            tsKeywords.createItem(currentText); 
                        }
                        const finalValues = tsKeywords.items.filter(v => v.trim() !== '');
                        document.getElementById('edit-hidden-keywords').value = finalValues.join(', ');
                    }

                    // 2. Ubah tombol jadi Loading (Menggunakan elemen SVG yang sudah ada)
                    const btn = document.getElementById('btnSubmitForm');
                    const spinner = document.getElementById('btn-spinner');
                    const text = document.getElementById('btn-text');
                    
                    if (btn && spinner && text) {
                        text.textContent = 'Menyinkronkan AI...';
                        spinner.classList.remove('hidden');
                        btn.disabled = true;
                        btn.classList.add('opacity-70', 'cursor-wait');
                    }
                });
            }
        });

        // Quill & Sync Logic
        (function () {
            'use strict';
            function initAll() {
                const elDef     = document.getElementById('editor_definisi_edit');
                const elSyar    = document.getElementById('editor_syarat_edit');
                const inputDef  = document.getElementById('input_definisi_edit');
                const inputSyar = document.getElementById('input_syarat_edit');
                const form      = document.getElementById('formEditKamus');

                if (!elDef || !elSyar || !inputDef || !inputSyar || !form) return;
                if (typeof Quill === 'undefined') return;

                let qDef = null, qSyar = null;

                try {
                    qDef = Quill.find(elDef) || new Quill(elDef, {
                        theme: 'snow',
                        modules: { toolbar: [['bold','italic','underline'],[{list:'ordered'},{list:'bullet'}],['clean']] }
                    });
                    if (!qDef.getText().trim() && inputDef.value) qDef.root.innerHTML = inputDef.value;
                } catch (e) { console.error(e); }

                try {
                    qSyar = Quill.find(elSyar) || new Quill(elSyar, {
                        theme: 'snow',
                        modules: { toolbar: [['bold','italic','underline'],[{list:'ordered'},{list:'bullet'}],['clean']] }
                    });
                    if (!qSyar.getText().trim() && inputSyar.value) qSyar.root.innerHTML = inputSyar.value;
                } catch (e) { console.error(e); }

                function syncNow() {
                    if (qDef && inputDef)   inputDef.value  = qDef.root.innerHTML;
                    if (qSyar && inputSyar) inputSyar.value = qSyar.root.innerHTML;
                }

                if (qDef)  qDef.on('text-change', syncNow);
                if (qSyar) qSyar.on('text-change', syncNow);

                form.addEventListener('submit', syncNow, true);
                if (typeof FormData !== 'undefined') {
                    form.addEventListener('formdata', (e) => {
                        if (qDef)  e.formData.set('definisi_operasional', qDef.root.innerHTML);
                        if (qSyar) e.formData.set('syarat_ketentuan', qSyar.root.innerHTML);
                    });
                }
                window.__kamusEditSync = syncNow;
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initAll);
            } else {
                initAll();
            }
        })();

        // ✅ Re-init Tom Select untuk SKPD saat Alpine menampilkan (fix display:none bug)
        document.addEventListener('alpine:init', () => {
            const elSkpd = document.querySelector('select[name="id_skpd_pelaksana"]');
            if (!elSkpd) return;

            const parent = elSkpd.closest('[x-show="kewenangan === \'SKPD\'"]');
            if (!parent) return;

            const observer = new MutationObserver((mutations) => {
                mutations.forEach((m) => {
                    if (m.attributeName === 'style') {
                        const isVisible = !parent.style.display || parent.style.display !== 'none';
                        if (isVisible && elSkpd && !elSkpd.tomselect && typeof TomSelect !== 'undefined') {
                            new TomSelect(elSkpd, {
                                create: false,
                                allowEmptyOption: true,
                                dropdownParent: 'body',
                                placeholder: elSkpd.dataset.placeholder || 'Cari SKPD...',
                                onChange: function(value) {
                                    elSkpd.dispatchEvent(new Event('change', { bubbles: true }));
                                },
                            });
                        }
                    }
                });
            });

            observer.observe(parent, { attributes: true });
        });
    </script>
    @endpush

    @include('operator.admin._kamus-diff-modal')

</x-layouts.operator>