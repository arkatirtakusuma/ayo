<x-layouts.operator title="Dataset Lokal AYO — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    <div x-data="datasetLokalManager()">

        {{-- HEADER --}}
        <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <a href="{{ route('operator.bappeda.sektoral.index') }}" class="text-sm font-semibold text-primary-600 hover:underline flex items-center gap-1">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Sinkronisasi
                    </a>
                </div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Dataset Lokal AYO</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Dataset kustom buatan Bappeda. Lintas OPD, tidak akan tersentuh proses sinkronisasi API.</p>
            </div>
            <button type="button" @click="openCreate()" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                <i data-lucide="plus" class="w-4 h-4"></i> Buat Dataset Lokal
            </button>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- FORM FILTER (AJAX) --}}
        <form @submit.prevent="fetchTable()" class="mb-4 flex flex-col sm:flex-row gap-3 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4 items-end">
            <div class="flex-1 w-full">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cari Dataset Lokal</label>
                <select name="search" id="filter-dataset-lokal" x-ref="filterDataset" class="w-full text-sm">
                    <option value="">-- Semua Dataset --</option>
                    @foreach($allDatasets as $ds)
                        <option value="{{ $ds->nama }}" {{ request('search') == $ds->nama ? 'selected' : '' }}>{{ $ds->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 w-full sm:w-auto mt-2 sm:mt-0">
                <button type="button" @click="resetFilter" class="w-full sm:w-auto text-center px-4 py-2 bg-slate-100 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-200 transition">Reset</button>
            </div>
        </form>

        {{-- WADAH TABEL AJAX --}}
        <div id="ajax-table-container" x-ref="tableContainer" @click="handleContainerClick($event)" class="transition-opacity duration-300">
            @include('operator.bappeda.master.sektoral._dataset-lokal-table')
        </div>

        {{-- MODAL CREATE / EDIT --}}
        <div x-show="isModalOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm" style="display: none;">
            <div @click.away="closeModal()" x-transition.scale.origin.bottom class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col shadow-2xl">

                <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex justify-between items-center bg-slate-50 dark:bg-white/[0.02]">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="formData.id ? 'Edit Dataset Lokal' : 'Buat Dataset Lokal'"></h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Dataset lokal tidak akan tersentuh sinkronisasi API.</p>
                    </div>
                    <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-white transition">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('operator.bappeda.sektoral.dataset-lokal.simpan') }}" class="flex-1 overflow-y-auto p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="id" x-model="formData.id">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Dataset <span class="text-red-500">*</span></label>
                        <input type="text" name="nama" x-model="formData.nama" required maxlength="500"
                               placeholder="Contoh: Indeks RPJMD Kota Yogyakarta"
                               class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Satuan (Opsional)</label>
                            <input type="text" name="satuan" x-model="formData.satuan" maxlength="255"
                                   placeholder="Contoh: %, Indeks, Jiwa"
                                   class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Sumber Data</label>
                            <input type="text" name="sumber_keterangan_default" x-model="formData.sumber_keterangan_default" maxlength="255"
                                   placeholder="Contoh: BPS Kota Yogyakarta"
                                   class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Konsep (Opsional)</label>
                        <textarea name="konsep" x-model="formData.konsep" rows="3" placeholder="Definisi konseptual / metodologi pengukuran" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Definisi (Opsional)</label>
                        <textarea name="definisi" x-model="formData.definisi" rows="3" maxlength="1000"
                                  placeholder="Penjelasan singkat tentang dataset ini..."
                                  class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Interpretasi (Opsional)</label>
                        <textarea name="interpretasi" x-model="formData.interpretasi" rows="3" placeholder="Cara membaca / menafsirkan nilai dataset" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-white/10 mt-4">
                        <button type="button" @click="closeModal()" class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-200 transition">Batal</button>
                        <button type="submit" class="px-6 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold rounded-lg transition">
                            <span x-text="formData.id ? 'Simpan Perubahan' : 'Buat Dataset'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        function datasetLokalManager() {
            return {
                isModalOpen: false,
                isFetching: false,
                formData: {
                    id: null,
                    nama: '',
                    satuan: '',
                    definisi: '',
                    sumber_keterangan_default: '',
                    konsep: '',
                    interpretasi: '',
                },

                init() {
                    this.$nextTick(() => {
                        if (this.$refs.filterDataset && typeof TomSelect !== 'undefined') {
                            new TomSelect(this.$refs.filterDataset, {
                                create: false,
                                sortField: { field: "text", direction: "asc" },
                                placeholder: "Ketik untuk mencari dataset...",
                                onChange: () => { this.fetchTable(); }
                            });
                        }
                    });
                },

                openCreate() {
                    this.formData = { id: null, nama: '', satuan: '', definisi: '', sumber_keterangan_default: '', konsep: '', interpretasi: '' };
                    this.isModalOpen = true;
                },

                openEdit(data) {
                    this.formData = {
                        id: data.id,
                        nama: data.nama || '',
                        satuan: data.satuan || '',
                        definisi: data.definisi || '',
                        sumber_keterangan_default: data.sumber_keterangan_default || '',
                        konsep: data.konsep || '',
                        interpretasi: data.interpretasi || '',
                    };
                    this.isModalOpen = true;
                },

                closeModal() {
                    this.isModalOpen = false;
                },

                handleContainerClick(e) {
                    // 1. Handle pagination links
                    const link = e.target.closest('a');
                    if (link && link.href && link.href.includes('page=')) {
                        e.preventDefault();
                        this.fetchTable(link.href);
                        return;
                    }
                    // 2. Handle action buttons
                    const btn = e.target.closest('button[data-action="edit"]');
                    if (btn) {
                        this.openEdit({
                            id: btn.dataset.id,
                            nama: btn.dataset.nama,
                            satuan: btn.dataset.satuan,
                            definisi: btn.dataset.definisi,
                            sumber_keterangan_default: btn.dataset.sumberKeteranganDefault,
                            konsep: btn.dataset.konsep,
                            interpretasi: btn.dataset.interpretasi,
                        });
                    }
                },

                fetchTable(url = null) {
                    if (this.isFetching) return;
                    this.isFetching = true;

                    let fetchUrl = null;
                    if (typeof url === 'string' && url.includes('page=')) {
                        fetchUrl = url;
                    } else {
                        const searchVal = this.$refs.filterDataset.tomselect ? this.$refs.filterDataset.tomselect.getValue() : this.$refs.filterDataset.value;
                        const params = new URLSearchParams();
                        if (searchVal) params.append('search', searchVal);
                        const baseUrl = window.location.href.split('?')[0];
                        fetchUrl = `${baseUrl}?${params.toString()}`;
                    }

                    this.$refs.tableContainer.style.opacity = '0.5';

                    fetch(fetchUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(response => response.text())
                    .then(html => {
                        this.$refs.tableContainer.innerHTML = html;
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    })
                    .catch(error => console.error('Error fetching table:', error))
                    .finally(() => {
                        this.$refs.tableContainer.style.opacity = '1';
                        this.isFetching = false;
                    });
                },

                resetFilter() {
                    if (this.$refs.filterDataset.tomselect) {
                        this.$refs.filterDataset.tomselect.clear();
                    }
                    this.fetchTable();
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>