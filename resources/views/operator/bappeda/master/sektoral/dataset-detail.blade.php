<x-layouts.operator title="Detail Dataset — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    @php $defaultSumber = $dataset->sumber_keterangan_default ?? ''; @endphp

    <div x-data="detailDatasetManager()">

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- HEADER --}}
        <div class="mb-6">
            @if($isLokal)
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('operator.bappeda.sektoral.dataset-lokal') }}" class="text-sm font-semibold text-slate-600 hover:underline flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Dataset Lokal
                </a>
            </div>
            @elseif($dataset->sumber === 'BPS')
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('operator.bappeda.sektoral.bps.index') }}"class="text-sm font-semibold text-slate-600 hover:underline flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Integrasi BPS
                </a>
            </div>
            @else
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('operator.bappeda.sektoral.datasets', $dataset->sektoral_opd_id) }}" class="text-sm font-semibold text-slate-600 hover:underline flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Daftar Dataset Produsen Data
                </a>
            </div>
            @endif

            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Detil Dataset: {{ $dataset->nama }}</h1>
            
            {{-- Konsep dipindah ke bawah judul --}}
            @if($dataset->konsep)
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-2 whitespace-pre-line leading-relaxed">{{ $dataset->konsep }}</p>
            @endif

            {{-- Tombol-tombol dipindah ke bawah konsep --}}
            <div class="flex flex-wrap items-center gap-2 mt-4">
                <button type="button" @click="openMetadata()" class="inline-flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-white/5 hover:bg-slate-200 px-4 py-2 text-sm font-semibold transition">
                    <i data-lucide="settings-2" class="w-4 h-4"></i> Edit Metadata
                </button>

                @if(!$isLokal && $dataset->id_api_satudata)
                    <form method="POST" action="{{ route('operator.bappeda.sektoral.dataset.sync', $dataset->id) }}" onsubmit="return confirm('Sync dataset ini dari API Satu Data? Data manual tidak akan tertimpa.')" class="inline">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i> Sync dari API
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- KIRI --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Card Chart + Tabel Nilai Tahunan --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Tren Tahunan ({{ $dataset->satuan ?? '-' }})</h3>
                            <button type="button" @click="openNilaiCreate()" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white transition">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i> Nilai Tahunan
                            </button>
                        </div>
                        @if(count($years) > 0)
                            <div id="chart-wrapper" class="relative w-full transition-all duration-300" style="height: 288px;">
                                <canvas id="trendChart"></canvas>
                            </div>
                        @else
                            <div class="py-10 text-center text-slate-500 italic">Belum ada data nilai tahunan.</div>
                        @endif
                    </div>

                    {{-- Tabel Nilai Tahunan --}}
                    <div class="border-t border-slate-200 dark:border-white/5 overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-white/[0.02] border-b border-slate-200 dark:border-white/5">
                                    <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Tahun</th>
                                    <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Kategori</th>
                                    <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-right">Nilai</th>
                                    <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Sumber</th>
                                    <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                @forelse($dataset->nilais as $n)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                                        <td class="py-2 px-4 text-sm font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ $n->tahun }}</td>
                                        <td class="py-2 px-4 text-sm text-slate-600 dark:text-slate-400">{{ $n->kategori ?? '—' }}</td>
                                        <td class="py-2 px-4 text-sm font-bold text-right text-primary-600">{{ number_format((float) $n->nilai, 2, ',', '.') }}</td>
                                        <td class="py-2 px-4">
                                            @if($n->sumber_data === 'MANUAL')
                                                <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-amber-100 text-amber-800">Manual</span>
                                            @elseif($n->sumber_data === 'BPS')
                                                <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-blue-100 text-blue-800">BPS</span>
                                            @else
                                                <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">API</span>
                                            @endif
                                            @if($n->sumber_keterangan)
                                                <span class="block text-xs text-slate-500 mt-0.5">{{ $n->sumber_keterangan }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-4 text-right whitespace-nowrap">
                                            @if($n->sumber_data === 'MANUAL')
                                                <div class="inline-flex gap-1.5">
                                                    <button type="button" @click="openNilaiEdit(@js(['id' => $n->id, 'tahun' => $n->tahun, 'kategori' => $n->kategori ?? '', 'nilai' => (float) $n->nilai, 'sumber_keterangan' => $n->sumber_keterangan ?? '']))" class="p-1.5 rounded-lg bg-primary-50 text-primary-600 hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400 dark:hover:bg-primary-500/20 transition-colors" title="Edit Data">
                                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                                    </button>
                                                    <form method="POST" action="{{ route('operator.bappeda.sektoral.data-manual.hapus', [$dataset->id, 'nilai', $n->id]) }}" onsubmit="return confirm('Hapus nilai manual ini?')" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20 transition-colors" title="Hapus Data">
                                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-slate-500 italic text-sm">Belum ada data nilai tahunan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Card Tabel Indikator Kecamatan --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
                    <div class="p-4 border-b border-slate-200 dark:border-white/5 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Sebaran Wilayah (Kecamatan)</h3>
                        <button type="button" @click="openIndikatorCreate()" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white transition">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i> Nilai Kecamatan
                        </button>
                    </div>
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                                <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Kecamatan</th>
                                <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Tahun</th>
                                <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-right">Nilai</th>
                                <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Sumber</th>
                                <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse($dataset->indikators as $ind)
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                                    <td class="py-2 px-4 text-sm font-semibold text-slate-700 dark:text-slate-300">{{ $ind->wilayah->nama ?? '-' }}</td>
                                    <td class="py-2 px-4 text-sm text-slate-600 dark:text-slate-400">{{ $ind->tahun ?? '-' }}</td>
                                    <td class="py-2 px-4 text-sm font-bold text-right text-primary-600">{{ number_format((float) $ind->nilai, 2, ',', '.') }}</td>
                                    <td class="py-2 px-4">
                                        @if($ind->sumber_data === 'MANUAL')
                                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-amber-100 text-amber-800">Manual</span>
                                        @elseif($ind->sumber_data === 'BPS')
                                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-blue-100 text-blue-800">BPS</span>
                                        @else
                                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">API</span>
                                        @endif
                                        @if($ind->sumber_keterangan)
                                            <span class="block text-xs text-slate-500 mt-0.5">{{ $ind->sumber_keterangan }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-4 text-right">
                                        @if($ind->sumber_data === 'MANUAL')
                                            <div class="inline-flex gap-1">
                                                <button type="button" @click="openIndikatorEdit(@js(['id' => $ind->id, 'tahun' => $ind->tahun, 'nilai' => (float) $ind->nilai, 'id_wilayah' => $ind->id_wilayah, 'sumber_keterangan' => $ind->sumber_keterangan ?? '']))" class="text-xs font-semibold text-primary-600 hover:underline">Edit</button>
                                                <form method="POST" action="{{ route('operator.bappeda.sektoral.data-manual.hapus', [$dataset->id, 'indikator', $ind->id]) }}" onsubmit="return confirm('Hapus data manual kecamatan ini?')" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-slate-500 italic text-sm">Belum ada data indikator wilayah.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- KANAN: Metadata --}}
            <div class="space-y-6">
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4 border-b border-slate-100 dark:border-white/5 pb-2">Metadata</h3>
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Asal Dataset</dt>
                            <dd class="mt-1">
                                @if($dataset->sumber === 'LOKAL')
                                    <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-purple-100 text-purple-800">Lokal</span>
                                @elseif($dataset->sumber === 'BPS')
                                    <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-blue-100 text-blue-800">BPS</span>
                                @else
                                    <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">API</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Satuan</dt>
                            <dd class="text-sm font-semibold text-slate-900 dark:text-white mt-1">{{ $dataset->satuan ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Sumber Data</dt>
                            <dd class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ $dataset->sumber_keterangan_default ?? '—' }}</dd>
                        </div>
                        {{-- Definisi dipindah ke sini --}}
                        @if($dataset->definisi)
                        <div>
                            <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Definisi</dt>
                            <dd class="text-sm text-slate-600 dark:text-slate-400 mt-1 whitespace-pre-line leading-relaxed">{{ $dataset->definisi }}</dd>
                        </div>
                        @endif
                        @if($dataset->interpretasi)
                        <div>
                            <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Interpretasi</dt>
                            <dd class="text-sm text-slate-600 dark:text-slate-400 mt-1 whitespace-pre-line">{{ $dataset->interpretasi }}</dd>
                        </div>
                        @endif
                        @if($dataset->sumber !== 'BPS')
                        <div>
                            <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">ID API Satu Data</dt>
                            <dd class="text-xs font-mono text-slate-600 dark:text-slate-400 mt-1 break-all">{{ $dataset->id_api_satudata ?? '-' }}</dd>
                        </div>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        {{-- ============ MODAL: Nilai Tahunan ============ --}}
        <div x-show="showNilaiModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" style="display:none">
            <div @click.away="closeNilai()" class="bg-white dark:bg-[#16171C] rounded-xl shadow-2xl w-full max-w-md border border-slate-200 dark:border-white/10">
                <form method="POST" action="{{ route('operator.bappeda.sektoral.nilai-manual.simpan', $dataset->id) }}">
                    @csrf
                    <input type="hidden" name="id" :value="nilaiForm.id">
                    <div class="p-5 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="nilaiMode === 'edit' ? 'Edit Nilai Tahunan' : 'Tambah Nilai Tahunan'"></h3>
                    </div>
                    <div class="p-5 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tahun</label>
                            <input type="number" name="tahun" x-model="nilaiForm.tahun" :readonly="nilaiMode === 'edit'" required min="1900" max="2100" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors disabled:bg-slate-100 dark:disabled:bg-white/5">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Sub Kategori (Opsional)</label>
                            <select name="kategori" x-ref="kategoriSelect" class="w-full">
                                <option value="">— Tanpa Sub Kategori —</option>
                                @foreach($kategoris as $kat)
                                    <option value="{{ $kat }}">{{ $kat }}</option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-slate-500 mt-1">Ketik untuk mencari, atau ketik nama baru lalu tekan Enter.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nilai</label>
                            <input type="number" step="any" name="nilai" x-model="nilaiForm.nilai" required class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Sumber Keterangan</label>
                            <input type="text" name="sumber_keterangan" x-model="nilaiForm.sumber_keterangan" maxlength="255" placeholder="Contoh: BPS Kota Yogyakarta" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                        </div>
                    </div>
                    <div class="p-5 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2">
                        <button type="button" @click="closeNilai()" class="rounded-lg bg-slate-100 dark:bg-white/5 hover:bg-slate-200 px-4 py-2 text-sm font-semibold transition">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-bold text-white transition" x-text="nilaiMode === 'edit' ? 'Simpan Perubahan' : 'Tambah'"></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ============ MODAL: Indikator Kecamatan ============ --}}
        <div x-show="showIndikatorModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" style="display:none">
            <div @click.away="closeIndikator()" class="bg-white dark:bg-[#16171C] rounded-xl shadow-2xl w-full max-w-md border border-slate-200 dark:border-white/10">
                <form method="POST" action="{{ route('operator.bappeda.sektoral.indikator-manual.simpan', $dataset->id) }}">
                    @csrf
                    <input type="hidden" name="id" :value="indikatorForm.id">
                    <div class="p-5 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="indikatorMode === 'edit' ? 'Edit Nilai Kecamatan' : 'Tambah Nilai Kecamatan'"></h3>
                    </div>
                    <div class="p-5 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kecamatan</label>
                            <select name="id_wilayah" x-ref="kecamatanSelect" :disabled="indikatorMode === 'edit'" required class="w-full">
                                <option value="">— Pilih Kecamatan —</option>
                                @foreach($kecamatans as $kec)
                                    <option value="{{ $kec->id }}">{{ $kec->nama }}</option>
                                @endforeach
                            </select>
                            <template x-if="indikatorMode === 'edit'">
                                <input type="hidden" name="id_wilayah" :value="indikatorForm.id_wilayah">
                            </template>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tahun</label>
                            <input type="number" name="tahun" x-model="indikatorForm.tahun" :readonly="indikatorMode === 'edit'" required min="1900" max="2100" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors disabled:bg-slate-100 dark:disabled:bg-white/5">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nilai</label>
                            <input type="number" step="any" name="nilai" x-model="indikatorForm.nilai" required class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Sumber Keterangan</label>
                            <input type="text" name="sumber_keterangan" x-model="indikatorForm.sumber_keterangan" maxlength="255" placeholder="Contoh: BPS Kota Yogyakarta" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                        </div>
                    </div>
                    <div class="p-5 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2">
                        <button type="button" @click="closeIndikator()" class="rounded-lg bg-slate-100 dark:bg-white/5 hover:bg-slate-200 px-4 py-2 text-sm font-semibold transition">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-bold text-white transition" x-text="indikatorMode === 'edit' ? 'Simpan Perubahan' : 'Tambah'"></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ============ MODAL Edit Metadata ============ --}}
        <div x-show="showMetadataModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" style="display:none">
            <div @click.away="closeMetadata()" class="bg-white dark:bg-[#16171C] rounded-xl shadow-2xl w-full max-w-lg border border-slate-200 dark:border-white/10 max-h-[90vh] overflow-y-auto">
                <form method="POST" action="{{ route('operator.bappeda.sektoral.edit-metadata.simpan', $dataset->id) }}">
                    @csrf
                    <div class="p-5 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02] sticky top-0 z-10">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit Metadata Dataset</h3>
                    </div>
                    <div class="p-5 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Dataset @if($isLokal)<span class="text-red-500">*</span>@endif</label>
                            @if($isLokal)
                                <input type="text" name="nama" value="{{ $dataset->nama }}" required maxlength="500" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">
                            @else
                                <input type="text" value="{{ $dataset->nama }}" disabled class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 bg-slate-100 dark:bg-white/5 text-slate-500 text-sm cursor-not-allowed">
                                <p class="text-[10px] text-slate-500 mt-1">Nama dataset API tidak bisa diedit (sumber dari Satu Data Jogja).</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Satuan</label>
                            <input type="text" name="satuan" value="{{ $dataset->satuan }}" maxlength="255" placeholder="Contoh: %, Jiwa, Rupiah" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Definisi</label>
                            <textarea name="definisi" rows="3" maxlength="1000" placeholder="Penjelasan singkat tentang dataset" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">{{ $dataset->definisi }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Sumber Keterangan Default</label>
                            <input type="text" name="sumber_keterangan_default" value="{{ $dataset->sumber_keterangan_default }}" maxlength="255" placeholder="Contoh: BPS Kota Yogyakarta" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">
                            <p class="text-[10px] text-slate-500 mt-1">Otomatis mengisi kolom Sumber saat input data manual.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Konsep</label>
                            <textarea name="konsep" rows="4" placeholder="Definisi konseptual / metodologi pengukuran" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">{{ $dataset->konsep }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Interpretasi</label>
                            <textarea name="interpretasi" rows="4" placeholder="Cara membaca / menafsirkan nilai dataset" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">{{ $dataset->interpretasi }}</textarea>
                        </div>
                    </div>
                    <div class="p-5 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2 sticky bottom-0 bg-white dark:bg-[#16171C]">
                        <button type="button" @click="closeMetadata()" class="rounded-lg bg-slate-100 dark:bg-white/5 hover:bg-slate-200 px-4 py-2 text-sm font-semibold transition">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-bold text-white transition">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        .ts-dropdown { z-index: 99999 !important; }
        .ts-wrapper .ts-control {
            min-height: 44px;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            border-color: #cbd5e1;
            background-color: #fff;
        }
        .dark .ts-wrapper .ts-control {
            border-color: rgba(255, 255, 255, 0.1);
            background-color: #0F1115;
            color: #fff;
        }
        .ts-wrapper.focus .ts-control {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 1px #6366f1 !important;
        }
    </style>
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        function detailDatasetManager() {
            return {
                showNilaiModal: false,
                nilaiMode: 'create',
                nilaiForm: { id: null, tahun: {{ date('Y') }}, kategori: '', nilai: '', sumber_keterangan: @js($defaultSumber) },

                showIndikatorModal: false,
                indikatorMode: 'create',
                indikatorForm: { id: null, tahun: {{ date('Y') }}, nilai: '', id_wilayah: '', sumber_keterangan: @js($defaultSumber) },

                showMetadataModal: false,
                openMetadata() { this.showMetadataModal = true; },
                closeMetadata() { this.showMetadataModal = false; },

                tomSelectKecamatan: null,
                tomSelectKategori: null,

                init() {
                    this.$nextTick(() => {
                        // Init TomSelect Kecamatan
                        if (this.$refs.kecamatanSelect && typeof TomSelect !== 'undefined') {
                            this.tomSelectKecamatan = new TomSelect(this.$refs.kecamatanSelect, {
                                create: false,
                                sortField: { field: "text", direction: "asc" },
                                placeholder: "Ketik untuk mencari kecamatan...",
                                dropdownParent: 'body',
                                onChange: (value) => {
                                    this.indikatorForm.id_wilayah = value;
                                }
                            });
                        }

                        // Init TomSelect Sub Kategori
                        if (this.$refs.kategoriSelect && typeof TomSelect !== 'undefined') {
                            this.tomSelectKategori = new TomSelect(this.$refs.kategoriSelect, {
                                create: true, // Izinkan user mengetik kategori baru
                                createOnBlur: true,
                                sortField: { field: "text", direction: "asc" },
                                placeholder: "— Tanpa Sub Kategori —",
                                dropdownParent: 'body',
                                onChange: (value) => {
                                    this.nilaiForm.kategori = value;
                                }
                            });
                        }
                    });
                },

                openNilaiCreate() {
                    this.nilaiMode = 'create';
                    this.nilaiForm = { id: null, tahun: {{ date('Y') }}, kategori: '', nilai: '', sumber_keterangan: @js($defaultSumber) };
                    this.showNilaiModal = true;
                    this.$nextTick(() => {
                        if (this.tomSelectKategori) this.tomSelectKategori.clear();
                    });
                },
                openNilaiEdit(data) {
                    this.nilaiMode = 'edit';
                    this.nilaiForm = { id: data.id, tahun: data.tahun, kategori: data.kategori || '', nilai: data.nilai, sumber_keterangan: data.sumber_keterangan || '' };
                    this.showNilaiModal = true;
                    this.$nextTick(() => {
                        if (this.tomSelectKategori) {
                            // Jika data.kategori kosong, clear. Jika ada, set value-nya.
                            if (data.kategori) {
                                // Jika kategori belum ada di list (misal data lama dari API), tambahkan dulu ke options
                                if (!this.tomSelectKategori.options[data.kategori]) {
                                    this.tomSelectKategori.addOption({ value: data.kategori, text: data.kategori });
                                }
                                this.tomSelectKategori.setValue(data.kategori);
                            } else {
                                this.tomSelectKategori.clear();
                            }
                        }
                    });
                },
                closeNilai() { this.showNilaiModal = false; },

                openIndikatorCreate() {
                    this.indikatorMode = 'create';
                    this.indikatorForm = { id: null, tahun: {{ date('Y') }}, nilai: '', id_wilayah: '', sumber_keterangan: @js($defaultSumber) };
                    this.showIndikatorModal = true;
                    this.$nextTick(() => {
                        if (this.tomSelectKecamatan) {
                            this.tomSelectKecamatan.clear();
                            this.tomSelectKecamatan.enable();
                        }
                    });
                },
                openIndikatorEdit(data) {
                    this.indikatorMode = 'edit';
                    this.indikatorForm = { id: data.id, tahun: data.tahun, nilai: data.nilai, id_wilayah: data.id_wilayah, sumber_keterangan: data.sumber_keterangan || '' };
                    this.showIndikatorModal = true;
                    this.$nextTick(() => {
                        if (this.tomSelectKecamatan) {
                            this.tomSelectKecamatan.setValue(data.id_wilayah);
                            this.tomSelectKecamatan.disable();
                        }
                    });
                },
                closeIndikator() { this.showIndikatorModal = false; },
            };
        }

        document.addEventListener('DOMContentLoaded', function() {
            const rawNilais = @json($dataset->nilais);
            
            if (rawNilais.length > 0) {
                // Ekstrak tahun unik dan urutkan
                const uniqueYears = [...new Set(rawNilais.map(n => parseInt(n.tahun)))].sort((a,b) => a - b);
                // Ekstrak kategori unik
                const uniqueKategoris = [...new Set(rawNilais.map(n => n.kategori || 'Utama'))];

                // --- LOGIKA TINGGI DINAMIS BERDASARKAN JUMLAH LEGEND ---
                const wrapper = document.getElementById('chart-wrapper');
                if (uniqueKategoris.length > 1) {
                    // Base height 300px, tambahkan 35px untuk setiap baris legend
                    // (Jika teks legend sangat panjang, 35px cukup untuk 1 baris. Jika melipat, mungkin butuh lebih)
                    const extraHeight = uniqueKategoris.length * 35;
                    wrapper.style.height = (300 + extraHeight) + 'px';
                } else {
                    wrapper.style.height = '288px'; // Tinggi default jika hanya 1 kategori
                }
                // --------------------------------------------------------

                const colors = ['#4f46e5', '#10b981', '#ef4444', '#f59e0b', '#8b5cf6', '#06b6d4', '#ec4899', '#64748b', '#14b8a6', '#f43f5e', '#84cc16', '#a855f7'];
                let datasets = [];

                uniqueKategoris.forEach((kat, index) => {
                    let dataPerYear = uniqueYears.map(yr => {
                        let found = rawNilais.find(n => parseInt(n.tahun) === yr && (n.kategori || 'Utama') === kat);
                        return found ? found.nilai : null;
                    });
                    
                    datasets.push({
                        label: kat,
                        data: dataPerYear,
                        borderColor: colors[index % colors.length],
                        backgroundColor: colors[index % colors.length] + '20',
                        borderWidth: 2,
                        fill: uniqueKategoris.length === 1,
                        tension: 0.3,
                        pointBackgroundColor: colors[index % colors.length],
                        pointRadius: 4,
                        spanGaps: true
                    });
                });

                const ctx = document.getElementById('trendChart').getContext('2d');
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: uniqueYears,
                        datasets: datasets
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { 
                            legend: { 
                                display: uniqueKategoris.length > 1,
                                position: 'bottom',
                                labels: {
                                    boxWidth: 10, // Perkecil ukuran kotak warna
                                    usePointStyle: true, // Gunakan titik agar lebih hemat tempat
                                    padding: 15,
                                    font: {
                                        size: 10, // Perkecil ukuran font legend
                                        family: "'Plus Jakarta Sans', sans-serif"
                                    }
                                }
                            } 
                        },
                        scales: { 
                            y: { beginAtZero: false } 
                        }
                    }
                });
            }
        });
    </script>
    @if(session('trigger_worker'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var overlay = document.createElement('div');
            overlay.style.cssText = 'position:fixed;inset:0;background:rgba(15,17,21,0.75);z-index:99999;display:flex;align-items:center;justify-content:center;';
            overlay.innerHTML = '<div style="text-align:center;color:#fff;font-family:system-ui,sans-serif;">' +
                '<div style="width:48px;height:48px;border:4px solid #fff;border-top-color:transparent;border-radius:50%;margin:0 auto 16px;animation:ayoSpin 0.8s linear infinite;"></div>' +
                '<div style="font-size:16px;font-weight:600;">Memproses sync...</div>' +
                '<div style="font-size:13px;color:#cbd5e1;margin-top:4px;">Mohon tunggu, jangan tutup halaman.</div>' +
                '</div>' +
                '<style>@keyframes ayoSpin{to{transform:rotate(360deg)}}</style>';
            document.body.appendChild(overlay);

            fetch('{{ route('operator.bappeda.sektoral.run-worker') }}', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function () { window.location.reload(); })
            .catch(function () { window.location.reload(); });
        });
    </script>
    @endif
    @endpush
</x-layouts.operator>