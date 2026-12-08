<x-layouts.operator title="Pemetaan Sektoral — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    <div x-data="mappingManager()">
        
        {{-- HEADER --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('operator.bappeda.sektoral.index') }}" class="text-sm font-semibold text-primary-600 hover:underline flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Sinkronisasi
                </a>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Pemetaan Kategori vs Dataset</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Hubungkan Kategori Usulan warga dengan indikator Sektoral makro.</p>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- FORM FILTER (AJAX) --}}
        <form @submit.prevent="fetchTable()" class="mb-4 flex flex-col sm:flex-row gap-3 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4 items-end">
            
            <div class="w-full sm:w-48">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Tahun Kamus</label>
                <select name="tahun_kamus" x-ref="filterTahun" @change="fetchTable()" class="w-full text-sm rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white px-3 py-2">
                    @foreach($tahunList as $th)
                        <option value="{{ $th }}" {{ $tahunKamus == $th ? 'selected' : '' }}>{{ $th }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex-1 w-full">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cari Kategori Item</label>
                <select name="search" id="filter-kategori" x-ref="filterKategori" class="w-full text-sm">
                    <option value="">-- Semua Kategori --</option>
                    @foreach($allKategoris as $kat)
                        <option value="{{ $kat->nama_kategori }}" {{ request('search') == $kat->nama_kategori ? 'selected' : '' }}>{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2 w-full sm:w-auto mt-2 sm:mt-0">
                <button type="button" @click="resetFilter" class="w-full sm:w-auto text-center px-4 py-2 bg-slate-100 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-200 transition">Reset</button>
            </div>
        </form>

        {{-- WADAH TABEL AJAX --}}
        <div id="ajax-table-container" x-ref="tableContainer" @click="handlePaginationClick($event)" class="transition-opacity duration-300">
            @include('operator.bappeda.master.sektoral._mapping-table')
        </div>

        {{-- MODAL PEMETAAN --}}
        <div x-show="isModalOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm" style="display: none;">
            <div @click.away="isModalOpen = false" x-transition.scale.origin.bottom class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl w-full max-w-3xl max-h-[90vh] overflow-hidden flex flex-col shadow-2xl">
                
                {{-- Modal Header --}}
                <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex justify-between items-center bg-slate-50 dark:bg-white/[0.02]">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Kelola Pemetaan</h3>
                        <p class="text-sm text-primary-600 dark:text-primary-400 font-semibold" x-text="activeKategoriName"></p>
                    </div>
                    <button @click="isModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-white transition">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-6 space-y-6">
                    {{-- Daftar Pemetaan Existing --}}
                    <div>
                        <h4 class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-3">Pemetaan Tersimpan</h4>
                        <div class="space-y-2">
                            <template x-if="activeMappings.length === 0">
                                <div class="text-sm text-slate-500 italic p-3 bg-slate-50 dark:bg-white/5 rounded-lg border border-slate-200 dark:border-white/10">Belum ada dataset yang dipetakan ke kategori ini.</div>
                            </template>
                            <template x-for="map in activeMappings" :key="map.id">
                                <div class="flex items-start justify-between p-3 bg-slate-50 dark:bg-white/5 rounded-lg border border-slate-200 dark:border-white/10">
                                    <div>
                                        <div class="text-sm font-bold text-slate-800 dark:text-slate-200" x-text="map.dataset_nama"></div>
                                        <div class="text-xs text-slate-500 mt-1" x-text="'Relevansi: ' + map.relevansi + '%'"></div>
                                        <div class="text-[11px] text-slate-400 mt-1 italic" x-show="map.catatan" x-text="map.catatan"></div>
                                    </div>
                                    <form method="POST" :action="`{{ url('/operator/bappeda/master/sektoral/mapping') }}/${map.id}`">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-1.5 text-red-500 hover:bg-red-50 rounded transition" title="Hapus Pemetaan">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Form Tambah/Edit Pemetaan --}}
                    <div class="border-t border-slate-200 dark:border-white/10 pt-6">
                        <h4 class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-3">Tambah / Edit Dataset</h4>
                        <form method="POST" action="{{ route('operator.bappeda.sektoral.mapping.simpan') }}" class="space-y-4">
                            @csrf
                            <input type="hidden" name="id_kategori_item" x-model="activeKategoriId">
                            <input type="hidden" name="tahun_kamus" x-model="activeTahunKamus">

                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Dataset Sektoral</label>
                                <select name="sektoral_dataset_id" x-ref="datasetSelect" class="w-full" required>
                                    <option value="">-- Cari Dataset --</option>
                                    @foreach($datasets as $ds)
                                        <option value="{{ $ds->id }}" data-sumber="{{ $ds->sumber }}">
                                            {{ $ds->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Skor Relevansi (0-100)</label>
                                    <input type="number" name="relevansi" min="0" max="100" value="50" required 
                                           class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Catatan (Opsional)</label>
                                    <input type="text" name="catatan" placeholder="Alasan pemetaan..." 
                                           class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                                </div>
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="px-6 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold rounded-lg transition">
                                    Simpan Pemetaan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        .ts-dropdown { z-index: 99999 !important; }
    </style>
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        function mappingManager() {
            return {
                isModalOpen: false,
                activeKategoriId: null,
                activeKategoriName: '',
                activeMappings: [],
                activeTahunKamus: '{{ $tahunKamus }}',
                tomSelectInstance: null,
                isFetching: false,

                init() {
                    this.$nextTick(() => {
                        // Tom Select untuk Filter Kategori di luar modal
                        if (this.$refs.filterKategori && typeof TomSelect !== 'undefined') {
                            new TomSelect(this.$refs.filterKategori, {
                                create: false,
                                sortField: { field: "text", direction: "asc" },
                                placeholder: "Ketik untuk mencari kategori...",
                                onChange: () => { this.fetchTable(); }
                            });
                        }
                    });
                },

                openModal(id, name, mappings) {
                    this.activeKategoriId = id;
                    this.activeKategoriName = name;
                    this.activeMappings = mappings;
                    this.isModalOpen = true;

                    setTimeout(() => {
                        if (!this.tomSelectInstance) {
                            this.tomSelectInstance = new TomSelect(this.$refs.datasetSelect, {
                                create: false,
                                sortField: { field: "text", direction: "asc" },
                                placeholder: "Ketik untuk mencari dataset...",
                                dropdownParent: 'body',
                                render: {
                                    option: function(data, escape) {
                                        // Ambil data-sumber dari elemen option asli
                                        const originalOption = document.querySelector(`option[value="${data.value}"]`);
                                        const sumber = originalOption ? originalOption.getAttribute('data-sumber') : 'API';
                                        
                                        let badgeClass = 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400';
                                        let badgeText = 'API';

                                        if (sumber === 'LOKAL') {
                                            badgeClass = 'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400';
                                            badgeText = 'LOKAL';
                                        } else if (sumber === 'BPS') {
                                            badgeClass = 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400';
                                            badgeText = 'BPS';
                                        }

                                        return `<div class="flex items-center justify-between py-1">
                                                    <span>${escape(data.text)}</span>
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded ${badgeClass}">${badgeText}</span>
                                                </div>`;
                                    },
                                    item: function(data, escape) {
                                        // Tampilan saat item dipilih (di dalam kotak input)
                                        const originalOption = document.querySelector(`option[value="${data.value}"]`);
                                        const sumber = originalOption ? originalOption.getAttribute('data-sumber') : 'API';
                                        
                                        let badgeText = '[API]';
                                        if (sumber === 'LOKAL') badgeText = '[Lokal]';
                                        else if (sumber === 'BPS') badgeText = '[BPS]';

                                        return `<div>${escape(data.text)} <span class="text-xs text-slate-400">${badgeText}</span></div>`;
                                    }
                                }
                            });
                        } else {
                            this.tomSelectInstance.clear();
                        }
                    }, 200);
                },

                fetchTable(url = null) {
                    if (this.isFetching) return;
                    this.isFetching = true;
                    
                    let fetchUrl = null;
                    
                    if (typeof url === 'string' && url.includes('page=')) {
                        fetchUrl = url;
                    } else {
                        const searchVal = this.$refs.filterKategori.tomselect ? this.$refs.filterKategori.tomselect.getValue() : this.$refs.filterKategori.value;
                        const tahunVal = this.$refs.filterTahun.value;
                        
                        const params = new URLSearchParams();
                        if (searchVal) params.append('search', searchVal);
                        if (tahunVal) params.append('tahun_kamus', tahunVal);
                        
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

                handlePaginationClick(e) {
                    const link = e.target.closest('a');
                    if (link && link.href && link.href.includes('page=')) {
                        e.preventDefault();
                        this.fetchTable(link.href);
                    }
                },

                resetFilter() {
                    if (this.$refs.filterKategori.tomselect) {
                        this.$refs.filterKategori.tomselect.clear();
                    }
                    // Reload halaman tanpa parameter untuk reset tahun ke default
                    window.location.href = window.location.href.split('?')[0];
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>