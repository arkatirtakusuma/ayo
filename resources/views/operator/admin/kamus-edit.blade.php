<x-layouts.operator title="Edit Kamus — AYO" active-menu="kamus">
    <div class="mb-6">
        <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $item->tahun_kamus]) }}" class="text-sm text-primary-600 hover:underline mb-2 inline-block">&larr; Kembali</a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Edit Item Kamus</h1>
        <p class="text-sm text-slate-500">Kode: {{ $item->kode }} · Tahun: {{ $item->tahun_kamus }}</p>
    </div>

    {{-- Success alert v17.2 --}}
    @if (session('sukses'))
    <x-alert type="success" class="mb-4 max-w-4xl" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif

    @if (session('error'))
    <x-alert type="error" class="mb-4 max-w-4xl" title="Gagal">{{ session('error') }}</x-alert>
    @endif

    @php
        $krit = $item->kriteria->first();
        $kewenanganVal = $krit?->kewenangan_hasil?->value ?? '';
        $skpdVal = $krit?->id_skpd_pelaksana ?? '';
    @endphp

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 max-w-4xl"
         x-data="{ kewenangan: '{{ old('kewenangan', $kewenanganVal) }}' }">
        <form id="formEditKamus" method="POST" action="{{ route('operator.bappeda.kamus.update', $item->id) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_diff_confirmed" id="_diff_confirmed" value="">

            {{-- Error validasi --}}
            @if ($errors->any())
                <div class="mb-4 p-3 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 rounded-lg text-sm text-red-800 dark:text-red-300">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Kategori --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium mb-1">Kategori</label>
                    <select name="id_kategori_item" required
                            class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id }}"
                                {{ old('id_kategori_item', $item->id_kategori_item) == $kat->id ? 'selected' : '' }}>
                                {{ $kat->kode_kategori }} - {{ $kat->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Kode (readonly) --}}
                <div>
                    <label class="block text-xs font-medium mb-1">Kode Item</label>
                    <input type="text" value="{{ $item->kode }}" disabled
                           class="w-full rounded-lg border-slate-200 bg-slate-100 dark:bg-white/10 dark:border-white/5 text-sm px-3 py-2 text-slate-500 cursor-not-allowed">
                </div>

                {{-- Status Perubahan --}}
                <div>
                    <label class="block text-xs font-medium mb-1">Status Perubahan <span class="text-red-500">*</span></label>
                    <select name="status_perubahan" required
                            class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                        <option value="TETAP" {{ old('status_perubahan', $item->status_perubahan) === 'TETAP' ? 'selected' : '' }}>
                            TETAP — tidak ada perubahan material
                        </option>
                        <option value="BERUBAH" {{ old('status_perubahan', $item->status_perubahan) === 'BERUBAH' ? 'selected' : '' }}>
                            BERUBAH — ada perubahan definisi, harga, atau syarat
                        </option>
                    </select>
                    <p class="text-[10px] text-slate-500 mt-1">
                        Pilih <strong>BERUBAH</strong> jika mengubah definisi/harga/syarat. Pilih <strong>TETAP</strong> untuk koreksi kosmetik.
                    </p>
                </div>

                {{-- Nama Item --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium mb-1">Nama Item</label>
                    <input type="text" name="nama_item" value="{{ old('nama_item', $item->nama_item) }}" required
                           class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>

                {{-- Satuan --}}
                <div>
                    <label class="block text-xs font-medium mb-1">Satuan</label>
                    <input type="text" name="satuan" value="{{ old('satuan', $item->satuan) }}"
                           class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>

                {{-- Harga Min & Max --}}
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium mb-1">Harga Min</label>
                        <input type="number" name="harga_satuan_min" value="{{ old('harga_satuan_min', $item->harga_satuan_min) }}"
                               class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Harga Max</label>
                        <input type="number" name="harga_satuan_max" value="{{ old('harga_satuan_max', $item->harga_satuan_max) }}"
                               class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                </div>

                {{-- Harga Teks --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium mb-1">Harga Satuan Teks (Alternatif)</label>
                    <textarea name="harga_satuan_teks" rows="2"
                              class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">{{ old('harga_satuan_teks', $item->harga_satuan_teks) }}</textarea>
                </div>

                {{-- Kewenangan --}}
                <div>
                    <label class="block text-xs font-medium mb-1">Kewenangan</label>
                    <select name="kewenangan" x-model="kewenangan"
                            class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        <option value="">Belum diatur</option>
                        <option value="KELURAHAN" {{ old('kewenangan', $kewenanganVal) === 'KELURAHAN' ? 'selected' : '' }}>{{ label_kelurahan() }}</option>
                        <option value="KECAMATAN" {{ old('kewenangan', $kewenanganVal) === 'KECAMATAN' ? 'selected' : '' }}>{{ label_wilayah() }}</option>
                        <option value="SKPD" {{ old('kewenangan', $kewenanganVal) === 'SKPD' ? 'selected' : '' }}>SKPD</option>
                    </select>
                </div>

                {{-- SKPD (conditional) --}}
                <div x-show="kewenangan === 'SKPD'" x-transition style="display: none;">
                    <label class="block text-xs font-medium mb-1">SKPD Pengampu</label>
                    <select name="id_skpd_pelaksana"
                            class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        <option value="">Pilih SKPD...</option>
                        @foreach($allSkpd as $skpd)
                            <option value="{{ $skpd->id }}"
                                {{ old('id_skpd_pelaksana', $skpdVal) == $skpd->id ? 'selected' : '' }}>
                                {{ $skpd->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Definisi Operasional (Quill) --}}
                <div class="md:col-span-2 mb-4">
                    <label class="block text-xs font-medium mb-2">Definisi Operasional</label>
                    <input type="hidden" name="definisi_operasional" id="input_definisi_edit"
                           value="{{ old('definisi_operasional', $item->definisi_operasional) }}">
                    <div id="editor_definisi_edit"></div>
                </div>

                {{-- Syarat & Ketentuan (Quill) --}}
                <div class="md:col-span-2 mb-4">
                    <label class="block text-xs font-medium mb-2">Syarat & Ketentuan</label>
                    <input type="hidden" name="syarat_ketentuan" id="input_syarat_edit"
                           value="{{ old('syarat_ketentuan', $item->syarat_ketentuan) }}">
                    <div id="editor_syarat_edit"></div>
                </div>
            </div>

            <div class="flex justify-end pt-4 gap-2 border-t border-slate-100 dark:border-white/5 mt-6">
                <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $item->tahun_kamus]) }}"
                   class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
    (function () {
        'use strict';
        console.log('=== [kamus-edit] Script start ===');

        function initAll() {
            const elDef     = document.getElementById('editor_definisi_edit');
            const elSyar    = document.getElementById('editor_syarat_edit');
            const inputDef  = document.getElementById('input_definisi_edit');
            const inputSyar = document.getElementById('input_syarat_edit');
            const form      = document.getElementById('formEditKamus');

            if (!elDef || !elSyar || !inputDef || !inputSyar || !form) {
                console.error('[kamus-edit] MISSING ELEMENT — cek HTML');
                return;
            }
            if (typeof Quill === 'undefined') {
                console.error('[kamus-edit] Quill library TIDAK LOADED — cek CDN/layout');
                return;
            }

            let qDef = null, qSyar = null;

            // === INIT QUILL (Quill.find untuk avoid double-init) ===
            try {
                qDef = Quill.find(elDef) || new Quill(elDef, {
                    theme: 'snow',
                    modules: { toolbar: [['bold','italic','underline'],[{list:'ordered'},{list:'bullet'}],['clean']] }
                });
                // Restore dari hidden input (old() atau DB) — hanya jika Quill kosong
                if (!qDef.getText().trim() && inputDef.value) {
                    qDef.root.innerHTML = inputDef.value;
                }
                console.log('[kamus-edit] ✓ Quill definisi ready');
            } catch (e) {
                console.error('[kamus-edit] ✗ Quill definisi FAIL:', e);
            }

            try {
                qSyar = Quill.find(elSyar) || new Quill(elSyar, {
                    theme: 'snow',
                    modules: { toolbar: [['bold','italic','underline'],[{list:'ordered'},{list:'bullet'}],['clean']] }
                });
                if (!qSyar.getText().trim() && inputSyar.value) {
                    qSyar.root.innerHTML = inputSyar.value;
                }
                console.log('[kamus-edit] ✓ Quill syarat ready');
            } catch (e) {
                console.error('[kamus-edit] ✗ Quill syarat FAIL:', e);
            }

            // === Function: sync now ===
            function syncNow(tag) {
                if (qDef && inputDef)   inputDef.value  = qDef.root.innerHTML;
                if (qSyar && inputSyar) inputSyar.value = qSyar.root.innerHTML;
                console.log('[kamus-edit] sync(' + tag + ') def_len:', inputDef.value.length);
            }

            // === LAPIS 1: text-change → sync tiap ketik ===
            if (qDef)  qDef.on('text-change',  () => syncNow('text-change-def'));
            if (qSyar) qSyar.on('text-change', () => syncNow('text-change-syar'));

            // === LAPIS 2: submit capture → sync SEBELUM listener lain ===
            form.addEventListener('submit', () => syncNow('capture-submit'), true);

            // === LAPIS 3: formdata event → last-resort override ===
            if (typeof FormData !== 'undefined') {
                form.addEventListener('formdata', (e) => {
                    if (qDef)  e.formData.set('definisi_operasional', qDef.root.innerHTML);
                    if (qSyar) e.formData.set('syarat_ketentuan', qSyar.root.innerHTML);
                    console.log('[kamus-edit] formdata override');
                });
            }

            // === LAPIS 4: expose manual sync untuk modal ===
            window.__kamusEditSync = () => syncNow('external');

            console.log('[kamus-edit] ✓ INIT SELESAI — 4 lapis sync aktif');
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAll);
        } else {
            initAll();
        }
    })();
    </script>
    @endpush

    @include('operator.admin._kamus-diff-modal')

</x-layouts.operator>