<x-layouts.operator title="Manajemen SKPD — AYO" active-menu="skpd">
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen SKPD</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola daftar Satuan Kerja Perangkat Daerah.</p>
        </div>
        {{-- Tombol Export --}}
        <a href="{{ route('operator.bappeda.skpd.export') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 px-4 py-2 text-sm font-semibold transition border border-emerald-200 dark:border-emerald-500/30">
            <i data-lucide="download" class="w-4 h-4"></i>
            Export Excel
        </a>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif

    {{-- Form Input SKPD --}}
    <div class="grid md:grid-cols-2 gap-6 mb-8">
        {{-- Form Input Manual --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
            <h2 class="text-sm font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400 mb-4">Tambah Manual</h2>
            <form method="POST" action="{{ route('operator.bappeda.skpd.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap SKPD</label>
                    <input type="text" name="nama" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Singkatan (Opsional)</label>
                    <input type="text" name="singkatan" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500">
                </div>
                <button type="submit" class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition">Simpan Data</button>
            </form>
        </div>

        {{-- Form Import Excel --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6" x-data="{ fileName: '' }">
            <h2 class="text-sm font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 mb-4">Import Excel</h2>
            <form method="POST" action="{{ route('operator.bappeda.skpd.import') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="file-excel-skpd" class="flex flex-col items-center justify-center w-full h-32 border-2 border-emerald-300 dark:border-emerald-500/50 border-dashed rounded-lg cursor-pointer bg-emerald-50/50 dark:bg-emerald-500/5 hover:bg-emerald-100 dark:hover:bg-emerald-500/10 transition">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <i data-lucide="file-spreadsheet" class="w-8 h-8 mb-3 text-emerald-500"></i>
                            <p class="mb-2 text-sm text-emerald-800 dark:text-emerald-300 font-semibold px-4 text-center truncate w-full" x-text="fileName ? fileName : 'Klik untuk pilih file Excel (.xlsx)'"></p>
                            <p class="text-[11px] text-emerald-600/70">Kolom: nama, singkatan</p>
                        </div>
                        <input id="file-excel-skpd" type="file" name="file_excel" required accept=".xlsx,.xls,.csv" class="hidden" x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                    </label>
                </div>
                <button type="submit" class="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2.5 transition">Mulai Import</button>
            </form>
        </div>
    </div>

    {{-- Tabel SKPD (Alpine AJAX) --}}
    <div x-data="skpdFilter()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-white/5 flex items-center justify-between">
            <div class="w-full md:w-100">
                <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="" data-placeholder="Cari SKPD..." class="w-full">
                    <option value=""></option>
                    @foreach(\App\Models\Skpd::where('tenant_id', 1)->get() as $s)
                        <option value="{{ $s->nama }}">{{ $s->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse">Memuat...</div>
        </div>

        <div id="table-container">
            @include('operator.admin._table-skpd', ['skpds' => $skpds])
        </div>
    </div>

    @push('scripts')
    <script>
        function skpdFilter() {
            return {
                search: @json($search),
                isLoading: false,
                fetchData() {
                    this.isLoading = true;
                    fetch(`{{ route('operator.bappeda.skpd.index') }}?q=${this.search}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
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