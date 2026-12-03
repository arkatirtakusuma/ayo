<x-layouts.operator title="Sinkronisasi Sektoral — AYO" activeMenu="sektoral">
    <div x-data="sektoralManager({{ json_encode($progress) }})" x-init="init()">
        
        {{-- HEADER --}}
        <div class="mb-6 grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Integrasi Satu Data Jogja</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Sinkronisasi indikator makro (Kemiskinan, IPM, TPT, dll) ke dalam database AYO.</p>
            </div>
            <div class="flex flex-wrap items-center justify-start xl:justify-end gap-2">
                <a href="{{ route('operator.bappeda.sektoral.log') }}" class="inline-flex items-center gap-2 rounded-lg bg-white dark:bg-[#16171C] border border-slate-300 dark:border-white/10 text-slate-700 dark:text-slate-300 hover:bg-slate-50 px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                    <i data-lucide="history" class="w-4 h-4"></i> Lihat Log
                </a>
                <a href="{{ route('operator.bappeda.sektoral.mapping') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                    <i data-lucide="git-merge" class="w-4 h-4"></i> Pemetaan Manual
                </a>
                <a href="{{ route('operator.bappeda.sektoral.dataset-lokal') }}" class="inline-flex items-center gap-2 rounded-lg bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                    <i data-lucide="database" class="w-4 h-4"></i> Dataset Lokal AYO
                </a>
                <form method="POST" action="{{ route('operator.bappeda.sektoral.tarik-opd') }}" class="m-0">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                        <i data-lucide="download-cloud" class="w-4 h-4"></i> Tarik Daftar OPD
                    </button>
                </form>
                <form method="POST" action="{{ route('operator.bappeda.sektoral.sync') }}" class="m-0">
                    @csrf
                    <input type="hidden" name="opd_id" value="all">
                    <button type="submit" :disabled="progress.status === 'RUNNING'" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                        <i data-lucide="refresh-cw" class="w-4 h-4" :class="progress.status === 'RUNNING' ? 'animate-spin' : ''"></i> 
                        Sync Prioritas
                    </button>
                </form>
            </div>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- BOX INFO (HANYA JIKA SELESAI) --}}
        <div x-show="progress.status === 'COMPLETED'" x-transition class="mb-6 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 rounded-xl p-6 flex items-start gap-4">
            <div class="p-2 bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 rounded-full">
                <i data-lucide="check-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-emerald-800 dark:text-emerald-400">Sinkronisasi Berhasil!</h3>
                <p class="text-sm text-emerald-700 dark:text-emerald-300 mt-1">
                    Berhasil menarik data dari <strong>{{ $totalPrioritas }} SKPD Prioritas</strong> (dari total {{ $totalOpd }} SKPD).<br>
                    <span class="text-xs opacity-80">Terakhir disinkronisasi: {{ $lastSyncTime }}</span>
                </p>
            </div>
        </div>

        {{-- PROGRESS BAR (HANYA JIKA BERJALAN / GAGAL) --}}
        <div x-show="progress.status === 'RUNNING' || progress.status === 'FAILED'" x-transition class="mb-6 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
            <div class="flex justify-between items-center mb-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Status Sinkronisasi</h3>
                <div class="flex items-center gap-3">
                    <span class="text-sm font-bold" :class="progress.status === 'FAILED' ? 'text-red-500' : 'text-primary-500'" x-text="progress.status + ' (' + progress.percentage + '%)'"></span>
                    <form method="POST" action="{{ route('operator.bappeda.sektoral.cancel') }}" x-show="progress.status === 'RUNNING'">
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
            <p class="text-sm font-semibold text-slate-700 dark:text-slate-300" x-text="progress.message"></p>
        </div>

        {{-- FORM FILTER (AJAX) --}}
        <form @submit.prevent="fetchTable()" class="mb-4 flex flex-col sm:flex-row gap-3 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4 items-end">
            
            <div class="flex-1 w-full">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cari SKPD / OPD</label>
                <select name="search" id="filter-skpd" x-ref="filterSkpd" class="w-full text-sm">
                    <option value="">-- Semua SKPD --</option>
                    @foreach($allOpds as $opd)
                        <option value="{{ $opd->nama }}" {{ request('search') == $opd->nama ? 'selected' : '' }}>{{ $opd->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Status Prioritas</label>
                <select name="status" x-ref="filterStatus" @change="fetchTable" class="w-full text-sm rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white px-3 py-2">
                    <option value="">Semua Status</option>
                    <option value="prioritas" {{ request('status') == 'prioritas' ? 'selected' : '' }}>Prioritas</option>
                    <option value="non-prioritas" {{ request('status') == 'non-prioritas' ? 'selected' : '' }}>Non-Prioritas</option>
                </select>
            </div>

            <div class="flex gap-2 w-full sm:w-auto mt-2 sm:mt-0">
                <button type="button" @click="resetFilter" class="w-full sm:w-auto text-center px-4 py-2 bg-slate-100 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-200 transition">Reset</button>
            </div>
        </form>

        {{-- WADAH TABEL AJAX --}}
        <div id="ajax-table-container" x-ref="tableContainer" @click="handlePaginationClick($event)" class="transition-opacity duration-300">
            @include('operator.bappeda.master.sektoral._table')
        </div>
    </div>

    @push('styles')
    <!-- Paksa load CSS Tom Select -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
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
                                placeholder: "Ketik untuk mencari SKPD...",
                                onChange: () => {
                                    this.fetchTable(); 
                                }
                            });
                        }
                    });

                    if (this.progress.status === 'RUNNING') {
                        this.startPolling();
                        
                        // PICUL WORKER DI LATAR BELAKANG (TANPA MEMBLOKIR UI)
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

                // Fungsi menangani klik pagination (Next/Prev/Angka) via AJAX
                handlePaginationClick(e) {
                    const link = e.target.closest('a');
                    // Hanya cegat jika yang diklik adalah link pagination (mengandung 'page=')
                    if (link && link.href && link.href.includes('page=')) {
                        e.preventDefault(); // <--- Cegat hanya link pagination
                        this.fetchTable(link.href);
                    }
                },

                resetFilter() {
                    if (this.$refs.filterSkpd.tomselect) {
                        this.$refs.filterSkpd.tomselect.clear();
                    }
                    this.$refs.filterStatus.value = '';
                    this.fetchTable();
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