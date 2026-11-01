<x-layouts.operator title="Edit Kamus — AYO" active-menu="kamus">
    <div class="mb-6">
        <a href="{{ route('operator.bappeda.kamus.index') }}" class="text-sm text-primary-600 hover:underline mb-2 inline-block">&larr; Kembali</a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Edit Item Kamus</h1>
        <p class="text-sm text-slate-500">Kode: {{ $item->kode }}</p>
    </div>

    @php
        $krit = $item->kriteria->first();
        $kewenanganVal = $krit?->kewenangan_hasil?->value ?? '';
        $skpdVal = $krit?->id_skpd_pelaksana ?? '';
    @endphp

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 max-w-4xl" x-data="{ kewenangan: '{{ $kewenanganVal }}' }">
        <form id="formEditKamus" method="POST" action="{{ route('operator.bappeda.kamus.update', $item->id) }}" class="space-y-4">
            @csrf @method('PUT')
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Kategori & Kode --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium mb-1">Kategori</label>
                    <select name="id_kategori_item" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id }}" {{ $item->id_kategori_item == $kat->id ? 'selected' : '' }}>{{ $kat->kode_kategori }} - {{ $kat->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1">Kode Item</label>
                    <input type="text" value="{{ $item->kode }}" disabled class="w-full rounded-lg border-slate-200 bg-slate-100 dark:bg-white/10 dark:border-white/5 text-sm px-3 py-2 text-slate-500 cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1">Status Perubahan <span class="text-red-500">*</span></label>
                    <select name="status_perubahan" required
                            class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                        <option value="TETAP" {{ old('status_perubahan', $item->status_perubahan) === 'TETAP' ? 'selected' : '' }}>
                            TETAP — tidak ada perubahan material dari tahun sebelumnya
                        </option>
                        <option value="BERUBAH" {{ old('status_perubahan', $item->status_perubahan) === 'BERUBAH' ? 'selected' : '' }}>
                            BERUBAH — ada perubahan definisi, harga, atau syarat
                        </option>
                    </select>
                    <p class="text-[10px] text-slate-500 mt-1">
                        Pilih <strong>BERUBAH</strong> jika mengubah definisi operasional, harga, atau syarat ketentuan
                        dibanding tahun sebelumnya. Pilih <strong>TETAP</strong> untuk koreksi kosmetik/typo.
                    </p>
                </div>

                {{-- Nama Item --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium mb-1">Nama Item</label>
                    <input type="text" name="nama_item" value="{{ $item->nama_item }}" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>

                {{-- Satuan & Harga --}}
                <div>
                    <label class="block text-xs font-medium mb-1">Satuan</label>
                    <input type="text" name="satuan" value="{{ $item->satuan }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium mb-1">Harga Min</label>
                        <input type="number" name="harga_satuan_min" value="{{ $item->harga_satuan_min }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Harga Max</label>
                        <input type="number" name="harga_satuan_max" value="{{ $item->harga_satuan_max }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                </div>

                {{-- Harga Teks --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium mb-1">Harga Satuan Teks (Alternatif)</label>
                    <textarea name="harga_satuan_teks" rows="2" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">{{ $item->harga_satuan_teks }}</textarea>
                </div>

                {{-- Kewenangan & SKPD --}}
                <div>
                    <label class="block text-xs font-medium mb-1">Kewenangan</label>
                    <select name="kewenangan" x-model="kewenangan" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        <option value="">Belum diatur</option>
                        <option value="KELURAHAN">Kelurahan</option>
                        <option value="KECAMATAN">Kecamatan</option>
                        <option value="SKPD">SKPD</option>
                    </select>
                </div>

                <div x-show="kewenangan === 'SKPD'" x-transition style="display: none;">
                    <label class="block text-xs font-medium mb-1">SKPD Pengampu</label>
                    <select name="id_skpd_pelaksana" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        <option value="">Pilih SKPD...</option>
                        @foreach($allSkpd as $skpd)
                            <option value="{{ $skpd->id }}" {{ $skpdVal == $skpd->id ? 'selected' : '' }}>{{ $skpd->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 mb-4">
                    <label class="block text-xs font-medium mb-2">Definisi Operasional</label>
                    <input type="hidden" name="definisi_operasional" id="input_definisi_edit" value="{{ $item->definisi_operasional }}">
                    <div id="editor_definisi_edit"></div>
                </div>

                <div class="md:col-span-2 mb-4">
                    <label class="block text-xs font-medium mb-2">Syarat & Ketentuan</label>
                    <input type="hidden" name="syarat_ketentuan" id="input_syarat_edit" value="{{ $item->syarat_ketentuan }}">
                    <div id="editor_syarat_edit"></div>
                </div>
            </div>

            <div class="flex justify-end pt-4 gap-2 border-t border-slate-100 dark:border-white/5 mt-6">
                <a href="{{ route('operator.bappeda.kamus.index') }}" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</a>
                <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan Perubahan</button>
            </div>
        </form>
    </div>
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Inisialisasi Quill dengan konten dari database
            const quillEditDefinisi = new Quill('#editor_definisi_edit', {
                theme: 'snow',
                modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
            });
            quillEditDefinisi.root.innerHTML = document.getElementById('input_definisi_edit').value;

            const quillEditSyarat = new Quill('#editor_syarat_edit', {
                theme: 'snow',
                modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
            });
            quillEditSyarat.root.innerHTML = document.getElementById('input_syarat_edit').value;

            // 2. Sinkronisasi sebelum submit
            document.getElementById('formEditKamus').addEventListener('submit', function() {
                document.getElementById('input_definisi_edit').value = quillEditDefinisi.root.innerHTML;
                document.getElementById('input_syarat_edit').value = quillEditSyarat.root.innerHTML;
            });
        });
    </script>
    @endpush
</x-layouts.operator>