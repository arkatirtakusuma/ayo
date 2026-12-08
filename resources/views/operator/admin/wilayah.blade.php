<x-layouts.operator title="Manajemen Wilayah — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="wilayah">
    @push('styles')
    <style>
        /* Teks value yang sudah dipilih */
        .ts-wrapper.single .ts-control .item {
            line-height: 20px !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        /* Dropdown */
        .ts-dropdown {
            font-size: 14px !important;
            line-height: 20px !important;
        }

        /* Samakan tinggi select biasa */
        select,
        input[type="text"],
        input[type="number"],
        input[type="date"] {
            min-height: 42px;
            box-sizing: border-box;
        }
    </style>
    @endpush
    <div x-data="wilayahManager()">

        {{-- HEADER --}}
        <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Wilayah</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola data {{ label_wilayah_lower() }}, {{ label_kelurahan_lower() }}, dan {{ label_kampung_lower() }}.</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('operator.bappeda.wilayah.export') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 px-4 py-2 text-sm font-semibold transition border border-emerald-200 dark:border-emerald-500/30">
                    <i data-lucide="download" class="w-4 h-4"></i> Export
                </a>
                <button @click="openImportModal()" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                    <i data-lucide="upload" class="w-4 h-4"></i> Import
                </button>
                <button @click="openTambahModal()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Wilayah
                </button>
            </div>
        </div>

        {{-- ALERTS --}}
        @if (session('sukses')) <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert> @endif
        @if (session('error')) <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert> @endif

        {{-- TABEL DATA --}}
        <div x-data="wilayahFilter()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden shadow-sm">
            <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-wrap gap-3 items-center justify-between">
                <div class="flex flex-wrap gap-2 w-full md:w-auto items-center">
                    <div class="w-full md:w-64">
                        <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="" data-placeholder="Cari nama wilayah..." class="w-full">
                            <option value=""></option>
                            @foreach($allWilayah as $aw)
                                <option value="{{ $aw->nama }}">{{ $aw->nama }} ({{ $aw->level === 'KECAMATAN' ? label_wilayah() : ($aw->level === 'KELURAHAN' ? label_kelurahan() : label_kampung()) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full md:w-44">
                        <select x-model="level" x-on:change="fetchData" data-searchable-select data-allow-empty="true" data-placeholder="Semua Level" class="w-full">
                            <option value=""></option>
                            <option value="KECAMATAN">{{ label_wilayah() }}</option>
                            <option value="KELURAHAN">{{ label_kelurahan() }}</option>
                            <option value="KAMPUNG">{{ label_kampung() }}</option>
                        </select>
                    </div>
                    <button type="button" x-show="search !== '' || level !== ''" x-on:click="resetFilter()" class="px-4 py-2 bg-slate-200 text-slate-700 text-sm rounded-lg hover:bg-slate-300 transition-colors h-[38px] flex items-center">Reset</button>
                </div>
                <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse font-medium">Memuat data...</div>
            </div>

            <div id="table-container" class="relative">
                @include('operator.admin._table', ['wilayah' => $wilayah])
            </div>
        </div>

        {{-- MODAL TAMBAH --}}
        <div x-show="modalTambahOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalTambahOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="modalTambahOpen = false"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                {{-- Perhatikan: @click.outside bekerja normal karena dropdown tidak dipindah ke body --}}
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-lg flex flex-col max-h-[90vh]" @click.outside="modalTambahOpen = false">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center flex-shrink-0">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Tambah Wilayah Baru</h3>
                        <button @click="modalTambahOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <form method="POST" action="{{ route('operator.bappeda.wilayah.store') }}" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        <div class="p-6 overflow-y-auto space-y-4 flex-1">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Level <span class="text-red-500">*</span></label>
                                <select name="level" x-model="formLevel" required data-searchable-select data-allow-empty="false" data-placeholder="Pilih Level" class="w-full">
                                    <option value=""></option>
                                    <option value="KECAMATAN">{{ label_wilayah() }}</option>
                                    <option value="KELURAHAN">{{ label_kelurahan() }}</option>
                                    <option value="KAMPUNG">{{ label_kampung() }}</option>
                                </select>
                            </div>
                            
                            {{-- Gunakan template x-if agar Tom Select di-render ulang saat formLevel berubah --}}
                            <template x-if="formLevel === 'KELURAHAN'">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Induk {{ label_wilayah() }} <span class="text-red-500">*</span></label>
                                    <select name="id_induk" required data-searchable-select data-allow-empty="false" data-placeholder="— Pilih {{ label_wilayah() }} —" class="w-full">
                                        <option value=""></option>
                                        @foreach($kecamatan as $kec) <option value="{{ $kec->id }}" {{ old('id_induk') == $kec->id ? 'selected' : '' }}>{{ $kec->nama }}</option> @endforeach
                                    </select>
                                </div>
                            </template>
                            
                            <template x-if="formLevel === 'KAMPUNG'">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Induk {{ label_kelurahan() }} <span class="text-red-500">*</span></label>
                                    <select name="id_induk" required data-searchable-select data-allow-empty="false" data-placeholder="— Pilih {{ label_kelurahan() }} —" class="w-full">
                                        <option value=""></option>
                                        @foreach($kelurahan as $kel) <option value="{{ $kel->id }}" {{ old('id_induk') == $kel->id ? 'selected' : '' }}>{{ $kel->nama }} ({{ $kel->induk?->nama }})</option> @endforeach
                                    </select>
                                </div>
                            </template>
                            
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Wilayah <span class="text-red-500">*</span></label>
                                <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Ketik nama wilayah..." class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                            </div>
                        </div>
                        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/5 flex justify-end gap-2 flex-shrink-0 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl">
                            <button type="button" @click="modalTambahOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-200 hover:bg-slate-300 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 rounded-lg transition">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition shadow-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- MODAL EDIT --}}
        <div x-show="modalEditOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalEditOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="modalEditOpen = false"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-lg flex flex-col max-h-[90vh]" @click.outside="modalEditOpen = false">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center flex-shrink-0">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit Wilayah</h3>
                        <button @click="modalEditOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <form method="POST" :action="`{{ route('operator.bappeda.wilayah.update', 'ID_PLACEHOLDER') }}`.replace('ID_PLACEHOLDER', editData.id)" class="flex flex-col flex-1 overflow-hidden">
                        @csrf @method('PUT')
                        <input type="hidden" name="id" :value="editData.id">
                        
                        <div class="p-6 overflow-y-auto space-y-4 flex-1">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Level</label>
                                <input type="text" :value="editData.level === 'KECAMATAN' ? '{{ label_wilayah() }}' : (editData.level === 'KELURAHAN' ? '{{ label_kelurahan() }}' : '{{ label_kampung() }}')" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 dark:bg-white/5 dark:text-slate-400 text-sm px-3 py-2.5 cursor-not-allowed">
                                <input type="hidden" name="level" :value="editData.level">
                            </div>

                            <template x-if="editData.level === 'KELURAHAN'">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Induk {{ label_wilayah() }} <span class="text-red-500">*</span></label>
                                    <select name="id_induk" x-model="editData.id_induk" required data-searchable-select data-allow-empty="false" data-placeholder="— Pilih {{ label_wilayah() }} —" class="w-full">
                                        <option value=""></option>
                                        @foreach($kecamatan as $kec) <option value="{{ $kec->id }}">{{ $kec->nama }}</option> @endforeach
                                    </select>
                                </div>
                            </template>

                            <template x-if="editData.level === 'KAMPUNG'">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Induk {{ label_kelurahan() }} <span class="text-red-500">*</span></label>
                                    <select name="id_induk" x-model="editData.id_induk" required data-searchable-select data-allow-empty="false" data-placeholder="— Pilih {{ label_kelurahan() }} —" class="w-full">
                                        <option value=""></option>
                                        @foreach($kelurahan as $kel) <option value="{{ $kel->id }}">{{ $kel->nama }} ({{ $kel->induk?->nama }})</option> @endforeach
                                    </select>
                                </div>
                            </template>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Wilayah <span class="text-red-500">*</span></label>
                                <input type="text" name="nama" x-model="editData.nama" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                            </div>
                        </div>

                        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/5 flex justify-end gap-2 flex-shrink-0 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl">
                            <button type="button" @click="modalEditOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-200 hover:bg-slate-300 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 rounded-lg transition">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition shadow-sm">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- MODAL IMPORT --}}
        <div x-show="modalImportOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalImportOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="modalImportOpen = false"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-lg flex flex-col max-h-[90vh]" @click.outside="modalImportOpen = false">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center flex-shrink-0">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Import Wilayah dari Excel</h3>
                        <button @click="modalImportOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <form method="POST" action="{{ route('operator.bappeda.wilayah.import') }}" enctype="multipart/form-data" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        <div class="p-6 overflow-y-auto space-y-4 flex-1" x-data="{ fileName: '' }">
                            <div class="p-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 rounded-lg text-xs text-blue-800 dark:text-blue-300">
                                <strong>Format Excel:</strong><br>
                                Wajib ada kolom: <code>level</code> (isi: KECAMATAN / KELURAHAN / KAMPUNG), <code>nama</code>.<br>
                                Opsional: <code>nama_kecamatan</code> (untuk Kelurahan), <code>nama_kelurahan</code> (untuk Kampung).
                            </div>
                            <label for="file-excel-wilayah" class="flex flex-col items-center justify-center w-full h-32 border-2 border-blue-300 dark:border-blue-500/50 border-dashed rounded-lg cursor-pointer bg-blue-50/50 dark:bg-blue-500/5 hover:bg-blue-100 dark:hover:bg-blue-500/10 transition">
                                <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                    <i data-lucide="file-spreadsheet" class="w-8 h-8 mb-3 text-blue-500"></i>
                                    <p class="mb-2 text-sm text-blue-800 dark:text-blue-300 font-semibold px-4 text-center truncate w-full" x-text="fileName ? fileName : 'Klik untuk pilih file Excel (.xlsx)'"></p>
                                </div>
                                <input id="file-excel-wilayah" type="file" name="file_excel" required accept=".xlsx,.xls,.csv" class="hidden" x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                            </label>
                        </div>
                        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/5 flex justify-end gap-2 flex-shrink-0 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl">
                            <button type="button" @click="modalImportOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-200 hover:bg-slate-300 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 rounded-lg transition">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition shadow-sm">Mulai Import</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
    </div>

    @push('scripts')
    <script>
        // FUNGSI GLOBAL: Inisialisasi semua Tom Select (Pola dari index.blade.php)
        window.initSearchableSelects = function() {
            setTimeout(function() {
                document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
                    if (el.tomselect) return;
                    new TomSelect(el, {
                        placeholder: el.dataset.placeholder || 'Pilih...',
                        allowEmptyOption: el.dataset.allowEmpty === 'true',
                        maxOptions: null,
                        controlInput: '<input>',
                        searchField: ['text', 'optgroup'],
                        sortField: [{ field: 'optgroup', direction: 'asc' }, { field: '$order' }],
                        onChange: function(value) { el.dispatchEvent(new Event('change', { bubbles: true })); },
                        render: {
                            option: function (data, escape) { return '<div class="py-0.5">' + escape(data.text) + '</div>'; },
                            no_results: function (data, escape) { return '<div class="no-results px-3 py-2 text-sm text-slate-500">Tidak ditemukan</div>'; }
                        }
                    });
                });
            }, 150);
        };

        // FUNGSI GLOBAL: Destroy semua Tom Select (Mencegah bentrok saat modal dibuka)
        window.destroySearchableSelects = function() {
            document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
                if (el.tomselect) { el.tomselect.destroy(); }
            });
        };

        function wilayahManager() {
            return {
                modalTambahOpen: {{ $errors->any() && !old('id') ? 'true' : 'false' }},
                modalImportOpen: false,
                modalEditOpen: {{ $errors->any() && old('id') ? 'true' : 'false' }},
                formLevel: '{{ old('level', 'KECAMATAN') }}',
                editData: {
                    id: '{{ old('id') }}',
                    nama: '{{ old('nama') }}',
                    id_induk: '{{ old('id_induk') }}',
                    level: '{{ old('level') }}'
                },
                
                openTambahModal() {
                    window.destroySearchableSelects();
                    this.formLevel = 'KECAMATAN'; // Reset level ke default
                    this.modalTambahOpen = true;
                    this.$nextTick(() => { window.initSearchableSelects(); });
                },

                openEditModal(data) {
                    window.destroySearchableSelects();
                    this.editData = data;
                    this.modalEditOpen = true;
                    this.$nextTick(() => { window.initSearchableSelects(); });
                },
                
                openImportModal() {
                    this.modalImportOpen = true;
                    this.$nextTick(() => { if(window.lucide) lucide.createIcons(); });
                },

                init() {
                    // Pantau perubahan formLevel untuk me-render ulang Tom Select pada elemen Induk yang muncul
                    this.$watch('formLevel', () => {
                        if (this.modalTambahOpen) this.$nextTick(() => window.initSearchableSelects());
                    });
                    
                    // Pantau perubahan editData.level untuk me-render ulang Tom Select
                    this.$watch('editData.level', () => {
                        if (this.modalEditOpen) this.$nextTick(() => window.initSearchableSelects());
                    });
                }
            }
        }

        function wilayahFilter() {
            return {
                search: @json($search),
                level: @json($levelFilter),
                isLoading: false,
                
                async fetchData() {
                    this.isLoading = true;

                    const params = new URLSearchParams({
                        q: this.search || '',
                        level: this.level || ''
                    });

                    try {
                        const response = await fetch(
                            `{{ route('operator.bappeda.wilayah.index') }}?${params.toString()}`,
                            {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'text/html'
                                }
                            }
                        );

                        if (!response.ok) {
                            throw new Error('Gagal mengambil data wilayah.');
                        }

                        const html = await response.text();

                        const container = document.getElementById('table-container');

                        if (container) {
                            container.innerHTML = html;

                            if (window.lucide) {
                                lucide.createIcons();
                            }
                        }

                    } catch (error) {
                        console.error('Error fetching data:', error);
                        alert('Gagal memuat data wilayah. Silakan coba kembali.');
                    } finally {
                        this.isLoading = false;
                    }
                },

                resetFilter() {
                    this.search = '';
                    this.level = '';
                    const selects = document.querySelectorAll('select[data-searchable-select]');
                    selects.forEach(el => {
                        if (el.tomselect) el.tomselect.clear();
                    });
                    this.fetchData();
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            window.initSearchableSelects();
        });
    </script>
    @endpush
</x-layouts.operator>