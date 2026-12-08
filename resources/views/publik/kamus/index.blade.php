<x-layouts.publik title="Kamus Usulan Musrenbang — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
        <style>
            .ts-wrapper { width: 100% !important; }
            .ts-control { padding: 10px 16px !important; min-height: 46px !important; border-radius: 12px !important; border: 1px solid #e2e8f0 !important; background-color: #f8fafc !important; font-size: 14px !important; box-shadow: none !important; font-family: 'Plus Jakarta Sans', sans-serif !important; display: flex !important; align-items: center !important; }
            .ts-wrapper.focus .ts-control { border-color: #2563EB !important; background-color: #ffffff !important; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1) !important; }
            .ts-dropdown { border: 1px solid #e2e8f0 !important; border-radius: 12px !important; margin-top: 6px !important; font-size: 14px !important; font-family: 'Plus Jakarta Sans', sans-serif !important; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.1) !important; z-index: 99999; }
            .ts-dropdown .option { padding: 10px 16px !important; border-bottom: 1px solid #f1f5f9; white-space: normal !important; }
            .ts-dropdown .option:last-child { border-bottom: none; }
            .ts-dropdown .option:hover, .ts-dropdown .active { background-color: #EFF6FF !important; color: #1d4ed8 !important; }
            .ts-control > .item { white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; max-width: 100% !important; display: block !important; }
            .ts-control > input { width: 100% !important; }
            .filter-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
            @media (min-width: 1024px) { .filter-grid { grid-template-columns: 1fr 1fr auto; } }
            .filter-grid > div { min-width: 0; }
        </style>
    @endpush

    {{-- ========== HERO SECTION ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-7xl mx-auto px-6 text-center">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[10px] font-bold uppercase tracking-widest text-blue-300 mb-6 backdrop-blur-md">
                Referensi Publik
            </div>
            <h1 class="text-4xl md:text-6xl font-black tracking-tighter leading-[1.1] mb-6">
                Kamus Usulan<br>
                <span class="bg-gradient-to-r from-blue-400 via-indigo-400 to-purple-400 bg-clip-text text-transparent">Musrenbang {{ $tahun }}</span>
            </h1>
            <p class="text-base md:text-lg text-slate-400 font-medium leading-relaxed max-w-2xl mx-auto">
                Kamus usulan resmi yang berlaku untuk perencanaan TA {{ $tahun }}.<br>
                @if ($tenant)
                    <span class="text-sm text-slate-500">Dikelola oleh Pemerintah {{ $tenant->nama_pemda }}.</span>
                @endif
            </p>
        </div>
    </section>

    {{-- ========== AREA KONTEN ========== --}}
    <main class="relative -mt-10 z-10 pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" x-data="kamusFilter()">
            
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 md:p-10">
                
                {{-- Status Banner --}}
                @if ($isOpen)
                    <div class="mb-8 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 flex items-start gap-3">
                        <i data-lucide="unlock" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <div class="text-sm font-bold text-emerald-800">Musrenbang telah dimulai.</div>
                            <div class="text-xs text-emerald-700 mt-0.5">Anda dapat mengajukan usulan menggunakan daftar dari Kamus Usulan tahun ini.</div>
                        </div>
                    </div>
                @elseif ($isClosed)
                    <div class="mb-8 rounded-2xl border border-amber-200 bg-amber-50 p-4 flex items-start gap-3">
                        <i data-lucide="lock" class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <div class="text-sm font-bold text-amber-800">Kamus tahun {{ $tahun }} sudah ditutup</div>
                            <div class="text-xs text-amber-700 mt-0.5">Ditampilkan sebagai arsip referensi. Pengajuan usulan untuk tahun ini sudah ditutup.</div>
                        </div>
                    </div>
                @else
                    <div class="mb-8 rounded-2xl border border-slate-200 bg-slate-50 p-4 flex items-start gap-3">
                        <i data-lucide="file-text" class="w-5 h-5 text-slate-500 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <div class="text-sm font-bold text-slate-800">Kamus tahun {{ $tahun }} belum dibuka</div>
                            <div class="text-xs text-slate-600 mt-0.5">Pratinjau referensi. Kamus akan dibuka pada periode perencanaan yang ditetapkan.</div>
                        </div>
                    </div>
                @endif

                {{-- Filter Bar --}}
                <div class="filter-grid mb-8 items-end">
                    <div class="w-full">
                        <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="true" data-placeholder="Cari nama atau kode item..." class="w-full">
                            <option value="">Semua Item</option>
                            @foreach($allItems as $item)
                                <option value="{{ $item->kode }}">{{ $item->kode }} - {{ $item->nama_item }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full">
                        <select x-model="kategori" x-on:change="fetchData" data-searchable-select data-allow-empty="true" data-placeholder="Semua Kategori" class="w-full">
                            <option value="">Semua Kategori</option>
                            @foreach($kategoris as $kat)
                                <option value="{{ $kat->id }}">{{ $kat->kode_kategori }} - {{ $kat->nama_kategori }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-3 shrink-0 w-full lg:w-auto mt-2 lg:mt-0 justify-end">
                        <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse font-bold">Memuat...</div>
                        <button type="button" x-show="search !== '' || kategori !== ''" x-on:click="resetFilter()" class="text-sm font-semibold text-slate-600 hover:text-primary-600 bg-slate-100 hover:bg-primary-50 px-5 py-2.5 rounded-xl transition border border-transparent hover:border-primary-100 h-[46px]">
                            Reset
                        </button>
                        <a href="{{ route('kamus.publik.print', ['tahun' => $tahun]) }}" target="_blank" class="inline-flex items-center justify-center gap-2 text-sm font-bold text-white bg-slate-900 hover:bg-slate-800 px-5 py-2.5 rounded-xl transition shadow-lg shadow-slate-900/20 h-[46px]">
                            <i data-lucide="printer" class="w-4 h-4"></i> Cetak PDF
                        </a>
                    </div>
                </div>

                {{-- Tabel --}}
                <div id="table-container" class="min-h-[400px] relative">
                    @include('publik.kamus._table', ['items' => $items])
                </div>

            </div>
        </div>
    </main>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        if (window.lucide) { lucide.createIcons(); }

        function kamusFilter() {
            return {
                search: @json($search ?? ''),
                kategori: @json($kategoriId ?? ''),
                isLoading: false,

                init() {
                    setTimeout(() => { this.initTomSelects(); }, 100);
                },

                initTomSelects() {
                    document.querySelectorAll('select[data-searchable-select]').forEach(el => {
                        if (el.tomselect) return; 
                        const initialValue = el.value;
                        new TomSelect(el, {
                            placeholder: el.dataset.placeholder || 'Cari...',
                            allowEmptyOption: el.dataset.allowEmpty === 'true',
                            maxOptions: null,
                            searchField: ['text'],
                            dropdownParent: 'body', 
                            onChange: function(value) {
                                el.dispatchEvent(new Event('change', { bubbles: true }));
                                const alpineData = Alpine.$data(el.closest('[x-data]'));
                                if (alpineData && typeof alpineData.fetchData === 'function') {
                                    alpineData.fetchData();
                                }
                            },
                            render: {
                                option: function(data, escape) { return '<div class="py-0.5">' + escape(data.text) + '</div>'; },
                                no_results: function(data, escape) { return '<div class="no-results px-3 py-2 text-sm">Tidak ada hasil untuk "' + escape(data.input) + '"</div>'; },
                                item: function(data, escape) { return '<div class="item" title="' + escape(data.text) + '">' + escape(data.text) + '</div>'; }
                            },
                        });
                        if (initialValue) { el.tomselect.setValue(initialValue, true); }
                    });
                },

                fetchData() {
                    this.isLoading = true;
                    const url = new URL(`{{ route('kamus.publik.index') }}`, window.location.origin);
                    url.searchParams.append('q', this.search || '');
                    url.searchParams.append('tahun', '{{ $tahun }}');
                    url.searchParams.append('kategori', this.kategori || '');

                    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => res.text())
                    .then(html => {
                        document.getElementById('table-container').innerHTML = html;
                        this.isLoading = false;
                        if (window.lucide) lucide.createIcons();
                    })
                    .catch((err) => { console.error(err); this.isLoading = false; });
                },

                resetFilter() {
                    this.search = '';
                    this.kategori = '';
                    document.querySelectorAll('select[data-searchable-select]').forEach(el => {
                        if (el.tomselect) { el.tomselect.clear(); }
                    });
                    this.fetchData();
                }
            }
        }
    </script>
    @endpush
</x-layouts.publik>