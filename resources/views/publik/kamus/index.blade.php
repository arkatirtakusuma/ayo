<x-layouts.publik :title="'Kamus Usulan — ' . ($tenant->nama_pemda ?? 'AYO')">

    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
        <style>
            /* Tom Select base sizing */
            .ts-wrapper { width: 100% !important; }
            .ts-control {
                padding: 8px 12px !important;
                min-height: 38px !important;
                border-radius: 0.5rem !important;
                border: 1px solid #e2e8f0 !important;
                background-color: #ffffff !important;
                font-size: 14px !important;
                box-shadow: none !important;
                font-family: 'Plus Jakarta Sans', sans-serif !important;
            }
            .ts-wrapper.focus .ts-control {
                border-color: #2563EB !important;
                box-shadow: 0 0 0 1px #2563EB !important;
            }
            .ts-dropdown {
                border: 1px solid #e2e8f0 !important;
                border-radius: 0.5rem !important;
                margin-top: 2px !important;
                font-size: 14px !important;
                font-family: 'Plus Jakarta Sans', sans-serif !important;
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08) !important;
            }
            .ts-dropdown .option { padding: 8px 12px !important; }
            .ts-dropdown .option:hover, .ts-dropdown .active {
                background-color: #EFF6FF !important;
                color: #1d4ed8 !important;
            }
    
            /* Dark mode overrides */
            .dark .ts-control {
                background-color: #0F1014 !important;
                border-color: rgba(255,255,255,0.1) !important;
                color: #e2e8f0 !important;
            }
            .dark .ts-dropdown {
                background-color: #16171C !important;
                border-color: rgba(255,255,255,0.1) !important;
                color: #cbd5e1 !important;
            }
            .dark .ts-dropdown .option { color: #cbd5e1 !important; }
            .dark .ts-dropdown .option:hover, .dark .ts-dropdown .active {
                background-color: rgba(59, 130, 246, 0.15) !important;
                color: #ffffff !important;
            }
            .dark .ts-dropdown .no-results { color: #94a3b8 !important; }
        </style>
    @endpush
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="kamusFilter()">
    
        {{-- ============ HERO ============ --}}
        <div class="mb-8">
            <div class="text-[10px] uppercase tracking-widest text-primary-600 dark:text-primary-400 font-bold mb-2">Referensi Publik</div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white leading-tight">
                Kamus Usulan Musrenbang TA {{ $tahun }}
            </h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400 max-w-2xl">
                Daftar item Kamus Usulan Musrenbang yang berlaku untuk perencanaan Tahun Anggaran {{ $tahun }}.<br>
                @if ($tenant)
                    <span class="text-xs"> Dikelola oleh Pemerintah {{ $tenant->nama_pemda }}.</span>
                @endif
            </p>
        </div>
    
        {{-- ============ STATUS BANNER ============ --}}
        @if ($isOpen)
            <div class="mb-6 rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 p-4 flex items-start gap-3">
                <i data-lucide="unlock" class="w-5 h-5 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                <div>
                    <div class="text-sm font-bold text-emerald-800 dark:text-emerald-300">Musrenbang telah dimulai.</div>
                    <div class="text-xs text-emerald-700 dark:text-emerald-400 mt-0.5">
                        Anda dapat mengajukan usulan menggunakan usulan dari Kamus Usulan tahun ini.
                    </div>
                </div>
            </div>
        @elseif ($isClosed)
            <div class="mb-6 rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-4 flex items-start gap-3">
                <i data-lucide="lock" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                <div>
                    <div class="text-sm font-bold text-amber-800 dark:text-amber-300">Kamus tahun {{ $tahun }} sudah ditutup</div>
                    <div class="text-xs text-amber-700 dark:text-amber-400 mt-0.5">
                        Ditampilkan sebagai arsip referensi. Pengajuan usulan untuk tahun ini sudah ditutup.
                    </div>
                </div>
            </div>
        @else
            <div class="mb-6 rounded-2xl border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5 p-4 flex items-start gap-3">
                <i data-lucide="file-text" class="w-5 h-5 text-slate-500 dark:text-slate-400 flex-shrink-0 mt-0.5"></i>
                <div>
                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200">Kamus tahun {{ $tahun }} belum dibuka</div>
                    <div class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Pratinjau referensi. Kamus akan dibuka pada periode perencanaan yang ditetapkan.
                    </div>
                </div>
            </div>
        @endif
    
        {{-- ============ FILTER BAR (Alpine + Tom Select) ============ --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl mb-6">
            <div class="p-4 flex flex-col sm:flex-row items-center gap-3">
                
                {{-- Search Item (Tom Select) --}}
                <div class="flex-1 w-full min-w-[200px]">
                    <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="" data-placeholder="Cari nama atau kode item..." class="w-full">
                        <option value=""></option>
                        @foreach($allItems as $item)
                            <option value="{{ $item->kode }}">{{ $item->kode }} - {{ $item->nama_item }}</option>
                        @endforeach
                    </select>
                </div>
    
                {{-- Filter Kategori (Tom Select) --}}
                <div class="flex-1 w-full min-w-[200px]">
                    <select x-model="kategori" x-on:change="fetchData" data-searchable-select data-allow-empty="" data-placeholder="Semua Kategori" class="w-full">
                        <option value=""></option>
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id }}">{{ $kat->kode_kategori }} - {{ $kat->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
    
                {{-- Loading, Reset & Print --}}
                <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto justify-end">
                    <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse font-medium mr-2">Memuat...</div>
                    
                    {{-- Tombol Reset --}}
                    <button type="button" x-show="search !== '' || kategori !== ''" x-on:click="resetFilter()" 
                            class="text-xs font-semibold text-slate-500 hover:text-primary-600 bg-slate-100 hover:bg-primary-50 dark:bg-white/5 dark:hover:bg-primary-500/20 px-4 py-2 rounded-lg transition whitespace-nowrap">
                        Reset Filter
                    </button>

                    {{-- Tombol Cetak PDF --}}
                    <a href="{{ route('kamus.publik.print', ['tahun' => $tahun]) }}" target="_blank"
                    class="inline-flex items-center gap-2 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 dark:bg-primary-600 dark:hover:bg-primary-700 px-4 py-2 rounded-lg transition whitespace-nowrap shadow-sm">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                        Cetak PDF
                    </a>
                </div>
            </div>
        </div>
    
        {{-- ============ TABEL (Dirender dari Partial) ============ --}}
        <div id="table-container">
            @include('publik.kamus._table', ['items' => $items])
        </div>
    
    </div>
    
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
        <script>
            function kamusFilter() {
                return {
                    search: @json($search),
                    kategori: @json($kategoriId ?? ''),
                    isLoading: false,
    
                    init() {
                        this.$nextTick(() => {
                            this.initTomSelects();
                        });
                    },
    
                    initTomSelects() {
                        document.querySelectorAll('select[data-searchable-select]').forEach(el => {
                            if (el.tomselect) return;
                            new TomSelect(el, {
                                placeholder: el.dataset.placeholder || 'Cari...',
                                allowEmptyOption: el.dataset.allowEmpty === 'true',
                                maxOptions: null,
                                searchField: ['text', 'optgroup'],
                                dropdownParent: 'body', // <--- TAMBAHKAN BARIS INI
                                onChange: function(value) {
                                    el.dispatchEvent(new Event('change', { bubbles: true }));
                                },
                                render: {
                                    option: function(data, escape) {
                                        return '<div class="py-0.5">' + escape(data.text) + '</div>';
                                    },
                                    no_results: function(data, escape) {
                                        return '<div class="no-results px-3 py-2 text-sm">Tidak ada hasil untuk "' + escape(data.input) + '"</div>';
                                    },
                                },
                            });
                        });
                    },
    
                    fetchData() {
                        this.isLoading = true;
                        fetch(`{{ route('kamus.publik.index') }}?q=${this.search}&tahun={{ $tahun }}&kategori=${this.kategori}`, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        })
                        .then(res => res.text())
                        .then(html => {
                            document.getElementById('table-container').innerHTML = html;
                            this.isLoading = false;
                            if (window.lucide) lucide.createIcons();
                        })
                        .catch(() => { this.isLoading = false; });
                    },
    
                    resetFilter() {
                        this.search = '';
                        this.kategori = '';
                        document.querySelectorAll('select[data-searchable-select]').forEach(el => {
                            if (el.tomselect) el.tomselect.clear();
                        });
                        this.fetchData();
                    }
                }
            }
        </script>
    @endpush
    
    </x-layouts.publik>