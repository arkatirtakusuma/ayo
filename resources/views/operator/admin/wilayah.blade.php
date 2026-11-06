<x-layouts.operator title="Manajemen Wilayah — AYO" active-menu="wilayah">
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Wilayah</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola data {{ label_wilayah() }} dan {{ label_kelurahan() }} untuk tenant Anda.</p>
        </div>
        {{-- Tombol Export --}}
        <a href="{{ route('operator.bappeda.wilayah.export') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 px-4 py-2 text-sm font-semibold transition border border-emerald-200 dark:border-emerald-500/30">
            <i data-lucide="download" class="w-4 h-4"></i>
            Export Excel
        </a>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
    @endif

    <div class="grid md:grid-cols-2 gap-6 mb-8">
        {{-- Form Input Manual --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
            <h2 class="text-sm font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400 mb-4">Tambah Manual</h2>
            <form method="POST" action="{{ route('operator.bappeda.wilayah.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium mb-1">Level</label>
                    <select name="level" id="level" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2" onchange="toggleInduk()">
                        <option value="KECAMATAN">{{ label_wilayah() }}</option>
                        <option value="KELURAHAN">{{ label_kelurahan() }}</option>
                    </select>
                </div>
                <div id="indukWrapper" class="hidden">
                    <label class="block text-xs font-medium mb-1">Induk {{ label_wilayah() }}</label>
                    <select name="id_induk" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        <option value="">— Pilih {{ label_wilayah() }} —</option>
                        @foreach($kecamatan as $kec)
                            <option value="{{ $kec->id }}">{{ $kec->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Nama Wilayah</label>
                    <input type="text" name="nama" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>
                <button type="submit" class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition">Simpan Data</button>
            </form>
        </div>

        {{-- Form Import Excel --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6" x-data="{ fileName: '' }">
            <h2 class="text-sm font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 mb-4">Import Excel</h2>
            <form method="POST" action="{{ route('operator.bappeda.wilayah.import') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="file-excel" class="flex flex-col items-center justify-center w-full h-32 border-2 border-emerald-300 dark:border-emerald-500/50 border-dashed rounded-lg cursor-pointer bg-emerald-50/50 dark:bg-emerald-500/5 hover:bg-emerald-100 dark:hover:bg-emerald-500/10 transition">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <i data-lucide="file-spreadsheet" class="w-8 h-8 mb-3 text-emerald-500"></i>
                            <p class="mb-2 text-sm text-emerald-800 dark:text-emerald-300 font-semibold px-4 text-center truncate w-full" x-text="fileName ? fileName : 'Klik untuk pilih file Excel (.xlsx)'"></p>
                            <p class="text-[11px] text-emerald-600/70">Maks. 5MB (Format: level, nama, nama_'. {{ nama_wilayah_lower() }} .')</p>
                        </div>
                        <input id="file-excel" type="file" name="file_excel" required accept=".xlsx,.xls,.csv" class="hidden" x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                    </label>
                </div>
                <button type="submit" class="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2.5 transition">Mulai Import</button>
            </form>
        </div>
    </div>

    {{-- Tabel Data dengan Alpine.js untuk No-Refresh --}}
    <div x-data="wilayahFilter()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        
        {{-- Header Tabel & Filter --}}
        <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-wrap gap-3 items-center justify-between">
            <div class="flex flex-wrap gap-2 w-full md:w-auto items-center">
                
                {{-- Search Tom Select --}}
                <div class="w-full md:w-64">
                    <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="" data-placeholder="Cari nama wilayah..." class="w-full">
                        <option value=""></option>
                        @foreach($allWilayah as $aw)
                            <option value="{{ $aw->nama }}">{{ $aw->nama }} ({{ $aw->level === 'KECAMATAN' ? label_wilayah() : label_kelurahan() }})</option>
                        @endforeach
                    </select>
                </div>

                {{-- Filter Level Tom Select --}}
                <div class="w-full md:w-44">
                    <select x-model="level" x-on:change="fetchData" data-searchable-select data-allow-empty="true" data-placeholder="Semua Level" class="w-full">
                        <option value=""></option>
                        <option value="KECAMATAN">{{ label_wilayah() }}</option>
                        <option value="KELURAHAN">{{ label_kelurahan() }}</option>
                    </select>
                </div>

                {{-- Tombol Reset --}}
                <button type="button" x-show="search !== '' || level !== ''" x-on:click="resetFilter()" class="px-4 py-2 bg-slate-200 dark:bg-white/10 text-slate-700 dark:text-slate-300 text-sm rounded-lg hover:bg-slate-300 transition-colors h-[38px] flex items-center">
                    Reset
                </button>
            </div>
            
            {{-- Indikator Loading --}}
            <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse font-medium">Memuat data...</div>
        </div>

        {{-- Container Tabel (Diisi oleh AJAX) --}}
        <div id="table-container" class="relative">
            @include('operator.admin._table', ['wilayah' => $wilayah])
        </div>
    </div>

    @push('scripts')
    <script>
        function wilayahFilter() {
            return {
                search: @json($search),
                level: @json($levelFilter),
                isLoading: false,
                
                fetchData() {
                    this.isLoading = true;
                    
                    // Ambil data via AJAX
                    fetch(`{{ route('operator.bappeda.wilayah.index') }}?q=${this.search}&level=${this.level}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.text())
                    .then(html => {
                        // Ganti isi tabel dengan hasil baru
                        document.getElementById('table-container').innerHTML = html;
                        this.isLoading = false;
                        
                        // Re-render ikon Lucide yang baru dimuat
                        if(window.lucide) lucide.createIcons();
                    })
                    .catch(error => {
                        console.error('Error fetching data:', error);
                        this.isLoading = false;
                    });
                },

                resetFilter() {
                    this.search = '';
                    this.level = '';
                    
                    // Reset Tom Select UI secara manual
                    const selects = document.querySelectorAll('select[data-searchable-select]');
                    selects.forEach(el => {
                        if (el.tomselect) el.tomselect.clear();
                    });

                    this.fetchData();
                }
            }
        }

        function toggleInduk() {
            const level = document.getElementById('level').value;
            const wrapper = document.getElementById('indukWrapper');
            if (level === 'KELURAHAN') {
                wrapper.classList.remove('hidden');
            } else {
                wrapper.classList.add('hidden');
            }
        }
    </script>
    @endpush
</x-layouts.operator>