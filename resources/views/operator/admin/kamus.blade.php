<x-layouts.operator title="Manajemen Kamus Usulan — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="kamus">
    {{-- Jika ada error validasi, otomatis buka modal saat halaman dimuat --}}
    <div x-data="{ 
        modalOpen: {{ $errors->any() ? 'true' : 'false' }},
        tahunForm: {{ (int) old('tahun_kamus', $tahun) }},
        kewenangan: '{{ old('kewenangan', '') }}',
        isEmbedding: false
    }">
        <div class="mb-6 flex items-start justify-between flex-wrap gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Kamus Usulan</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Kelola daftar item usulan untuk tahun siklus <strong>{{ $tahun }}</strong>.
                </p>
            </div>
            <div class="flex flex-wrap gap-2 items-center">
                {{-- Year Selector (v17.0) --}}
                <div class="flex items-center gap-1.5">
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400">Tahun:</label>
                    <select onchange="(() => { const u = new URL(window.location.href); u.searchParams.set('tahun', this.value); window.location.href = u.toString(); })()"
                            class="rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-[#16171C] text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500">
                        @foreach ($tahunTersedia as $t)
                            <option value="{{ $t->tahun }}" {{ $t->tahun == $tahun ? 'selected' : '' }}>
                                {{ $t->tahun }}
                                @if ($t->status === \App\Enums\StatusKamusTahun::DRAFT)
                                    (Draft)
                                @elseif ($t->status === \App\Enums\StatusKamusTahun::CLOSED)
                                    (Ditutup)
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Generate AI (selalu tampil) --}}
                <form method="POST" action="{{ route('operator.bappeda.kamus.embed') }}" 
                      x-on:submit="if(!confirm('Proses ini akan memakan waktu beberapa menit. Lanjutkan?')) { $event.preventDefault(); } else { isEmbedding = true; }">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <!-- Tambahkan reembed untuk paksa baca ulang semua item agar keyword masuk -->
                    <input type="hidden" name="reembed" value="1">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 text-sm font-semibold transition">
                        <i data-lucide="cpu" class="w-4 h-4"></i> Generate AI
                    </button>
                </form>

                {{-- Export (selalu tampil, read-only) --}}
                <a href="{{ route('operator.bappeda.kamus.export', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-200 px-4 py-2 text-sm font-semibold transition border border-emerald-200 dark:border-emerald-500/30">
                    <i data-lucide="download" class="w-4 h-4"></i> Export
                </a>

                {{-- Import + Tambah (hanya jika tahun belum ditutup) --}}
                @if (! $isReadonly)
                    <button type="button" onclick="document.getElementById('modalImport').showModal()" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold transition">
                        <i data-lucide="upload" class="w-4 h-4"></i> Import
                    </button>
                    <button type="button" @click="modalOpen = true" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition">
                        <i data-lucide="plus" class="w-4 h-4"></i> Tambah Item
                    </button>
                @endif
            </div>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        {{-- Tambahan untuk info --}}
        @if (session('info'))
            <x-alert type="info" class="mb-4" title="Informasi">{{ session('info') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- Banner Readonly (v17.0) --}}
        @if ($isReadonly)
            <div class="mb-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-3 flex items-start gap-2">
                <i data-lucide="lock" class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                <div class="flex-1">
                    <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Tahun {{ $tahun }} Sudah Ditutup</p>
                    <p class="text-xs text-amber-700 dark:text-amber-400 mt-0.5">
                        Item kamus hanya bisa dilihat. Untuk menambah atau mengubah item,
                        ganti ke tahun yang masih <strong>DRAFT</strong> atau <strong>OPEN</strong> melalui dropdown tahun di atas.
                    </p>
                </div>
            </div>
        @endif

        {{-- MENAMPILKAN ERROR VALIDASI --}}
        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-xl text-sm text-red-800 dark:text-red-400">
                <div class="font-bold mb-1">Terdapat kesalahan pada isian Anda:</div>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Statistik --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            {{-- Card 1: Total Item --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="book" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total_item'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Item Kamus</div>
                </div>
            </div>

            {{-- Card 2: Item Terpakai --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="trending-up" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total_terpakai'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Item Terpakai (Tahun {{ $tahun }})</div>
                </div>
            </div>

            {{-- Card 3: Status AI Embedding --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="cpu" class="w-4 h-4 text-indigo-500"></i>
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Status AI</span>
                </div>
                @if($stats['ai_last_updated'])
                    <div class="text-sm font-bold text-slate-900 dark:text-white">
                        {{ \Carbon\Carbon::parse($stats['ai_last_updated'])->diffForHumans() }}
                    </div>
                    <div class="text-[10px] text-slate-500 mt-0.5">
                        {{ \Carbon\Carbon::parse($stats['ai_last_updated'])->format('d M Y, H:i') }} WIB
                    </div>
                @else
                    <div class="text-sm font-bold text-red-500">Belum pernah di-embed</div>
                @endif
            </div>

            {{-- Card 4: Kesiapan AI (Berhasil vs Gagal) --}}
            <div class="bg-white dark:bg-[#16171C] border {{ $stats['ai_missing'] > 0 ? 'border-amber-300 dark:border-amber-500/50 bg-amber-50/30 dark:bg-amber-500/10' : 'border-slate-200 dark:border-white/5' }} rounded-xl p-5 flex flex-col justify-center">
                <div class="flex items-center gap-2 mb-1">
                    <i data-lucide="{{ $stats['ai_missing'] > 0 ? 'alert-triangle' : 'check-circle' }}" class="w-4 h-4 {{ $stats['ai_missing'] > 0 ? 'text-amber-500' : 'text-emerald-500' }}"></i>
                    <span class="text-xs font-bold {{ $stats['ai_missing'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400' }}">Kesiapan AI</span>
                </div>
                <div class="flex items-baseline gap-1">
                    <div class="text-xl font-bold {{ $stats['ai_missing'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400' }}">{{ $stats['ai_embedded'] }}</div>
                    <div class="text-xs font-medium text-slate-500">/ {{ $stats['total_item'] }} selesai</div>
                </div>
                @if($stats['ai_missing'] > 0)
                    <div class="text-[10px] font-bold text-amber-600 dark:text-amber-500 mt-1">
                        {{ $stats['ai_missing'] }} item belum di-embed. Klik "Generate AI".
                    </div>
                @else
                    <div class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-1">
                        Semua item sudah siap untuk AI.
                    </div>
                @endif
            </div>
        </div>

        {{-- Filter --}}
        <div x-data="kamusFilter()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
            <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3 flex-1">
                    {{-- 1. Pencarian Item (Dropdown Searchable) --}}
                    <div class="flex-1 min-w-[200px] max-w-sm">
                        <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="true" data-placeholder="Cari nama atau kode item..." class="w-full">
                            <option value=""></option>
                            @foreach($allItems as $item)
                                <option value="{{ $item->kode }}">{{ $item->kode }} - {{ $item->nama_item }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-72 shrink-0">
                        <select x-model="kategori" x-on:change="fetchData" data-searchable-select data-allow-empty="true" data-placeholder="Semua Kategori" class="w-full">
                            <option value=""></option>
                            @foreach($kategoris as $kat)
                                <option value="{{ $kat->id }}">{{ $kat->kode_kategori }} - {{ $kat->nama_kategori }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Year input dihapus: sudah ada selector di header --}}
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse font-medium">Memuat...</div>
                    <button type="button" x-show="search !== '' || kategori !== ''" x-on:click="resetFilter()" 
                            class="text-xs font-semibold text-slate-500 hover:text-primary-600 bg-slate-100 hover:bg-primary-50 dark:bg-white/5 dark:hover:bg-primary-500/20 px-4 py-2 rounded-lg transition">
                        Reset Filter
                    </button>
                </div>
            </div>

            <div id="table-container">
                @include('operator.admin._table-kamus', ['items' => $items, 'isReadonly' => $isReadonly])
            </div>
        </div>

        {{-- MODAL TAMBAH ITEM (ALPINE) --}}
        @if (! $isReadonly)
        <div x-show="modalOpen" class="relative z-50" style="display: none;" 
             x-init="$watch('modalOpen', value => { 
                 if(value) { 
                     setTimeout(() => { 
                         // 1. Inisialisasi Tom Select
                         ['kategori-modal', 'skpd-modal'].forEach(id => {
                             let el = document.getElementById(id); 
                             if(el && !el.tomselect) { 
                                 new TomSelect(el, { placeholder: 'Cari...', allowEmptyOption: false }); 
                             } 
                         });
                         
                         // 2. Inisialisasi Quill Editor
                         if (!window.quillDefinisi) {
                             window.quillDefinisi = new Quill('#editor_definisi', {
                                 theme: 'snow',
                                 modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
                             });
                         }
                         if (!window.quillSyarat) {
                             window.quillSyarat = new Quill('#editor_syarat', {
                                 theme: 'snow',
                                 modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
                             });
                         }
                     }, 150); 
                 } 
             })">
            <div x-show="modalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-3xl max-h-[90vh] overflow-y-auto relative" @click.outside="modalOpen = false">
                    <div class="sticky top-0 bg-white dark:bg-[#16171C] px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center z-10">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Tambah Item Baru di Kamus</h3>
                        <button @click="modalOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    
                    <form id="formTambahKamus" method="POST" action="{{ route('operator.bappeda.kamus.store') }}" class="p-6 space-y-4">
                        @csrf
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- Tahun Kamus (v17.0: dropdown, bukan hidden) --}}
                            <div>
                                <label class="block text-xs font-medium mb-1">Tahun Kamus <span class="text-red-500">*</span></label>
                                <select name="tahun_kamus" required
                                        x-model="tahunForm"
                                        x-on:change="window.refreshKategoriForYear($event.target.value)"
                                        class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                                    @foreach ($tahunTersedia as $t)
                                        @if ($t->status !== \App\Enums\StatusKamusTahun::CLOSED)
                                            <option value="{{ $t->tahun }}" {{ (int) old('tahun_kamus', $tahun) === $t->tahun ? 'selected' : '' }}>
                                                {{ $t->tahun }}
                                                @if ($t->status === \App\Enums\StatusKamusTahun::DRAFT)
                                                    (Draft)
                                                @endif
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                <p class="text-[10px] text-slate-500 mt-1">Hanya tahun DRAFT/OPEN yang bisa dipilih.</p>
                            </div>

                            {{-- Kategori --}}
                            <div>
                                <label class="block text-xs font-medium mb-1">Kategori Item <span class="text-red-500">*</span></label>
                                <select id="kategori-modal" name="id_kategori_item" required class="w-full">
                                    <option value=""></option>
                                    @foreach($kategorisEditable->groupBy('tahun_kamus') as $t => $kats)
                                        <optgroup label="Tahun {{ $t }}">
                                            @foreach($kats as $kat)
                                                <option value="{{ $kat->id }}" {{ old('id_kategori_item') == $kat->id ? 'selected' : '' }}>
                                                    {{ $kat->kode_kategori }} - {{ $kat->nama_kategori }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <p class="text-[10px] text-slate-500 mt-1">Kategori dikelompokkan per tahun. Pastikan sesuai dengan tahun di atas.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-medium mb-1">Kode Item (Opsional)</label>
                                <input type="text" name="kode" value="{{ old('kode') }}" placeholder="Kosongkan untuk otomatis (01.01)" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                            </div>
                            
                            <div>
                                <label class="block text-xs font-medium mb-1">Kewenangan</label>
                                <select name="kewenangan" x-model="kewenangan" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                                    <option value="">Belum diatur</option>
                                    <option value="KELURAHAN">Kelurahan</option>
                                    <option value="KECAMATAN">Kecamatan</option>
                                    <option value="SKPD">SKPD</option>
                                </select>
                            </div>

                            {{-- DROPDOWN SKPD (Muncul HANYA jika kewenangan = SKPD) --}}
                            <div class="md:col-span-2" x-show="kewenangan === 'SKPD'" x-transition style="display: none;">
                                <label class="block text-xs font-medium mb-1">SKPD Pengampu <span class="text-red-500">*</span></label>
                                <select id="skpd-modal" name="id_skpd_pelaksana" class="w-full">
                                    <option value=""></option>
                                    @foreach($allSkpd as $skpd)
                                        <option value="{{ $skpd->id }}" {{ old('id_skpd_pelaksana') == $skpd->id ? 'selected' : '' }}>{{ $skpd->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium mb-1">Nama Item / Usulan <span class="text-red-500">*</span></label>
                                <input type="text" name="nama_item" value="{{ old('nama_item') }}" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-bold text-slate-700 mb-1">Keywords (Opsional)</label>
                                <!-- Input untuk Tom Select (TIDAK punya name) -->
                                <input type="text" id="add-keywords" value="{{ old('keywords') }}">
                                <!-- Input Hidden (Yang dikirim ke Laravel) -->
                                <input type="hidden" name="keywords" id="add-hidden-keywords" value="{{ old('keywords') }}">
                                <p class="text-xs text-slate-500 mt-1">Ketik keyword lalu tekan Enter atau Koma (misal: gorong-gorong, selokan).</p>
                            </div>
                            
                            <div class="md:col-span-2 mb-4">
                                <label class="block text-xs font-medium mb-2">Definisi Operasional</label>
                                <input type="hidden" name="definisi_operasional" id="input_definisi">
                                <div id="editor_definisi"></div>
                            </div>

                            <div class="md:col-span-2 mb-4">
                                <label class="block text-xs font-medium mb-2">Syarat & Ketentuan</label>
                                <input type="hidden" name="syarat_ketentuan" id="input_syarat">
                                <div id="editor_syarat"></div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium mb-1">Satuan (Opsional)</label>
                                <input type="text" name="satuan" value="{{ old('satuan') }}" placeholder="Misal: Meter, Unit" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                            </div>
                            
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-medium mb-1">Harga Min (Rp)</label>
                                    <input type="number" name="harga_satuan_min" value="{{ old('harga_satuan_min') }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium mb-1">Harga Max (Rp)</label>
                                    <input type="number" name="harga_satuan_max" value="{{ old('harga_satuan_max') }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium mb-1">Harga Satuan Teks (Alternatif)</label>
                                <textarea name="harga_satuan_teks" rows="2" placeholder="Misal: Sesuai HPS atau Rp 1.500.000 / m2" 
                                          class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">{{ old('harga_satuan_teks') }}</textarea>
                                <p class="text-[10px] text-slate-500 mt-1">Isi ini jika harga tidak berupa angka murni.</p>
                            </div>
                        </div>

                        <div class="flex justify-end pt-4 gap-2">
                            <button type="button" @click="modalOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan Item</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        {{-- Modal Import --}}
        @if (! $isReadonly)
        <dialog id="modalImport" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 w-[95%] max-w-lg bg-transparent backdrop:bg-black/50">
            <div class="bg-white dark:bg-[#16171C] rounded-2xl p-6 border border-slate-200 dark:border-white/10 shadow-2xl" x-data="{ fileName: '' }">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-4">Import Kamus dari Excel</h3>
                <form method="POST" action="{{ route('operator.bappeda.kamus.import-preview') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="tahun_kamus" value="{{ $tahun }}">
                    <div class="p-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 rounded-lg text-xs text-blue-800 dark:text-blue-300">
                        <strong>Format Excel:</strong><br>
                        Wajib ada kolom: <code>nama_item</code>, <code>nama_kategori</code>, <code>kewenangan</code>.<br>
                        Opsional: <code>kode</code> (kosongkan untuk otomatis), <code>definisi_operasional</code>, <code>satuan</code>, <code>harga_satuan_teks</code>.
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Import akan menambahkan item ke tahun <strong>{{ $tahun }}</strong>.
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Setelah upload, Anda akan melihat preview item dan warning sebelum commit.
                    </p>
                    <label for="file-excel-kamus" class="flex flex-col items-center justify-center w-full h-32 border-2 border-blue-300 dark:border-blue-500/50 border-dashed rounded-lg cursor-pointer bg-blue-50/50 hover:bg-blue-100 transition">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <i data-lucide="file-spreadsheet" class="w-8 h-8 mb-3 text-blue-500"></i>
                            <p class="mb-2 text-sm text-blue-800 dark:text-blue-300 font-semibold px-4 text-center truncate w-full" x-text="fileName ? fileName : 'Klik untuk pilih file Excel (.xlsx)'"></p>
                        </div>
                        <input id="file-excel-kamus" type="file" name="file_excel" required accept=".xlsx,.xls,.csv" class="hidden" x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                    </label>
                    <div class="flex justify-end pt-4 gap-2">
                        <button type="button" onclick="document.getElementById('modalImport').close()" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                        <button type="submit" class="px-6 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Mulai Import</button>
                    </div>
                </form>
            </div>
        </dialog>
        @endif

        {{-- ✅ LOADING OVERLAY UNTUK GENERATE AI --}}
        <style>
            @keyframes spin-custom {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        </style>

        <div x-show="isEmbedding" x-cloak 
             style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 9999999; background-color: rgba(15, 23, 42, 0.85); backdrop-filter: blur(5px);">
            
            {{-- Box Putih di Tengah Layar --}}
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);" 
                 class="bg-white dark:bg-[#16171C] p-8 rounded-2xl shadow-2xl flex flex-col items-center w-[90%] max-w-md text-center border border-slate-200 dark:border-white/10">
                
                {{-- Spinner CSS Murni (Pasti Berputar) --}}
                <div style="width: 56px; height: 56px; border: 5px solid #E2E8F0; border-top: 5px solid #2563EB; border-radius: 50%; animation: spin-custom 1s linear infinite; margin-bottom: 24px;"></div>
                
                <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-2">Sedang Memproses AI...</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 mb-5 leading-relaxed">
                    Sistem sedang membuat vektor <i>embedding</i> untuk seluruh item kamus menggunakan Gemini AI.
                </p>
                
                <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-lg p-3 text-xs text-amber-700 dark:text-amber-400 w-full">
                    <strong class="block mb-1">⚠️ Jangan Tutup Halaman Ini</strong>
                    Proses ini mungkin memakan waktu 1-2 menit tergantung jumlah item dan koneksi internet.
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // ===== v17.0: Kategori per tahun (untuk filtering Tom Select) =====
        window.__kategorisByTahun = @json(
            $kategorisEditable->groupBy('tahun_kamus')->map(fn ($ks) => 
                $ks->map(fn ($k) => [
                    'value' => (string) $k->id,
                    'text'  => $k->kode_kategori . ' - ' . $k->nama_kategori,
                ])->values()->all()
            )->all()
        );

        window.refreshKategoriForYear = function (tahun) {
            const sel = document.getElementById('kategori-modal');
            if (!sel || !sel.tomselect) return;
            sel.tomselect.clearOptions();
            sel.tomselect.clear();
            const opts = window.__kategorisByTahun[tahun] || window.__kategorisByTahun[String(tahun)] || [];
            opts.forEach(o => sel.tomselect.addOption(o));
            sel.tomselect.refreshOptions();
        };

        // ===== Filter & AJAX =====
        function kamusFilter() {
            return {
                search: @json($search),
                kategori: @json($kategoriFilter ?? ''),
                isLoading: false,

                fetchData() {
                    this.isLoading = true;
                    fetch(`{{ route('operator.bappeda.kamus.index') }}?q=${this.search}&tahun={{ $tahun }}&kategori=${this.kategori}`, {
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
                    const selects = document.querySelectorAll('select[data-searchable-select]');
                    selects.forEach(el => {
                        if (el.tomselect) el.tomselect.clear();
                    });
                    this.fetchData();
                }
            }
        }

        // ===== Quill sync =====
        let quillDefinisi, quillSyarat;

        document.addEventListener('DOMContentLoaded', function () {
            const formTambah = document.getElementById('formTambahKamus');
            if (formTambah) {
                formTambah.addEventListener('submit', function () {
                    if (window.quillDefinisi && window.quillSyarat) {
                        document.getElementById('input_definisi').value = window.quillDefinisi.root.innerHTML;
                        document.getElementById('input_syarat').value = window.quillSyarat.root.innerHTML;
                    }
                });
            }
        });

        // Tambahkan di dalam DOMContentLoaded atau script yang menangani modal
        document.addEventListener('DOMContentLoaded', function() {
            // Cek apakah elemen ada
            const elKeywords = document.getElementById('add-keywords');
            
            if (elKeywords) {
                new TomSelect('#add-keywords', {
                    create: true,         // Izinkan user membuat tag baru
                    createOnBlur: true,   // Simpan tag jika user klik di luar box
                    persist: false,       // Jangan simpan opsi baru di dropdown secara permanen
                    delimiter: ',',       // Pisahkan dengan koma
                    placeholder: 'Ketik keyword lalu Enter...',
                    dropdownParent: 'body', // Mencegah dropdown terpotong di dalam modal
                    onChange: function(values) {
                        // Gabungkan array values menjadi string dipisah koma
                        document.getElementById('add-hidden-keywords').value = values.join(', ');
                    }
                });
            }
        });
    </script>
    @endpush
</x-layouts.operator>