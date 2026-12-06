<x-layouts.operator title="Integrasi BPS — AYO" activeMenu="sektoral">
    <div x-data="bpsManager({{ json_encode($selectedTableIds) }})">

        {{-- HEADER --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('operator.bappeda.sektoral.index') }}" class="text-sm font-semibold text-primary-600 hover:underline flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Sinkronisasi
                </a>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Integrasi BPS WebAPI</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Domain BPS: <span class="font-mono font-bold text-primary-600">{{ $domainCode }}</span> — Tarik data tabel statis dari Badan Pusat Statistik.</p>
        </div>

        {{-- TAB NAVIGASI --}}
        <div class="flex border-b border-slate-200 dark:border-slate-700 mb-6">
            <a href="{{ route('operator.bappeda.sektoral.bps.index') }}" class="px-6 py-3 text-sm font-bold text-primary-600 border-b-2 border-primary-600 bg-primary-50 dark:bg-primary-500/10">
                Tabel Statis (Excel)
            </a>
            <a href="{{ route('operator.bappeda.sektoral.bps-dinamis.index') }}" class="px-6 py-3 text-sm font-bold text-slate-500 hover:text-slate-800 dark:text-slate-400 transition">
                Tabel Dinamis (JSON)
            </a>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- KIRI: Daftar tabel BPS yang sudah dipilih --}}
            <div class="lg:col-span-2">
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
                    <div class="p-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Tabel BPS yang Sudah Dipilih</h2>
                        <span class="text-xs text-slate-500">{{ $mappings->total() }} tabel</span>
                    </div>
                    <div id="ajax-table-container" x-ref="tableContainer" @click="handlePaginationClick($event)" class="transition-opacity duration-300">
                        @include('operator.bappeda.master.sektoral._bps-table')
                    </div>
                </div>
            </div>

            {{-- KANAN: Daftar 142 tabel BPS yang tersedia --}}
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden sticky top-24">
                    <div class="p-4 border-b border-slate-200 dark:border-white/5">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Tabel BPS Tersedia</h2>
                        {{-- Dropdown Filter Subjek (Tom Select) --}}
                        <select x-ref="subjectSelect" class="w-full text-sm"></select>
                        <input type="text" x-model="searchTabel" placeholder="Cari judul tabel..." class="w-full h-10 px-3 mb-2 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm mt-3">
                    </div>
                    <div class="max-h-[70vh] overflow-y-auto" x-show="!isLoadingTables">
                        <template x-if="filteredTables.length === 0">
                            <div class="p-4 text-center text-sm text-slate-500 italic">
                                <template x-if="isLoadingTables"><span>Memuat...</span></template>
                                <template x-if="!isLoadingTables"><span>Tidak ada tabel cocok.</span></template>
                            </div>
                        </template>
                        <template x-for="t in filteredTables" :key="t.table_id">
                            <div class="p-3 border-b border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200 leading-snug" x-text="t.title"></p>
                                <p class="text-[10px] text-slate-500 mt-1" x-text="t.subj"></p>
                                <div class="flex justify-between items-center mt-2">
                                    <span class="text-[10px] text-slate-400" x-text="'ID: ' + t.table_id"></span>
                                    <form method="POST" action="{{ route('operator.bappeda.sektoral.bps.simpan') }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="subject_id" :value="t.subj_id">
                                        <input type="hidden" name="subject_name" :value="t.subj">
                                        <input type="hidden" name="table_id" :value="t.table_id">
                                        <input type="hidden" name="table_title" :value="t.title">
                                        <button type="submit" class="text-[10px] font-bold px-2 py-1 rounded bg-primary-600 hover:bg-primary-700 text-white transition">
                                            + Pilih
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div x-show="isLoadingTables" class="p-6 text-center">
                        <div class="w-6 h-6 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
                        <p class="text-xs text-slate-500 mt-2">Memuat 142 tabel BPS...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        .ts-wrapper .ts-control { min-height: 40px; border-radius: 0.5rem; border-color: #cbd5e1; }
        .dark .ts-wrapper .ts-control { border-color: rgba(255,255,255,0.1); background-color: #0F1115; color: #fff; }
    </style>
    @endpush
    
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        function bpsManager(selectedTableIds = []) {
            return {
                isLoadingTables: false,
                searchTabel: '',
                selectedSubject: '',
                tables: [],
                selectedTableIds: selectedTableIds,
                isFetching: false,
                tsSubject: null, // Variabel untuk menyimpan instance Tom Select

                init() {
                    this.$nextTick(() => {
                        // Inisialisasi Tom Select untuk Filter Subjek
                        if (this.$refs.subjectSelect && typeof TomSelect !== 'undefined') {
                            this.tsSubject = new TomSelect(this.$refs.subjectSelect, {
                                create: false,
                                sortField: { field: "text", direction: "asc" },
                                placeholder: "Semua Subjek...",
                                onChange: (value) => {
                                    this.selectedSubject = value;
                                }
                            });
                        }
                    });
                    this.loadAvailableTables();
                },

                async loadAvailableTables() {
                    this.isLoadingTables = true;
                    try {
                        const res = await fetch('{{ route('operator.bappeda.sektoral.bps.available-tables') }}');
                        const data = await res.json();
                        this.tables = data.data || [];
                        
                        // Setelah data masuk, isi opsi ke Tom Select
                        if (this.tsSubject) {
                            // Tambahkan opsi default "Semua Subjek"
                            this.tsSubject.addOption({ value: '', text: 'Semua Subjek' });
                            
                            // Tambahkan opsi dari data unik subjek
                            this.uniqueSubjects.forEach(subj => {
                                this.tsSubject.addOption({ value: subj, text: subj });
                            });
                            
                            // Set nilai awal (kosong)
                            this.tsSubject.setValue('');
                        }

                    } catch (e) {
                        console.error('Gagal load tabel BPS:', e);
                    } finally {
                        this.isLoadingTables = false;
                    }
                },

                // Ambil daftar subjek unik dari tabel yang tersedia
                get uniqueSubjects() {
                    const subjects = this.tables.map(t => t.subj).filter(Boolean);
                    return [...new Set(subjects)].sort();
                },

                get filteredTables() {
                    return this.tables.filter(t => {
                        // 1. Sembunyikan jika sudah dipilih
                        if (this.selectedTableIds.includes(String(t.table_id))) {
                            return false;
                        }
                        // 2. Filter berdasarkan Subjek
                        if (this.selectedSubject && t.subj !== this.selectedSubject) {
                            return false;
                        }
                        // 3. Filter berdasarkan Pencarian Teks
                        if (this.searchTabel) {
                            const q = this.searchTabel.toLowerCase();
                            return (t.title || '').toLowerCase().includes(q) || (t.subj || '').toLowerCase().includes(q);
                        }
                        return true;
                    });
                },

                fetchTable(url = null) {
                    if (this.isFetching) return;
                    this.isFetching = true;

                    let fetchUrl = url || window.location.href;
                    this.$refs.tableContainer.style.opacity = '0.5';

                    fetch(fetchUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.text())
                    .then(html => {
                        this.$refs.tableContainer.innerHTML = html;
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    })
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
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>