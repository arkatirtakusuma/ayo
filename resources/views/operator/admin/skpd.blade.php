<x-layouts.operator title="Manajemen SKPD — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="skpd">
    
    {{-- Wrapper Alpine.js untuk Modal --}}
    <div x-data="{ 
            modalTambahOpen: {{ $errors->any() && !old('id') ? 'true' : 'false' }}, 
            modalImportOpen: false,
            modalEditOpen: {{ $errors->any() && old('id') ? 'true' : 'false' }},
            
            editUrlTemplate: '{{ route('operator.bappeda.skpd.update', ['id' => 'ID_PLACEHOLDER']) }}',
            
            editData: {
                id: '{{ old('id') }}',
                nama: '{{ old('nama') }}',
                singkatan: '{{ old('singkatan') }}'
            },
            openEditModal(skpd) {
                this.editData = skpd;
                this.modalEditOpen = true;
                this.$nextTick(() => { if(window.lucide) lucide.createIcons(); });
            }
        }" 
        x-init="if(modalTambahOpen || modalEditOpen) { $nextTick(() => { if(window.lucide) lucide.createIcons(); }) }">

        {{-- HEADER --}}
        <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen SKPD</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola daftar Satuan Kerja Perangkat Daerah.</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2">
                {{-- Tombol Export --}}
                <a href="{{ route('operator.bappeda.skpd.export') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 px-4 py-2 text-sm font-semibold transition border border-emerald-200 dark:border-emerald-500/30">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    Export
                </a>

                {{-- Tombol Import --}}
                <button @click="modalImportOpen = true" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                    <i data-lucide="upload" class="w-4 h-4"></i> Import
                </button>

                {{-- Tombol Tambah --}}
                <button @click="modalTambahOpen = true" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah SKPD
                </button>
            </div>
        </div>

        {{-- ALERTS --}}
        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- TABEL SKPD --}}
        <div x-data="skpdFilter()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden shadow-sm">
            <div class="p-4 border-b border-slate-200 dark:border-white/5 flex items-center justify-between">
                <div class="w-full md:w-80">
                    <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="" data-placeholder="Cari nama atau singkatan SKPD..." class="w-full">
                        <option value=""></option>
                        @foreach(\App\Models\Skpd::where('tenant_id', auth()->user()->tenant_id)->get() as $s)
                            <option value="{{ $s->nama }}">{{ $s->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse font-medium">Memuat...</div>
            </div>

            <div id="table-container" class="relative">
                @include('operator.admin._table-skpd', ['skpds' => $skpds])
            </div>
        </div>

        {{-- ==================== MODAL TAMBAH ==================== --}}
        <div x-show="modalTambahOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalTambahOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-lg flex flex-col max-h-[90vh]" @click.outside="modalTambahOpen = false">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center flex-shrink-0">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Tambah SKPD Baru</h3>
                        <button @click="modalTambahOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <form method="POST" action="{{ route('operator.bappeda.skpd.store') }}" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        <div class="p-6 overflow-y-auto space-y-4 flex-1">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap SKPD <span class="text-red-500">*</span></label>
                                <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Dinas Pekerjaan Umum..." class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Singkatan (Opsional)</label>
                                <input type="text" name="singkatan" value="{{ old('singkatan') }}" placeholder="Contoh: DPU" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                            </div>
                        </div>
                        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/5 flex justify-end gap-2 flex-shrink-0 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl">
                            <button type="button" @click="modalTambahOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-200 hover:bg-slate-300 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 rounded-lg transition">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition shadow-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== MODAL EDIT ==================== --}}
        <div x-show="modalEditOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalEditOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-lg flex flex-col max-h-[90vh]" @click.outside="modalEditOpen = false">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center flex-shrink-0">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit SKPD</h3>
                        <button @click="modalEditOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <form method="POST" :action="editUrlTemplate.replace('ID_PLACEHOLDER', editData.id)" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="id" :value="editData.id">
                        
                        <div class="p-6 overflow-y-auto space-y-4 flex-1">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap SKPD <span class="text-red-500">*</span></label>
                                <input type="text" name="nama" x-model="editData.nama" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Singkatan (Opsional)</label>
                                <input type="text" name="singkatan" x-model="editData.singkatan" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 outline-none">
                            </div>
                        </div>

                        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/5 flex justify-end gap-2 flex-shrink-0 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl">
                            <button type="button" @click="modalEditOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-200 hover:bg-slate-300 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 rounded-lg transition">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition shadow-sm">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== MODAL IMPORT ==================== --}}
        <div x-show="modalImportOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalImportOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-lg flex flex-col max-h-[90vh]" @click.outside="modalImportOpen = false">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center flex-shrink-0">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Import SKPD dari Excel</h3>
                        <button @click="modalImportOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <form method="POST" action="{{ route('operator.bappeda.skpd.import') }}" enctype="multipart/form-data" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        <div class="p-6 overflow-y-auto space-y-4 flex-1" x-data="{ fileName: '' }">
                            <div class="p-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 rounded-lg text-xs text-blue-800 dark:text-blue-300">
                                <strong>Format Excel:</strong><br>
                                Wajib ada kolom: <code>nama</code>.<br>
                                Opsional: <code>singkatan</code>.
                            </div>
                            <label for="file-excel-skpd" class="flex flex-col items-center justify-center w-full h-32 border-2 border-blue-300 dark:border-blue-500/50 border-dashed rounded-lg cursor-pointer bg-blue-50/50 dark:bg-blue-500/5 hover:bg-blue-100 dark:hover:bg-blue-500/10 transition">
                                <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                    <i data-lucide="file-spreadsheet" class="w-8 h-8 mb-3 text-blue-500"></i>
                                    <p class="mb-2 text-sm text-blue-800 dark:text-blue-300 font-semibold px-4 text-center truncate w-full" x-text="fileName ? fileName : 'Klik untuk pilih file Excel (.xlsx)'"></p>
                                </div>
                                <input id="file-excel-skpd" type="file" name="file_excel" required accept=".xlsx,.xls,.csv" class="hidden" x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                            </label>
                        </div>
                        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/5 flex justify-end gap-2 flex-shrink-0 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl">
                            <button type="button" @click="modalImportOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-200 hover:bg-slate-300 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 rounded-lg transition">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition shadow-sm">Mulai Import</button>
                        </div>
                    </form>
                </div>
            </div>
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
                        
                        // Agar Alpine.js mengenali DOM baru dari AJAX
                        if (window.Alpine) {
                            window.Alpine.initTree(document.getElementById('table-container'));
                        }
                    });
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>