<x-layouts.operator title="Manajemen Nomenklatur SIPD — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="nomenklatur">
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Nomenklatur (SIPD)</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pilih dan input manual nomenklatur yang hanya relevan untuk kewenangan {{ label_wilayah() }}/{{ label_kelurahan() }}.</p>
        </div>
        <button type="button" onclick="document.getElementById('modalTambahBidang').showModal()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Bidang Urusan
        </button>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
    @endif

    <div class="space-y-4">
        @foreach($bidangs as $bu)
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden" x-data="{ open: false }">
                {{-- Bidang Urusan --}}
                <div class="p-4 flex items-center justify-between bg-slate-50 dark:bg-white/[0.02] cursor-pointer" @click="open = !open">
                    <div class="flex items-center gap-3">
                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 transition-transform" :class="open ? 'rotate-90' : ''"></i>
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $bu->nama }}</div>
                            <div class="text-[10px] text-slate-500">Bidang Urusan</div>
                        </div>
                    </div>
                    <button onclick="event.stopPropagation(); openAddModal('PROGRAM', {{ $bu->id }}, '{{ $bu->nama }}')" class="text-xs font-semibold text-primary-600 hover:bg-primary-50 px-2 py-1 rounded">+ Program</button>
                </div>

                {{-- Program --}}
                <div x-show="open" class="border-t border-slate-100 dark:border-white/5 divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($bu->program as $prog)
                        <div class="pl-8" x-data="{ openProg: false }">
                            <div class="p-3 flex items-center justify-between hover:bg-slate-50 dark:hover:bg-white/[0.02] cursor-pointer" @click="openProg = !openProg">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="corner-down-right" class="w-3 h-3 text-slate-400"></i>
                                    <div class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $prog->nama }}</div>
                                </div>
                                <button onclick="event.stopPropagation(); openAddModal('KEGIATAN', {{ $prog->id }}, '{{ $prog->nama }}')" class="text-[10px] font-semibold text-primary-600 hover:bg-primary-50 px-2 py-1 rounded">+ Kegiatan</button>
                            </div>
                            
                            {{-- Kegiatan --}}
                            <div x-show="openProg" class="pl-6 border-l-2 border-slate-100 dark:border-white/5 ml-4 space-y-1 pb-2">
                                @foreach($prog->kegiatan as $keg)
                                    <div x-data="{ openKeg: false }">
                                        <div class="p-2 flex items-center justify-between hover:bg-slate-50 cursor-pointer" @click="openKeg = !openKeg">
                                            <div class="text-[11px] text-slate-600 dark:text-slate-400">{{ $keg->nama }}</div>
                                            <button onclick="event.stopPropagation(); openAddModal('SUBKEGIATAN', {{ $keg->id }}, '{{ $keg->nama }}')" class="text-[9px] font-semibold text-emerald-600 hover:bg-emerald-50 px-1.5 py-0.5 rounded">+ Sub</button>
                                        </div>
                                        
                                        {{-- Sub Kegiatan --}}
                                        <div x-show="openKeg" class="pl-4 border-l border-slate-100 dark:border-white/5 ml-2 space-y-1">
                                            @foreach($keg->subKegiatan as $sub)
                                                <div class="flex items-center justify-between py-1">
                                                    <div class="text-[10px] text-slate-500">{{ $sub->nama }}</div>
                                                    <button onclick="openAddModal('KATEGORI', {{ $sub->id }}, '{{ $sub->nama }}')" class="text-[9px] font-semibold text-amber-600 hover:bg-amber-50 px-1.5 py-0.5 rounded">+ Kategori</button>
                                                </div>
                                                {{-- Kategori --}}
                                                @foreach($sub->kategori as $kat)
                                                    <div class="pl-4 text-[10px] text-slate-400 flex items-center gap-1">
                                                        <i data-lucide="circle" class="w-2 h-2"></i> {{ $kat->nama_kategori }}
                                                    </div>
                                                @endforeach
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="p-4 pl-8 text-xs text-slate-500 italic">Belum ada program.</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    {{-- Modal Tambah Universal --}}
    <dialog id="modalTambah" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 w-[95%] max-w-lg bg-transparent backdrop:bg-black/50">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl p-6 border border-slate-200 dark:border-white/10 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-2" id="modalTitle">Tambah Nomenklatur</h3>
            <p class="text-xs text-slate-500 mb-4" id="modalSubtitle">Induk: -</p>
            
            <form method="POST" action="{{ route('operator.bappeda.nomenklatur.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="level" id="inputLevel">
                <input type="hidden" name="id_induk" id="inputInduk">
                
                <div>
                    <label class="block text-xs font-medium mb-1">Nama Nomenklatur <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                </div>

                <div class="flex justify-end pt-4 gap-2">
                    <button type="button" onclick="document.getElementById('modalTambah').close()" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                    <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Modal Khusus Bidang Urusan (Awal) --}}
    <dialog id="modalTambahBidang" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 w-[95%] max-w-lg bg-transparent backdrop:bg-black/50">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl p-6 border border-slate-200 dark:border-white/10 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-4">Tambah Bidang Urusan</h3>
            <form method="POST" action="{{ route('operator.bappeda.nomenklatur.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="level" value="BIDANG">
                <div>
                    <label class="block text-xs font-medium mb-1">Nama Bidang Urusan <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:border-primary-500">
                </div>
                <div class="flex justify-end pt-4 gap-2">
                    <button type="button" onclick="document.getElementById('modalTambahBidang').close()" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                    <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan</button>
                </div>
            </form>
        </div>
    </dialog>

    @push('scripts')
    <script>
        function openAddModal(level, indukId, indukNama) {
            document.getElementById('inputLevel').value = level;
            document.getElementById('inputInduk').value = indukId;
            
            // Ubah teks modal
            const titles = {
                'PROGRAM': 'Tambah Program',
                'KEGIATAN': 'Tambah Kegiatan',
                'SUBKEGIATAN': 'Tambah Sub Kegiatan',
                'KATEGORI': 'Tambah Kategori Item'
            };
            
            document.getElementById('modalTitle').innerText = titles[level] || 'Tambah Nomenklatur';
            document.getElementById('modalSubtitle').innerText = 'Induk: ' + indukNama;
            
            document.getElementById('modalTambah').showModal();
        }
    </script>
    @endpush
</x-layouts.operator>