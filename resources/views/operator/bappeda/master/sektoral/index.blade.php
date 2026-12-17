<x-layouts.operator title="Sinkronisasi Sektoral — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    <div x-data="sektoralManager({{ json_encode($progress) }})" x-init="init()">
        
        {{-- HEADER --}}
        <div class="mb-6 grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Dataset Sektoral</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Sinkronisasi dataset + indikator portal Satu Data dan Dataset Lokal</p>
            </div>
            <div class="flex flex-wrap items-center justify-start xl:justify-end gap-2">
                <a href="{{ route('operator.bappeda.sektoral.log') }}" class="inline-flex items-center gap-2 rounded-lg bg-white dark:bg-[#16171C] border border-slate-300 dark:border-white/10 text-slate-700 dark:text-slate-300 hover:bg-slate-50 px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                    <i data-lucide="history" class="w-4 h-4"></i> Log
                </a>
                <a href="{{ route('operator.bappeda.sektoral.mapping') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                    <i data-lucide="git-merge" class="w-4 h-4"></i> Mapping
                </a>
                <a href="{{ route('operator.bappeda.sektoral.bps.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                    <i data-lucide="download-cloud" class="w-4 h-4"></i> Integrasi BPS
                </a>
                <a href="{{ route('operator.bappeda.sektoral.dataset-lokal') }}" class="inline-flex items-center gap-2 rounded-lg bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                    <i data-lucide="database" class="w-4 h-4"></i> Dataset Lokal
                </a>
                <form method="POST" action="{{ route('operator.bappeda.sektoral.tarik-opd') }}" class="m-0">
                    @csrf
                    <button type="submit" title="Tarik/perbarui daftar OPD dari Satu Data Jogja (tidak menarik dataset)" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                        <i data-lucide="list-checks" class="w-4 h-4"></i> Tarik Daftar OPD
                    </button>
                </form>
                <form method="POST" action="{{ route('operator.bappeda.sektoral.sync') }}" class="m-0">
                    @csrf
                    <input type="hidden" name="opd_id" value="all">
                    <button type="submit" :disabled="progress.status === 'RUNNING'" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                        <i data-lucide="refresh-cw" class="w-4 h-4" :class="progress.status === 'RUNNING' ? 'animate-spin' : ''"></i> 
                        Sync Dataset Prioritas
                    </button>
                </form>
            </div>
        </div>

        {{-- BATCH 3: Card Total Dataset --}}
        <div class="mb-4 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-widest">Total Produsen Data</h3>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-4xl font-bold text-slate-900 dark:text-white tracking-tight">{{ number_format($totalOpd, 0, ',', '.') }}</span>
                        <span class="text-sm text-slate-500">produsen data</span>
                    </div>
                </div>
                <div>
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-widest">Total Dataset</h3>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-4xl font-bold text-slate-900 dark:text-white tracking-tight">{{ number_format($totalDatasets, 0, ',', '.') }}</span>
                        <span class="text-sm text-slate-500">dataset</span>
                    </div>
                </div>
                <div>
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-widest">API Satu Data</h3>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-4xl font-bold text-slate-900 dark:text-white tracking-tight">{{ number_format($totalApi, 0, ',', '.') }} API</span>
                        <span class="text-sm text-slate-500">dataset</span>
                    </div>
                </div>
                <div>
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-widest">Dataset Lokal</h3>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-4xl font-bold text-slate-900 dark:text-white tracking-tight">{{ number_format($totalLokal, 0, ',', '.') }} Lokal</span>
                        <span class="text-sm text-slate-500">dataset</span>
                    </div>
                </div>
            </div>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="{{ session('alert_title') ?? 'Berhasil!' }}">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- BOX INFO (HANYA JIKA SELESAI) --}}
        <div x-show="progress.status === 'COMPLETED' && !progressDismissed" x-cloak x-transition class="mb-6 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 rounded-xl p-6 flex items-start gap-4">
            <div class="p-2 bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 rounded-full flex-shrink-0">
                <i data-lucide="check-circle" class="w-6 h-6"></i>
            </div>
            <div class="flex-1">
                <h3 class="text-lg font-bold text-emerald-800 dark:text-emerald-400">Sinkronisasi Berhasil!</h3>
                <p class="text-sm text-emerald-700 dark:text-emerald-300 mt-1" x-text="progress.message"></p>
            </div>
            <button type="button" @click="dismissBox()" 
                    class="p-1.5 rounded-lg text-emerald-600 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 transition flex-shrink-0"
                    title="Tutup">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        {{-- BOX INFO: DIBATALKAN --}}
        <div x-show="progress.status === 'CANCELLED'" x-cloak x-transition class="mb-6 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-xl p-6 flex items-start gap-4">
            <div class="p-2 bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 rounded-full">
                <i data-lucide="x-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-amber-800 dark:text-amber-400">Sinkronisasi Dibatalkan</h3>
                <p class="text-sm text-amber-700 dark:text-amber-300 mt-1" x-text="progress.message || 'Proses sinkronisasi telah dihentikan oleh pengguna.'"></p>
                <p class="text-xs text-amber-600 dark:text-amber-500 mt-2 opacity-80">
                    Anda bisa memulai sinkronisasi baru kapan saja.
                </p>
            </div>
        </div>

        {{-- PROGRESS BAR (HANYA JIKA BERJALAN / GAGAL) --}}
        <div x-show="progress.status === 'RUNNING' || progress.status === 'FAILED'" x-cloak x-transition class="mb-6 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
            <div class="flex justify-between items-center mb-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Status Sinkronisasi</h3>
                <div class="flex items-center gap-3">
                    <span class="text-sm font-bold" :class="progress.status === 'FAILED' ? 'text-red-500' : 'text-primary-500'" x-text="progress.status + ' (' + progress.percentage + '%)'"></span>
                    <form method="POST" action="{{ route('operator.bappeda.sektoral.cancel') }}" x-show="progress.status === 'RUNNING'" x-cloak @submit="stopPollingBeforeSubmit()">
                        @csrf
                        <button type="submit" class="px-3 py-1 bg-red-100 text-red-700 text-xs font-bold rounded hover:bg-red-200 transition">Batalkan</button>
                    </form>
                </div>
            </div>
            <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-4 mb-2 overflow-hidden">
                <div class="h-4 rounded-full transition-all duration-500" 
                     :class="progress.status === 'FAILED' ? 'bg-red-500' : 'bg-primary-600'"
                     :style="`width: ${progress.percentage}%`"></div>
            </div>
            <p class="text-xs font-base text-slate-700 dark:text-slate-300" x-text="progress.message"></p>
        </div>

        {{-- FORM FILTER (AJAX) --}}
        <form @submit.prevent="fetchTable()" class="mb-4 flex flex-col sm:flex-row gap-3 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4 items-end">
            
            <div class="flex-1 w-full">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cari Produsen Data</label>
                <select name="search" id="filter-skpd" x-ref="filterSkpd" class="w-full text-sm">
                    <option value="">-- Semua produsen data... --</option>
                    @foreach($allOpds as $opd)
                        <option value="{{ $opd->nama }}" {{ request('search') == $opd->nama ? 'selected' : '' }}>{{ $opd->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Status Prioritas</label>
                <div class="border border-slate-300 dark:border-white/5 rounded-xl p-1">
                    <select name="status" x-ref="filterStatus" @change="fetchTable" class="w-full text-sm rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white px-3 py-2">
                        <option value="">Semua Status</option>
                        <option value="prioritas" {{ request('status') == 'prioritas' ? 'selected' : '' }}>Prioritas</option>
                        <option value="non-prioritas" {{ request('status') == 'non-prioritas' ? 'selected' : '' }}>Non-Prioritas</option>
                    </select>
                </div>
            </div>

            <div class="flex gap-2 w-full sm:w-auto mt-2 sm:mt-0">
                <button type="button" @click="resetFilter" class="w-full sm:w-auto text-center px-4 py-3 bg-slate-100 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-200 transition">Reset</button>
            </div>
        </form>

        {{-- WADAH TABEL AJAX --}}
        <div id="ajax-table-container" x-ref="tableContainer" @click="handleContainerClick($event)" class="transition-opacity duration-300">
            @include('operator.bappeda.master.sektoral._table')
        </div>
    </div>

    @push('styles')
    <!-- Paksa load CSS Tom Select -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    {{-- Sembunyikan elemen dengan x-cloak sebelum Alpine init --}}
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @endpush

    @push('scripts')
    <!-- Paksa load JS Tom Select -->
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    
    <script>
        function sektoralManager(initialProgress) {
            return {
                progress: initialProgress,
                pollingInterval: null,
                isFetching: false,
                
                init() {
                    this.$nextTick(() => {
                        if (this.$refs.filterSkpd && typeof TomSelect !== 'undefined') {
                            new TomSelect(this.$refs.filterSkpd, {
                                create: false,
                                sortField: { field: "text", direction: "asc" },
                                placeholder: "Ketik untuk mencari produsen data...",
                                onChange: () => {
                                    this.fetchTable(); 
                                }
                            });
                        }
                    });

                    // Auto-dismiss saat status berubah ke COMPLETED
                    this.$watch('progress.status', (newStatus) => {
                        // Reset flag kalau sync baru dimulai
                        if (newStatus === 'RUNNING') {
                            this.progressDismissed = false;
                        }
                        
                        // Hapus timer lama kalau ada
                        if (this.autoDismissTimer) {
                            clearTimeout(this.autoDismissTimer);
                            this.autoDismissTimer = null;
                        }
                        
                        // Start timer auto-dismiss saat COMPLETED
                        if (newStatus === 'COMPLETED' && !this.progressDismissed) {
                            this.autoDismissTimer = setTimeout(() => this.dismissBox(), 10000);
                        }
                    });

                    if (this.progress.status === 'RUNNING') {
                        this.startPolling();
                        fetch('{{ route('operator.bappeda.sektoral.run-worker') }}').catch(err => console.log(err));
                    }
                },

                // Fungsi Utama AJAX untuk Filter & Pagination
                fetchTable(url = null) {
                    if (this.isFetching) return;
                    this.isFetching = true;
                    
                    let fetchUrl = null;
                    
                    // Jika url adalah string (dari klik pagination), gunakan itu
                    if (typeof url === 'string' && url.includes('page=')) {
                        fetchUrl = url;
                    } else {
                        // Jika dari form submit, ambil nilai dari Tom Select dan Status secara manual
                        const searchVal = this.$refs.filterSkpd.tomselect ? this.$refs.filterSkpd.tomselect.getValue() : this.$refs.filterSkpd.value;
                        const statusVal = this.$refs.filterStatus.value;
                        
                        const params = new URLSearchParams();
                        if (searchVal) params.append('search', searchVal);
                        if (statusVal) params.append('status', statusVal);
                        
                        fetchUrl = `{{ route('operator.bappeda.sektoral.index') }}?${params.toString()}`;
                    }

                    // Efek loading transparan
                    this.$refs.tableContainer.style.opacity = '0.5';

                    fetch(fetchUrl, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.text())
                    .then(html => {
                        this.$refs.tableContainer.innerHTML = html;
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons(); // Re-render ikon Lucide di dalam tabel baru
                        }
                    })
                    .catch(error => console.error('Error fetching table:', error))
                    .finally(() => {
                        this.$refs.tableContainer.style.opacity = '1';
                        this.isFetching = false;
                    });
                },

                // Fungsi menangani klik di dalam tabel (Pagination & Tombol Prioritas)
                handleContainerClick(e) {
                    // 1. Cek jika yang diklik adalah link pagination
                    const link = e.target.closest('a');
                    if (link && link.href && link.href.includes('page=')) {
                        e.preventDefault(); 
                        this.fetchTable(link.href);
                        return;
                    }

                    // 2. Cek jika yang diklik adalah tombol Toggle Prioritas
                    const btn = e.target.closest('button[data-action="toggle-priority"]');
                    if (btn) {
                        e.preventDefault();
                        this.togglePriority(btn);
                    }
                },

                // Fungsi AJAX untuk Toggle Prioritas
                async togglePriority(btn) {
                    const url = btn.dataset.url;
                    const originalText = btn.innerHTML;
                    
                    // Efek Loading
                    btn.disabled = true;
                    btn.innerHTML = '<i data-lucide="loader-2" class="w-3 h-3 animate-spin inline"></i>';
                    if (typeof lucide !== 'undefined') lucide.createIcons();

                    try {
                        const response = await fetch(url, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const data = await response.json();

                        if (data.success) {
                            const row = btn.closest('tr');
                            const badgeCell = row.children[1]; // Kolom ke-2 (Status Prioritas)
                            
                            if (data.is_prioritas) {
                                // Ubah Badge jadi Prioritas
                                badgeCell.innerHTML = '<span class="px-2 py-1 bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 text-[10px] font-bold rounded-full uppercase tracking-widest">Prioritas</span>';
                                // Ubah Tombol
                                btn.innerHTML = 'Batal Prioritas';
                                btn.className = 'text-[10px] font-semibold px-2 py-1 rounded border border-amber-300 text-amber-600 hover:bg-amber-50';
                            } else {
                                // Ubah Badge jadi Non-Prioritas
                                badgeCell.innerHTML = '<span class="px-2 py-1 bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400 text-[10px] font-bold rounded-full uppercase tracking-widest">Non-Prioritas</span>';
                                // Ubah Tombol
                                btn.innerHTML = 'Set Prioritas';
                                btn.className = 'text-[10px] font-semibold px-2 py-1 rounded border border-primary-300 text-primary-600 hover:bg-primary-50';
                            }
                        } else {
                            btn.innerHTML = originalText;
                        }
                    } catch (error) {
                        console.error('Error toggling priority:', error);
                        btn.innerHTML = originalText;
                    } finally {
                        btn.disabled = false;
                    }
                },

                resetFilter() {
                    if (this.$refs.filterSkpd.tomselect) {
                        this.$refs.filterSkpd.tomselect.clear();
                    }
                    this.$refs.filterStatus.value = '';
                    this.fetchTable();
                },

                stopPollingBeforeSubmit() {
                    // Hentikan polling sebelum form submit, agar tidak terjadi double-reload
                    if (this.pollingInterval) {
                        clearInterval(this.pollingInterval);
                        this.pollingInterval = null;
                    }
                },

                progressDismissed: false,
                autoDismissTimer: null,

                dismissBox() {
                    if (this.autoDismissTimer) {
                        clearTimeout(this.autoDismissTimer);
                        this.autoDismissTimer = null;
                    }
                    this.progressDismissed = true;
                    
                    fetch('{{ route('operator.bappeda.sektoral.dismiss-progress') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        }
                    }).catch(() => {});
                },

                startPolling() {
                    this.pollingInterval = setInterval(() => {
                        fetch('{{ route('operator.bappeda.sektoral.progress') }}')
                            .then(res => res.json())
                            .then(data => {
                                this.progress = data;
                                if (data.status !== 'RUNNING') {
                                    clearInterval(this.pollingInterval);
                                    if (data.status === 'COMPLETED' || data.status === 'CANCELLED' || data.status === 'FAILED') {
                                        setTimeout(() => { window.location.reload(); }, 1000);
                                    }
                                }
                            });
                    }, 2000);
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>