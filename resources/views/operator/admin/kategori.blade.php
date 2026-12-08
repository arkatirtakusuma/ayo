<x-layouts.operator title="Manajemen Kategori — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="kategori">
    <div x-data="kategoriManagement()">
        
        {{-- HEADER --}}
        <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Kategori</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola pengelompokan Kamus Usulan untuk tahun {{ $tahun }}.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('operator.bappeda.kategori.export', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-200 px-4 py-2 text-sm font-semibold transition border border-emerald-200 dark:border-emerald-500/30">
                    <i data-lucide="download" class="w-4 h-4"></i> Export
                </a>
                <button type="button" @click="modalImportOpen = true" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold transition">
                    <i data-lucide="upload" class="w-4 h-4"></i> Import
                </button>
                <button type="button" @click="openCreateModal()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Kategori
                </button>
            </div>
        </div>

        {{-- Statistik --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="tags" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total_kategori'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Kategori</div>
                </div>
            </div>
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="book-open" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total_item'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Item Kamus</div>
                </div>
            </div>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif
        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-xl text-sm text-red-800 dark:text-red-400">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Tabel --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
            <div class="p-4 border-b border-slate-200 dark:border-white/5 flex items-center justify-between">
                <div class="w-full md:w-64">
                    <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="true" data-placeholder="Cari nama kategori..." class="w-full">
                        <option value=""></option>
                        @foreach($kategoris as $k)
                            <option value="{{ $k->nama_kategori }}">{{ $k->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse">Memuat...</div>
            </div>

            <div id="table-container">
                @include('operator.admin._table-kategori', ['kategoris' => $kategoris])
            </div>
        </div>

        {{-- ==================== MODAL TAMBAH ==================== --}}
        <div x-show="modalOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-4xl flex flex-col max-h-[90vh]" @click.outside="modalOpen = false">
                    
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center flex-shrink-0">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Tambah Kategori Baru</h3>
                        <button @click="modalOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    
                    <form method="POST" action="{{ route('operator.bappeda.kategori.store') }}" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        <input type="hidden" name="tahun_kamus" value="{{ $tahun }}">
                        
                        <div class="p-6 overflow-y-auto space-y-4 flex-1">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kode Kategori (Opsional)</label>
                                    <input type="text" name="kode_kategori" placeholder="Misal: 01 (Kosongkan untuk otomatis)" 
                                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Kategori <span class="text-red-500">*</span></label>
                                    <input type="text" name="nama_kategori" required placeholder="Misal: Infrastruktur Jalan" 
                                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mendukung Sasaran <span class="text-red-500">*</span></label>
                                <select name="id_visi_misi" id="create_id_visi_misi" x-model="selectedSasaran" data-searchable-select data-allow-empty="true" data-placeholder="Pilih Sasaran" class="w-full">
                                    <option value=""></option>
                                    @foreach($visiMisis as $vm)
                                        <option value="{{ $vm->id }}">{{ $vm->kode ? $vm->kode . ' - ' : '' }}{{ $vm->nama }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- ✅ INPUT SASARAN SEKUNDER --}}
                            <div class="p-4 bg-amber-50 dark:bg-amber-500/5 border border-amber-200 dark:border-amber-500/20 rounded-xl">
                                <label class="block text-xs font-semibold text-amber-800 dark:text-amber-300 mb-1.5">
                                    Mendukung Sasaran Lain (Opsional)
                                </label>
                                <select name="sasaran_sekunder_ids[]" id="create_sasaran_sekunder_ids" multiple data-searchable-select data-allow-empty="true" data-placeholder="Pilih satu atau lebih Sasaran" class="w-full">
                                    @foreach($visiMisis as $vm)
                                        <option value="{{ $vm->id }}">{{ $vm->kode ? $vm->kode . ' - ' : '' }}{{ $vm->nama }}</option>
                                    @endforeach
                                </select>
                                <p class="text-[10px] text-amber-600 dark:text-amber-400 mt-2">
                                    Pilih sasaran lain yang juga didukung oleh kategori ini (bisa lebih dari satu).
                                </p>
                            </div>

                            {{-- INFO PERIODE (Dinamis) --}}
                            <div x-show="selectedSasaran && getPeriodeFromSasaran(selectedSasaran) !== 'Belum ada periode'" x-transition
                                 class="p-3 bg-blue-50 dark:bg-blue-500/10 rounded-lg flex items-center gap-2 border border-blue-200 dark:border-blue-500/20">
                                <i data-lucide="calendar" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
                                <span class="text-xs text-blue-800 dark:text-blue-300">
                                    Kategori ini akan masuk ke Periode <strong x-text="getPeriodeFromSasaran(selectedSasaran)"></strong>
                                </span>
                            </div>
                        </div>

                        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/5 flex justify-end gap-2 flex-shrink-0 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl">
                            <button type="button" @click="modalOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-200 hover:bg-slate-300 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== MODAL EDIT ==================== --}}
        <div x-show="editModalOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="editModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-4xl flex flex-col max-h-[90vh]" @click.outside="editModalOpen = false">
                    
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center flex-shrink-0">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit Kategori</h3>
                        <button @click="editModalOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    
                    <form method="POST" :action="'/operator/bappeda/master/kategori/' + editData.id" class="flex flex-col flex-1 overflow-hidden">
                        @csrf @method('PUT')
                        
                        <div class="p-6 overflow-y-auto space-y-4 flex-1">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kode Kategori</label>
                                    <input type="text" name="kode_kategori" x-model="editData.kode_kategori" 
                                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Kategori <span class="text-red-500">*</span></label>
                                    <input type="text" name="nama_kategori" x-model="editData.nama_kategori" required 
                                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mendukung Sasaran <span class="text-red-500">*</span></label>
                                <select name="id_visi_misi" id="edit_id_visi_misi" class="w-full" data-searchable-select>
                                    <option value="">Pilih Sasaran</option>
                                    @foreach($visiMisis as $vm)
                                        <option value="{{ $vm->id }}">{{ $vm->kode }} - {{ $vm->nama }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- ✅ INPUT SASARAN SEKUNDER EDIT --}}
                            <div class="p-4 bg-amber-50 dark:bg-amber-500/5 border border-amber-200 dark:border-amber-500/20 rounded-xl">
                                <label class="block text-xs font-semibold text-amber-800 dark:text-amber-300 mb-1.5">
                                    Mendukung Sasaran Lain (Opsional)
                                </label>
                                <select name="sasaran_sekunder_ids[]" id="edit_sasaran_sekunder_ids" multiple class="w-full" data-searchable-select>
                                    @foreach($visiMisis as $vm)
                                        <option value="{{ $vm->id }}">{{ $vm->kode }} - {{ $vm->nama }}</option>
                                    @endforeach
                                </select>
                                <p class="text-[10px] text-amber-600 dark:text-amber-400 mt-2">
                                    Pilih sasaran lain yang juga didukung oleh kategori ini (bisa lebih dari satu).
                                </p>
                            </div>

                            {{-- INFO PERIODE (Dinamis) --}}
                            <div x-show="editData.id_visi_misi && getPeriodeFromSasaran(editData.id_visi_misi) !== 'Belum ada periode'" x-transition
                                 class="p-3 bg-blue-50 dark:bg-blue-500/10 rounded-lg flex items-center gap-2 border border-blue-200 dark:border-blue-500/20">
                                <i data-lucide="calendar" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
                                <span class="text-xs text-blue-800 dark:text-blue-300">
                                    Kategori ini akan masuk ke Periode <strong x-text="getPeriodeFromSasaran(editData.id_visi_misi)"></strong>
                                </span>
                            </div>
                        </div>

                        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/5 flex justify-end gap-2 flex-shrink-0 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-200 hover:bg-slate-300 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== MODAL IMPORT ==================== --}}
        <div x-show="modalImportOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalImportOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-lg" @click.outside="modalImportOpen = false">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Import Kategori dari Excel</h3>
                        <button @click="modalImportOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    
                    <form method="POST" action="{{ route('operator.bappeda.kategori.import') }}" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="tahun_kamus" value="{{ $tahun }}">
                        
                        <div class="p-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 rounded-lg text-xs text-blue-800 dark:text-blue-300">
                            <strong>Format Excel:</strong><br>
                            Wajib ada kolom: <code>nama_kategori</code>.<br>
                            Opsional: <code>kode_kategori</code> (kosongkan jika ingin data baru), <code>aktif</code> (isi 1 atau 0).
                        </div>

                        <label for="file-excel-kategori" class="flex flex-col items-center justify-center w-full h-32 border-2 border-blue-300 dark:border-blue-500/50 border-dashed rounded-lg cursor-pointer bg-blue-50/50 hover:bg-blue-100 dark:hover:bg-blue-500/10 transition" x-data="{ fileName: '' }">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                <i data-lucide="file-spreadsheet" class="w-8 h-8 mb-3 text-blue-500"></i>
                                <p class="mb-2 text-sm text-blue-800 dark:text-blue-300 font-semibold px-4 text-center truncate w-full" x-text="fileName ? fileName : 'Klik untuk pilih file Excel (.xlsx)'"></p>
                            </div>
                            <input id="file-excel-kategori" type="file" name="file_excel" required accept=".xlsx,.xls,.csv" class="hidden" x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                        </label>
                        
                        <div class="flex justify-end pt-4 gap-2">
                            <button type="button" @click="modalImportOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Mulai Import</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        const visiMisisList = @json($visiMisis);

        window.initSearchableSelects = function() {
            setTimeout(function() {
                document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
                    if (el.tomselect) return;
                    new TomSelect(el, {
                        placeholder: el.dataset.placeholder || 'Pilih...',
                        allowEmptyOption: el.dataset.allowEmpty === 'true',
                        maxOptions: null,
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

        window.destroySearchableSelects = function() {
            document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
                if (el.tomselect) el.tomselect.destroy();
            });
        };

        function kategoriManagement() {
            return {
                modalOpen: false,
                modalImportOpen: false,
                editModalOpen: false,
                editData: {},
                selectedSasaran: '',
                search: @json($search),
                isLoading: false,
                lastSelectedPrimerId: null, // ✅ Menyimpan ID untuk logika "Sembunyikan"

                getPeriodeFromSasaran(id) {
                    if (!id) return 'Belum ada periode';
                    const sasaran = visiMisisList.find(v => v.id == id);
                    if (!sasaran || !sasaran.tahun_mulai || !sasaran.tahun_akhir) {
                        return 'Belum ada periode';
                    }
                    return `${sasaran.tahun_mulai} - ${sasaran.tahun_akhir}`;
                },

                openCreateModal() {
                    window.destroySearchableSelects();
                    this.selectedSasaran = '';
                    this.lastSelectedPrimerId = null;
                    this.modalOpen = true;
                    
                    this.$nextTick(() => {
                        window.initSearchableSelects();
                        this.attachHideLogic('create_id_visi_misi', 'create_sasaran_sekunder_ids');
                    });
                },

                openEditModal(kat) {
                    window.destroySearchableSelects();
                    let sekunderIds = Array.isArray(kat.sasaran_sekunder) ? kat.sasaran_sekunder.map(s => String(s.id)) : [];
                    
                    this.editData = { 
                        ...kat,
                        sasaran_sekunder_ids: sekunderIds 
                    };
                    
                    this.editModalOpen = true;
                    
                    this.$nextTick(() => {
                        window.initSearchableSelects();
                        
                        setTimeout(() => {
                            let primerSelect = document.getElementById('edit_id_visi_misi');
                            if (primerSelect && primerSelect.tomselect) {
                                primerSelect.tomselect.setValue(String(this.editData.id_visi_misi));
                                this.lastSelectedPrimerId = this.editData.id_visi_misi;
                            }

                            let sekunderSelect = document.getElementById('edit_sasaran_sekunder_ids');
                            if (sekunderSelect && sekunderSelect.tomselect && this.editData.sasaran_sekunder_ids.length > 0) {
                                sekunderSelect.tomselect.setValue(this.editData.sasaran_sekunder_ids);
                            }

                            this.attachHideLogic('edit_id_visi_misi', 'edit_sasaran_sekunder_ids');
                        }, 200);
                    });
                },

                // ✅ Logika untuk menyembunyikan opsi yang dipilih sebagai Primer
                attachHideLogic(primerId, sekunderId) {
                    let elPrimer = document.getElementById(primerId);
                    let elSekunder = document.getElementById(sekunderId);
                    
                    if (!elPrimer || !elSekunder || !elPrimer.tomselect || !elSekunder.tomselect) return;

                    elPrimer.addEventListener('change', (e) => {
                        let val = e.target.value; // ID yang dipilih

                        // Kembalikan opsi lama jika user mengganti pilihan
                        if (this.lastSelectedPrimerId) {
                            elSekunder.tomselect.addOption({ value: this.lastSelectedPrimerId, text: visiMisisList.find(v => v.id == this.lastSelectedPrimerId)?.nama });
                        }
                        
                        // Hapus opsi yang baru dipilih dari daftar sekunder
                        if (val) {
                            elSekunder.tomselect.removeOption(val);
                            this.lastSelectedPrimerId = val;
                        } else {
                            this.lastSelectedPrimerId = null;
                        }
                    });
                },

                fetchData() {
                    this.isLoading = true;
                    fetch(`{{ route('operator.bappeda.kategori.index') }}?q=${this.search}`, { 
                        headers: { 'X-Requested-With': 'XMLHttpRequest' } 
                    })
                    .then(res => res.text())
                    .then(html => {
                        document.getElementById('table-container').innerHTML = html;
                        this.isLoading = false;
                        if(window.lucide) lucide.createIcons();
                    })
                    .catch(() => { this.isLoading = false; });
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            window.initSearchableSelects();
        });
    </script>
    @endpush
</x-layouts.operator>