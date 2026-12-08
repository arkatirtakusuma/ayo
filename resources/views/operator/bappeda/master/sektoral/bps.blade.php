<x-layouts.operator title="Integrasi BPS Statis — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    <div x-data="staticBpsManager()">
        {{-- HEADER & TAB --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-4">
                <a href="{{ route('operator.bappeda.sektoral.index') }}" class="text-sm font-semibold text-primary-600 hover:underline flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Sinkronisasi
                </a>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Integrasi BPS WebAPI</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pilih sumber data yang ingin ditarik ke dalam AYO.</p>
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

        {{-- KONTEN UTAMA (FULL WIDTH) --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden w-full">
            <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">Tabel Statis BPS</h2>
                    <p class="text-xs text-slate-500 mt-1">Data tabel statis (Excel) yang sudah dipilih dan di-sinkronisasi.</p>
                </div>
                <button @click="openModal()" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-4 py-2 rounded-lg transition flex items-center gap-2 whitespace-nowrap">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Tabel BPS
                </button>
            </div>
            
            <div id="ajax-table-container" x-ref="tableContainer" @click="handlePaginationClick($event)" class="transition-opacity duration-300">
                @include('operator.bappeda.master.sektoral._bps-table')
            </div>
        </div>

        {{-- MODAL TAMBAH TABEL STATIS --}}
        <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" style="display: none;">
            <div @click.away="isModalOpen = false" class="bg-white dark:bg-[#16171C] rounded-xl shadow-2xl w-full max-w-lg border border-slate-200 dark:border-white/10">
                <form method="POST" action="{{ route('operator.bappeda.sektoral.bps.simpan') }}">
                    @csrf
                    <input type="hidden" name="subject_id" id="input-subject-id">
                    <input type="hidden" name="subject_name" id="input-subject-name">
                    <input type="hidden" name="table_id" id="input-table-id">
                    <input type="hidden" name="table_title" id="input-table-title">

                    <div class="p-5 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Tambah Tabel Statis</h3>
                        <p class="text-xs text-slate-500 mt-1">Cari judul tabel BPS yang ingin ditarik datanya (format Excel).</p>
                    </div>
                    
                    <div class="p-6 space-y-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">Cari Tabel BPS <span class="text-red-500">*</span></label>
                            <select id="pilih-tabel-statis" class="w-full text-sm"></select>
                            <p class="text-[10px] text-slate-500 mt-2">Ketik judul tabel (misal: Kemiskinan, IPM) untuk mencari.</p>
                        </div>
                    </div>
                    
                    <div class="p-5 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2 bg-slate-50 dark:bg-white/[0.02]">
                        <button type="button" @click="isModalOpen = false" class="px-5 py-2.5 bg-white dark:bg-transparent border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 transition">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-lg transition" :disabled="!isSelected">
                            Simpan Tabel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        .ts-wrapper .ts-control { min-height: 44px; border-radius: 0.5rem; border-color: #cbd5e1; background-color: #fff; }
        .dark .ts-wrapper .ts-control { border-color: rgba(255,255,255,0.1); background-color: #0F1115; color: #fff; }
        .ts-dropdown { z-index: 99999 !important; }
    </style>
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('staticBpsManager', () => ({
                isModalOpen: false,
                isSelected: false,
                tsTable: null,
                allTables: [],
                selectedTableIds: @json($selectedTableIds ?? []),
                isFetching: false,

                async init() {
                    // Tarik semua tabel BPS statis saat halaman dimuat
                    await this.loadTables();
                },

                async loadTables() {
                    try {
                        const res = await fetch('{{ route('operator.bappeda.sektoral.bps.available-tables') }}');
                        const data = await res.json();
                        this.allTables = data.data || [];
                    } catch (e) {
                        console.error('Gagal load tabel statis BPS:', e);
                    }
                },

                async openModal() {
                    this.isModalOpen = true;
                    this.isSelected = false;
                    
                    // Pastikan data tabel sudah terunduh
                    if (this.allTables.length === 0) {
                        await this.loadTables();
                    }
                    
                    // Gunakan $nextTick agar Tom Select langsung muncul tanpa jeda
                    this.$nextTick(() => {
                        this.initTomSelect();
                    });
                },

                initTomSelect() {
                    // Hancurkan instance lama jika ada, agar data selalu fresh
                    if (this.tsTable) {
                        this.tsTable.destroy();
                        this.tsTable = null;
                    }

                    if (document.getElementById('pilih-tabel-statis') && typeof TomSelect !== 'undefined') {
                        
                        // Filter tabel yang sudah dipilih agar tidak muncul lagi
                        const availableOptions = this.allTables
                            .filter(t => !this.selectedTableIds.includes(String(t.table_id)))
                            .map(t => ({
                                value: String(t.table_id),
                                text: t.title,
                                subj_id: t.subj_id,
                                subj: t.subj
                            }));

                        this.tsTable = new TomSelect('#pilih-tabel-statis', {
                            create: false,
                            placeholder: 'Ketik judul tabel...',
                            dropdownParent: 'body',
                            maxOptions: null,
                            options: availableOptions,
                            items: [],
                            onChange: (value) => {
                                const item = this.tsTable.options[value];
                                if (item) {
                                    document.getElementById('input-table-id').value = value;
                                    document.getElementById('input-table-title').value = item.text;
                                    document.getElementById('input-subject-id').value = item.subj_id;
                                    document.getElementById('input-subject-name').value = item.subj;
                                    this.isSelected = true;
                                } else {
                                    this.isSelected = false;
                                }
                            }
                        });
                    }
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
            }));
        });
    </script>
    @endpush
</x-layouts.operator>