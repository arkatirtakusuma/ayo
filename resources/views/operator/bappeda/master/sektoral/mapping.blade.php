<x-layouts.operator title="Pemetaan Sektoral — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    <div x-data="mappingManager()">
        
        {{-- HEADER --}}
        <div class="mb-6">
            <div class="flex items-center justify-between gap-4 mb-2">
                <a href="{{ route('operator.bappeda.sektoral.index') }}" class="text-sm font-semibold text-primary-600 hover:underline flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Sinkronisasi
                </a>
                <a href="{{ route('operator.bappeda.sektoral.auto-map.index') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white px-3 py-1.5 text-sm font-bold shadow-sm transition">
                    <i data-lucide="sparkles" class="w-4 h-4"></i> Auto-Map AI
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

        {{-- MODAL PEMETAAN (Main) --}}
        <div x-show="isModalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm" style="display: none;">
            <div @click.away="if (!isEditModalOpen) isModalOpen = false" x-transition.scale.origin.bottom class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl w-full max-w-3xl max-h-[90vh] overflow-hidden flex flex-col shadow-2xl">
                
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
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-bold text-slate-800 dark:text-slate-200" x-text="map.dataset_nama"></div>
                                        <div class="text-xs text-slate-500 mt-1" x-text="'Relevansi: ' + map.relevansi + '%'"></div>
                                        <div class="text-[11px] text-slate-400 mt-1 italic" x-show="map.catatan" x-text="map.catatan"></div>
                                    </div>
                                    <div class="flex items-center gap-1 ml-2">
                                        <button type="button" @click="openEditMapping(map)" class="p-1.5 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-500/20 rounded transition" title="Edit Pemetaan">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                                                <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                                                <path d="m15 5 4 4"/>
                                            </svg>
                                        </button>
                                        <button type="button" @click="confirmDeleteMapping(map.id)" class="p-1.5 text-red-500 hover:bg-red-50 dark:hover:bg-red-500/20 rounded transition" title="Hapus Pemetaan">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                                                <path d="M3 6h18"/>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                                <line x1="10" x2="10" y1="11" y2="17"/>
                                                <line x1="14" x2="14" y1="11" y2="17"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Form Tambah Pemetaan --}}
                    <div class="border-t border-slate-200 dark:border-white/10 pt-6">
                        <h4 class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-3">Tambah Dataset Baru</h4>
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

        {{-- MODAL EDIT MAPPING (Kecil, di atas modal utama) --}}
        <div x-show="isEditModalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm" style="display: none;">
            <div @click.away="closeEditModal()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl w-full max-w-md shadow-2xl">
                <form @submit.prevent="submitEditMapping()">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit Pemetaan</h3>
                        <p class="text-sm text-slate-600 dark:text-slate-400 mt-0.5" x-text="editForm.dataset_nama"></p>
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Skor Relevansi (0-100)</label>
                            <input type="number" x-model.number="editForm.relevansi" min="0" max="100" required 
                                   class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Catatan (Opsional)</label>
                            <input type="text" x-model="editForm.catatan" placeholder="Alasan pemetaan..." 
                                   class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                        </div>
                    </div>
                    <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2 bg-slate-50 dark:bg-white/[0.02]">
                        <button type="button" @click="closeEditModal()" class="px-4 py-2 bg-slate-100 dark:bg-white/5 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-lg hover:bg-slate-200 dark:hover:bg-white/10 transition">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSaving" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 disabled:opacity-50 text-white text-sm font-semibold rounded-lg transition">
                            <span x-show="!isSaving">Simpan Perubahan</span>
                            <span x-show="isSaving">Menyimpan...</span>
                        </button>
                    </div>
                </form>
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

                // State edit modal
                isEditModalOpen: false,
                isSaving: false,
                editForm: { id: null, dataset_nama: '', relevansi: 50, catatan: '' },

                init() {
                    this.$nextTick(() => {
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

                // === EDIT MAPPING ===
                openEditMapping(map) {
                    this.editForm = {
                        id: map.id,
                        dataset_nama: map.dataset_nama,
                        relevansi: map.relevansi,
                        catatan: map.catatan || ''
                    };
                    this.isEditModalOpen = true;
                },

                closeEditModal() {
                    this.isEditModalOpen = false;
                    this.editForm = { id: null, dataset_nama: '', relevansi: 50, catatan: '' };
                },

                async submitEditMapping() {
                    if (this.isSaving || !this.editForm.id) return;
                    this.isSaving = true;

                    try {
                        const res = await fetch(`{{ url('/operator/bappeda/master/sektoral/mapping') }}/${this.editForm.id}`, {
                            method: 'PUT',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({
                                relevansi: parseInt(this.editForm.relevansi) || 0,
                                catatan: this.editForm.catatan || null
                            })
                        });

                        const data = await res.json();

                        if (res.ok && data.success) {
                            const idx = this.activeMappings.findIndex(m => m.id === this.editForm.id);
                            if (idx !== -1) {
                                this.activeMappings[idx].relevansi = data.data.relevansi;
                                this.activeMappings[idx].catatan = data.data.catatan;
                            }
                            this.closeEditModal();
                            this.fetchTable();
                        } else {
                            alert(data.message || 'Gagal menyimpan perubahan.');
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Terjadi kesalahan saat menyimpan. Coba lagi.');
                    } finally {
                        this.isSaving = false;
                    }
                },

                // === DELETE MAPPING ===
                async confirmDeleteMapping(id) {
                    if (!confirm('Hapus pemetaan ini?')) return;

                    try {
                        const res = await fetch(`{{ url('/operator/bappeda/master/sektoral/mapping') }}/${id}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            }
                        });

                        const data = await res.json();

                        if (res.ok && data.success) {
                            this.activeMappings = this.activeMappings.filter(m => m.id !== id);
                            this.fetchTable();
                        } else {
                            alert(data.message || 'Gagal menghapus pemetaan.');
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Terjadi kesalahan saat menghapus. Coba lagi.');
                    }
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
                    window.location.href = window.location.href.split('?')[0];
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>