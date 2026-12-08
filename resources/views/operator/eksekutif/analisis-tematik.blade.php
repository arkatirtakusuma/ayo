<x-layouts.operator title="Riwayat Analisis Tematik — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">
    <div x-data="tematikManager()">
        <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
            <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl">

                {{-- NAVBAR ATAS --}}
                <div class="no-print p-4 px-6 md:px-10 border-b border-slate-300 dark:border-slate-800 bg-slate-50 dark:bg-white/[0.02]">
                    <a href="{{ route('eksekutif.ringkasan') }}" class="inline-flex items-center gap-1.5 text-xs font-bold font-sans tracking-widest uppercase text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Ringkasan
                    </a>
                </div>

                <header class="p-6 md:p-10 border-b-4 border-double border-slate-900 dark:border-slate-300 text-center">
                    <p class="text-xs font-bold tracking-[0.3em] text-slate-500 uppercase mb-2">
                        {{ $namaAplikasi ?? 'AYO' }} Analytics • Arsip Analisis
                    </p>
                    <h1 class="text-4xl md:text-5xl font-black font-serif text-slate-900 dark:text-white tracking-tight mb-2 uppercase">
                        Daftar Riwayat Analisis
                    </h1>
                    <p class="text-sm md:text-base text-slate-600 dark:text-slate-400 font-serif italic">
                        Kumpulan hasil analisis tematik bebas yang pernah dibuat.
                    </p>
                </header>

                <div class="p-6 md:p-10">
                    @if(session('sukses'))
                        <div class="mb-6 bg-emerald-50 border border-emerald-300 text-emerald-800 px-4 py-3 rounded-lg text-sm font-semibold">{{ session('sukses') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="mb-6 bg-red-50 border border-red-300 text-red-800 px-4 py-3 rounded-lg text-sm font-semibold">{{ session('error') }}</div>
                    @endif

                    {{-- FILTER (Searchable Tom Select) --}}
                    <form @submit.prevent="fetchTable()" class="mb-6 flex flex-col sm:flex-row gap-3 bg-slate-50 dark:bg-white/5 p-4 rounded-lg border border-slate-200 dark:border-white/10">
                        <div class="flex-1 w-full">
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cari Judul Tema</label>
                            {{-- KOSONGKAN <option> agar TomSelect yang isi --}}
                            <select id="filter-tema" x-ref="filterTema" class="w-full text-sm"></select>
                        </div>
                        <div class="flex-1 w-full">
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cari Pembuat</label>
                            {{-- KOSONGKAN <option> agar TomSelect yang isi --}}
                            <select id="filter-user" x-ref="filterUser" class="w-full text-sm"></select>
                        </div>
                        <div class="flex items-end gap-2">
                            <button type="button" @click="resetFilter" class="px-4 py-2 bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-lg hover:bg-slate-300 transition h-[42px]">Reset</button>
                        </div>
                    </form>

                    {{-- WADAH TABEL AJAX --}}
                    <div id="ajax-table-container" x-ref="tableContainer" @click="handlePaginationClick($event)" class="transition-opacity duration-300">
                        @include('operator.eksekutif._analisis-tematik-table')
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        .ts-wrapper .ts-control { min-height: 42px; border-radius: 0.5rem; border-color: #cbd5e1; }
        .dark .ts-wrapper .ts-control { border-color: rgba(255,255,255,0.1); background-color: #0F1115; color: #fff; }
    </style>
    @endpush

    @push('scripts')
    {{-- PENTING: Load TomSelect JS DULU sebelum Alpine --}}
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    
    <script>
        function tematikManager() {
            return {
                isFetching: false,
                tsTema: null,
                tsUser: null,
                
                init() {
                    this.$nextTick(() => {
                        if (typeof TomSelect === 'undefined') return;

                        if (this.$refs.filterTema) {
                            this.tsTema = new TomSelect(this.$refs.filterTema, {
                                create: false, 
                                placeholder: 'Ketik judul tema...', 
                                dropdownParent: 'body',
                                searchField: ['text'], 
                                onChange: () => this.fetchTable()
                            });
                        }
                        if (this.$refs.filterUser) {
                            this.tsUser = new TomSelect(this.$refs.filterUser, {
                                create: false, 
                                placeholder: 'Ketik nama pembuat...', 
                                dropdownParent: 'body',
                                searchField: ['text'], 
                                onChange: () => this.fetchTable()
                            });
                        }
                        
                        this.loadFilterOptions();
                    });
                },

                async loadFilterOptions() {
                    try {
                        const res = await fetch('{{ route('eksekutif.analisis-tematik.filter-options') }}');
                        const data = await res.json();
                        
                        // Jika API mengembalikan error debug, tampilkan di console
                        if (data.error_debug) console.error('API Error:', data.error_debug);

                        if (this.tsTema && data.temas) {
                            data.temas.forEach(t => this.tsTema.addOption({ value: t, text: t }));
                        }
                        if (this.tsUser && data.users) {
                            data.users.forEach(u => this.tsUser.addOption({ value: u.id, text: u.name }));
                        }
                    } catch (e) {
                        console.error('Gagal load filter options', e);
                    }
                },

                fetchTable(url = null) {
                    if (this.isFetching) return;
                    this.isFetching = true;
                    
                    let fetchUrl = null;
                    if (typeof url === 'string' && url.includes('page=')) {
                        fetchUrl = url;
                    } else {
                        const temaVal = this.tsTema ? this.tsTema.getValue() : '';
                        const userVal = this.tsUser ? this.tsUser.getValue() : '';
                        const params = new URLSearchParams();
                        if (temaVal) params.append('search_tema', temaVal);
                        if (userVal) params.append('search_user', userVal);
                        
                        // Ambil URL dasar dan bersihkan parameter lama
                        const baseUrl = window.location.href.split('?')[0];
                        fetchUrl = `${baseUrl}?${params.toString()}`;
                    }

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
                },

                resetFilter() {
                    if (this.tsTema) this.tsTema.clear();
                    if (this.tsUser) this.tsUser.clear();
                    this.fetchTable();
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>