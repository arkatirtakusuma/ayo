<x-layouts.operator title="Manajemen Kategori — AYO" active-menu="kategori">
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Kategori</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola pengelompokan Kamus Usulan untuk tahun {{ $tahun }}.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            {{-- Tombol Export --}}
            <a href="{{ route('operator.bappeda.kategori.export', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-200 px-4 py-2 text-sm font-semibold transition border border-emerald-200 dark:border-emerald-500/30">
                <i data-lucide="download" class="w-4 h-4"></i> Export
            </a>
            
            {{-- Tombol Import --}}
            <button type="button" onclick="document.getElementById('modalImport').showModal()" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold transition">
                <i data-lucide="upload" class="w-4 h-4"></i> Import
            </button>

            <button type="button" onclick="document.getElementById('modalTambah').showModal()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Kategori
            </button>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="tags" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total_kategori'] }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Kategori</div>
            </div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="book-open" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total_item'] }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Item Kamus</div>
            </div>
        </div>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
    @endif

    <div x-data="kategoriFilter()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-white/5 flex items-center justify-between">
            <div class="w-full md:w-64">
                <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="" data-placeholder="Cari nama kategori..." class="w-full">
                    <option value=""></option>
                    @foreach($kategoris as $k)
                        <option value="{{ $k->nama_kategori }}">{{ $k->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse">Memuat...</div>
        </div>

        <div id="table-container">
            @include('operator.admin._table-kategori', ['kategoris' => $kategoris])
        </div>
    </div>

    {{-- Modal Tambah --}}
    <dialog id="modalTambah" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 w-[95%] max-w-lg bg-transparent backdrop:bg-black/50">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl p-6 border border-slate-200 dark:border-white/10 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-4">Tambah Kategori Baru</h3>
            
            <form method="POST" action="{{ route('operator.bappeda.kategori.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="tahun_kamus" value="{{ $tahun }}">
                
                {{-- Tambahkan Input Kode Kategori --}}
                <div>
                    <label class="block text-xs font-medium mb-1">Kode Kategori (Opsional)</label>
                    <input type="text" name="kode_kategori" placeholder="Misal: 01 (Kosongkan untuk otomatis)" 
                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1">Nama Kategori <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_kategori" required placeholder="Misal: Infrastruktur Jalan" 
                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                </div>

                <div class="flex justify-end pt-4 gap-2">
                    <button type="button" onclick="document.getElementById('modalTambah').close()" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                    <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Modal Import Excel --}}
    <dialog id="modalImport" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 w-[95%] max-w-lg bg-transparent backdrop:bg-black/50">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl p-6 border border-slate-200 dark:border-white/10 shadow-2xl" x-data="{ fileName: '' }">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-4">Import Kategori dari Excel</h3>
            <form method="POST" action="{{ route('operator.bappeda.kategori.import') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="tahun_kamus" value="{{ $tahun }}">
                
                <div class="p-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 rounded-lg text-xs text-blue-800 dark:text-blue-300">
                    <strong>Format Excel:</strong><br>
                    Wajib ada kolom: <code>nama_kategori</code>.<br>
                    Opsional: <code>kode_kategori</code> (kosongkan jika ingin data baru), <code>aktif</code> (isi 1 atau 0).
                </div>

                <label for="file-excel-kategori" class="flex flex-col items-center justify-center w-full h-32 border-2 border-blue-300 dark:border-blue-500/50 border-dashed rounded-lg cursor-pointer bg-blue-50/50 hover:bg-blue-100 dark:hover:bg-blue-500/10 transition">
                    <div class="flex flex-col items-center justify-center pt-5 pb-6">
                        <i data-lucide="file-spreadsheet" class="w-8 h-8 mb-3 text-blue-500"></i>
                        <p class="mb-2 text-sm text-blue-800 dark:text-blue-300 font-semibold px-4 text-center truncate w-full" x-text="fileName ? fileName : 'Klik untuk pilih file Excel (.xlsx)'"></p>
                    </div>
                    <input id="file-excel-kategori" type="file" name="file_excel" required accept=".xlsx,.xls,.csv" class="hidden" x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                </label>
                
                <div class="flex justify-end pt-4 gap-2">
                    <button type="button" onclick="document.getElementById('modalImport').close()" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                    <button type="submit" class="px-6 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Mulai Import</button>
                </div>
            </form>
        </div>
    </dialog>

    @push('scripts')
    <script>
        function kategoriFilter() {
            return {
                search: @json($search),
                isLoading: false,
                fetchData() {
                    this.isLoading = true;
                    fetch(`{{ route('operator.bappeda.kategori.index') }}?q=${this.search}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => res.text())
                    .then(html => {
                        document.getElementById('table-container').innerHTML = html;
                        this.isLoading = false;
                        if(window.lucide) lucide.createIcons();
                    });
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>