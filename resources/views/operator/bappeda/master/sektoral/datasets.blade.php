<x-layouts.operator title="Dataset Sektoral — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    <div x-data="datasetManager()">
        
        {{-- HEADER --}}
        <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <a href="{{ route('operator.bappeda.sektoral.index') }}" class="text-sm font-semibold text-slate-600 hover:underline flex items-center gap-1">
                         <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Daftar Produsen Data (Satudata)
                     </a>
                </div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Dataset dari: {{ $opd->nama }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar dataset yang ditarik dari Satu Data untuk produsen data ini.</p>
            </div>
        </div>

        {{-- FORM FILTER (AJAX) --}}
        <form @submit.prevent="fetchTable()" class="mb-4 flex flex-col sm:flex-row gap-3 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4 items-end">
            
            <div class="flex-1 w-full">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cari Dataset</label>
                <select name="search" id="filter-dataset" x-ref="filterDataset" class="w-full text-sm">
                    <option value="">-- Semua Dataset --</option>
                    @foreach($allDatasets as $ds)
                        <option value="{{ $ds->nama }}" {{ request('search') == $ds->nama ? 'selected' : '' }}>{{ $ds->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Status Data</label>
                <select name="status" x-ref="filterStatus" @change="fetchTable()" class="w-full text-sm rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white px-3 py-2">
                    <option value="">Semua Status</option>
                    <option value="ada" {{ request('status') == 'ada' ? 'selected' : '' }}>Ada Data</option>
                    <option value="kosong" {{ request('status') == 'kosong' ? 'selected' : '' }}>Kosong / Belum Ada</option>
                </select>
            </div>

            <div class="flex gap-2 w-full sm:w-auto mt-2 sm:mt-0">
                <button type="submit" class="w-full sm:w-auto px-6 py-2 bg-slate-800 text-white text-sm font-semibold rounded-lg hover:bg-slate-700 transition">Filter</button>
                <button type="button" @click="resetFilter" class="w-full sm:w-auto text-center px-4 py-2 bg-slate-100 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-200 transition">Reset</button>
            </div>
        </form>

        {{-- WADAH TABEL AJAX --}}
        <div id="ajax-table-container" x-ref="tableContainer" @click="handlePaginationClick($event)" class="transition-opacity duration-300">
            @include('operator.bappeda.master.sektoral._datasets-table')
        </div>

    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        function datasetManager() {
            return {
                isFetching: false,
                
                init() {
                    this.$nextTick(() => {
                        if (this.$refs.filterDataset && typeof TomSelect !== 'undefined') {
                            new TomSelect(this.$refs.filterDataset, {
                                create: false,
                                sortField: { field: "text", direction: "asc" },
                                placeholder: "Ketik untuk mencari dataset...",
                                onChange: () => {
                                    this.fetchTable(); // Otomatis filter saat dataset dipilih
                                }
                            });
                        }
                    });
                },

                fetchTable(url = null) {
                    if (this.isFetching) return;
                    this.isFetching = true;
                    
                    let fetchUrl = null;
                    
                    if (typeof url === 'string' && url.includes('page=')) {
                        fetchUrl = url;
                    } else {
                        const searchVal = this.$refs.filterDataset.tomselect ? this.$refs.filterDataset.tomselect.getValue() : this.$refs.filterDataset.value;
                        const statusVal = this.$refs.filterStatus.value;
                        
                        const params = new URLSearchParams();
                        if (searchVal) params.append('search', searchVal);
                        if (statusVal) params.append('status', statusVal);
                        
                        // Ambil URL dasar dari route saat ini, buang parameter page lama
                        const baseUrl = window.location.href.split('?')[0];
                        fetchUrl = `${baseUrl}?${params.toString()}`;
                    }

                    this.$refs.tableContainer.style.opacity = '0.5';

                    fetch(fetchUrl, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(response => response.text())
                    .then(html => {
                        this.$refs.tableContainer.innerHTML = html;
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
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
                    if (this.$refs.filterDataset.tomselect) {
                        this.$refs.filterDataset.tomselect.clear();
                    }
                    this.$refs.filterStatus.value = '';
                    this.fetchTable();
                }
            }
        }
    </script>
    @if(session('trigger_worker'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var overlay = document.createElement('div');
            overlay.style.cssText = 'position:fixed;inset:0;background:rgba(15,17,21,0.75);z-index:99999;display:flex;align-items:center;justify-content:center;';
            overlay.innerHTML = '<div style="text-align:center;color:#fff;font-family:system-ui,sans-serif;">' +
                '<div style="width:48px;height:48px;border:4px solid #fff;border-top-color:transparent;border-radius:50%;margin:0 auto 16px;animation:ayoSpin 0.8s linear infinite;"></div>' +
                '<div style="font-size:16px;font-weight:600;">Memproses sync...</div>' +
                '<div style="font-size:13px;color:#cbd5e1;margin-top:4px;">Mohon tunggu, jangan tutup halaman.</div>' +
                '</div>' +
                '<style>@keyframes ayoSpin{to{transform:rotate(360deg)}}</style>';
            document.body.appendChild(overlay);

            fetch('{{ route('operator.bappeda.sektoral.run-worker') }}', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function () { window.location.href = window.location.href.split('#')[0]; })
            .catch(function () { window.location.reload(); });
        });
    </script>
    @endif
    @endpush
</x-layouts.operator>