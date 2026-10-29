<x-layouts.operator title="Manajemen Kamus Usulan — AYO" active-menu="kamus">
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Kamus Usulan</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola daftar item usulan untuk tahun siklus {{ $tahun }}.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="document.getElementById('modalTambah').showModal()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Item
            </button>
        </div>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif

    <div x-data="kamusFilter()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-wrap gap-3 items-center justify-between">
            <div class="flex flex-wrap gap-2 w-full md:w-auto items-center">
                <div class="w-full md:w-64">
                    <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="false" data-placeholder="Cari nama item atau kode..." class="w-full">
                        <option value=""></option>
                        @foreach($items as $i)
                            <option value="{{ $i->nama_item }}">{{ $i->kode_ayo }} - {{ $i->nama_item }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full md:w-32">
                    <input type="number" x-model="tahun" x-on:change="fetchData" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2" placeholder="Tahun">
                </div>
            </div>
            <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse">Memuat...</div>
        </div>

        <div id="table-container">
            @include('operator.admin._table-kamus', ['items' => $items])
        </div>
    </div>

    {{-- Modal Tambah Item --}}
    <dialog id="modalTambah" class="modal backdrop:bg-black/50 w-full max-w-3xl bg-transparent" x-data="cascadingForm()">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl p-6 border border-slate-200 dark:border-white/10 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Tambah Item Kamus</h3>
                <button onclick="document.getElementById('modalTambah').close()" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            
            <form method="POST" action="{{ route('operator.bappeda.kamus.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="tahun_kamus" value="{{ $tahun }}">
                
                {{-- Hierarki SIPD --}}
                <div class="p-4 bg-slate-50 dark:bg-white/[0.02] rounded-xl border border-slate-200 dark:border-white/5 space-y-3">
                    <h4 class="text-xs font-bold uppercase text-slate-500">Hierarki SIPD</h4>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-medium mb-1">Bidang Urusan</label>
                            <select x-model="bidang" @change="fetchProgram" class="w-full text-xs rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5">
                                <option value="">Pilih Bidang...</option>
                                @foreach($bidangUrusans as $bu)
                                    <option value="{{ $bu->id }}">{{ $bu->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-medium mb-1">Program</label>
                            <select x-model="program" @change="fetchKegiatan" :disabled="!programs.length" class="w-full text-xs rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5">
                                <option value="">Pilih Program...</option>
                                <template x-for="p in programs" :key="p.id">
                                    <option :value="p.id" x-text="p.nama"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-medium mb-1">Kegiatan</label>
                            <select x-model="kegiatan" @change="fetchSub" :disabled="!kegiatans.length" class="w-full text-xs rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5">
                                <option value="">Pilih Kegiatan...</option>
                                <template x-for="k in kegiatans" :key="k.id">
                                    <option :value="k.id" x-text="k.nama"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-medium mb-1">Sub Kegiatan</label>
                            <select x-model="sub" @change="fetchKategori" :disabled="!subs.length" class="w-full text-xs rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5">
                                <option value="">Pilih Sub...</option>
                                <template x-for="s in subs" :key="s.id">
                                    <option :value="s.id" x-text="s.nama"></option>
                                </template>
                            </select>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-[10px] font-medium mb-1">Kategori Item <span class="text-red-500">*</span></label>
                            <select name="id_kategori_item" required x-model="kategori" :disabled="!kategoris.length" class="w-full text-xs rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5">
                                <option value="">Pilih Kategori...</option>
                                <template x-for="kat in kategoris" :key="kat.id">
                                    <option :value="kat.id" x-text="kat.nama_kategori"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Form Item --}}
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-xs font-medium mb-1">Nama Item / Usulan <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_item" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    
                    <div>
                        <label class="block text-xs font-medium mb-1">Satuan (Opsional)</label>
                        <input type="text" name="satuan" placeholder="Misal: Meter, Unit" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Kewenangan (Default)</label>
                        <select name="kewenangan" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                            <option value="">Belum diatur</option>
                            <option value="KELURAHAN">Kelurahan</option>
                            <option value="KECAMATAN">Kecamatan</option>
                            <option value="SKPD">SKPD</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Harga Min (Rp)</label>
                        <input type="number" name="harga_satuan_min" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Harga Max (Rp)</label>
                        <input type="number" name="harga_satuan_max" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>

                    <div class="col-span-2">
                        <label class="block text-xs font-medium mb-1">Definisi Operasional</label>
                        <textarea name="definisi_operasional" rows="2" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2"></textarea>
                    </div>
                </div>

                <div class="flex justify-end pt-4 gap-2">
                    <button type="button" onclick="document.getElementById('modalTambah').close()" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                    <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan Item</button>
                </div>
            </form>
        </div>
    </dialog>

    @push('scripts')
    <script>
        function kamusFilter() {
            return {
                search: @json($search),
                tahun: @json($tahun),
                isLoading: false,
                fetchData() {
                    this.isLoading = true;
                    fetch(`{{ route('operator.bappeda.kamus.index') }}?q=${this.search}&tahun=${this.tahun}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => res.text())
                    .then(html => {
                        document.getElementById('table-container').innerHTML = html;
                        this.isLoading = false;
                        if(window.lucide) lucide.createIcons();
                    });
                }
            }
        }

        function cascadingForm() {
            return {
                bidang: '', programs: [], program: '',
                kegiatans: [], kegiatan: '',
                subs: [], sub: '',
                kategoris: [], kategori: '',

                fetchProgram() {
                    this.programs = []; this.program = ''; this.kegiatans = []; this.subs = []; this.kategoris = [];
                    if(!this.bidang) return;
                    fetch(`/api/sipd/program/${this.bidang}`).then(r=>r.json()).then(d => this.programs = d);
                },
                fetchKegiatan() {
                    this.kegiatans = []; this.kegiatan = ''; this.subs = []; this.kategoris = [];
                    if(!this.program) return;
                    fetch(`/api/sipd/kegiatan/${this.program}`).then(r=>r.json()).then(d => this.kegiatans = d);
                },
                fetchSub() {
                    this.subs = []; this.sub = ''; this.kategoris = [];
                    if(!this.kegiatan) return;
                    fetch(`/api/sipd/sub-kegiatan/${this.kegiatan}`).then(r=>r.json()).then(d => this.subs = d);
                },
                fetchKategori() {
                    this.kategoris = []; this.kategori = '';
                    if(!this.sub) return;
                    fetch(`/api/sipd/kategori/${this.sub}`).then(r=>r.json()).then(d => this.kategoris = d);
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>