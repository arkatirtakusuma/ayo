<x-layouts.operator title="Detail Dataset — AYO" activeMenu="sektoral">
    @php $defaultSumber = $dataset->sumber_keterangan_default ?? ''; @endphp

    <div x-data="detailDatasetManager()">
        
        {{-- ✅ 1. TAMBAHKAN FLASH MESSAGE DI SINI --}}
        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- HEADER --}}
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">{{ $dataset->nama }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ $dataset->definisi ?? '' }}</p>
            </div>
            @if($isLokal)
                <a href="{{ route('operator.bappeda.sektoral.dataset-lokal') }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-white/5 hover:bg-slate-200 px-4 py-2 text-sm font-semibold transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Dataset Lokal
                </a>
            @else
                <a href="{{ route('operator.bappeda.sektoral.datasets', $dataset->sektoral_opd_id) }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-white/5 hover:bg-slate-200 px-4 py-2 text-sm font-semibold transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Daftar OPD
                </a>
            @endif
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
                            <div class="relative h-72 w-full">
                                <canvas id="trendChart"></canvas>
                            </div>
                        @else
                            <div class="py-10 text-center text-slate-500 italic">Belum ada data nilai tahunan.</div>
                        @endif
                    </div>

                    {{-- Tabel Nilai Tahunan --}}
                    <div class="border-t border-slate-200 dark:border-white/5">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-white/[0.02] border-b border-slate-200 dark:border-white/5">
                                    <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Tahun</th>
                                    <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-right">Nilai</th>
                                    <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Sumber</th>
                                    <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                @forelse($dataset->nilais as $n)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                                        <td class="py-2 px-4 text-sm font-semibold text-slate-700 dark:text-slate-300">{{ $n->tahun }}</td>
                                        <td class="py-2 px-4 text-sm font-bold text-right text-primary-600">{{ (float) $n->nilai }}</td>
                                        <td class="py-2 px-4">
                                            @if($n->sumber_data === 'MANUAL')
                                                <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-amber-100 text-amber-800">Manual</span>
                                            @else
                                                <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">API</span>
                                            @endif
                                            @if($n->sumber_keterangan)
                                                <span class="block text-xs text-slate-500 mt-0.5">{{ $n->sumber_keterangan }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-4 text-right">
                                            @if($n->sumber_data === 'MANUAL')
                                                <div class="inline-flex gap-1">
                                                    <button type="button" @click="openNilaiEdit(@js(['id' => $n->id, 'tahun' => $n->tahun, 'nilai' => (float) $n->nilai, 'sumber_keterangan' => $n->sumber_keterangan ?? '']))" class="text-xs font-semibold text-primary-600 hover:underline">Edit</button>
                                                    <form method="POST" action="{{ route('operator.bappeda.sektoral.data-manual.hapus', [$dataset->id, 'nilai', $n->id]) }}" onsubmit="return confirm('Hapus nilai manual tahun {{ $n->tahun }}?')" class="inline">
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
                                        <td colspan="4" class="py-6 text-center text-slate-500 italic text-sm">Belum ada data nilai tahunan.</td>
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
                                    <td class="py-2 px-4 text-sm font-bold text-right text-primary-600">{{ (float) $ind->nilai }}</td>
                                    <td class="py-2 px-4">
                                        @if($ind->sumber_data === 'MANUAL')
                                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-amber-100 text-amber-800">Manual</span>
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
                                                <form method="POST" action="{{ route('operator.bappeda.sektoral.data-manual.hapus', [$dataset->id, 'indikator', $ind->id]) }}" onsubmit="return confirm('Hapus data manual kecamatan {{ $ind->wilayah->nama ?? '-' }} tahun {{ $ind->tahun }}?')" class="inline">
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
                            <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Sumber Dataset</dt>
                            <dd class="mt-1">
                                @if($dataset->sumber === 'LOKAL')
                                    <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-purple-100 text-purple-800">Lokal</span>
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
                            <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Sumber Default</dt>
                            <dd class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ $dataset->sumber_keterangan_default ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">ID API Satu Data</dt>
                            <dd class="text-xs font-mono text-slate-600 dark:text-slate-400 mt-1 break-all">{{ $dataset->id_api_satudata ?? '-' }}</dd>
                        </div>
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
                            {{-- ✅ 3. PERBAIKAN STYLE FIELD --}}
                            <input type="number" name="tahun" x-model="nilaiForm.tahun" :readonly="nilaiMode === 'edit'" required min="1900" max="2100" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors disabled:bg-slate-100 dark:disabled:bg-white/5">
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
                            {{-- ✅ 2. TOM SELECT INISIALISASI --}}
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
    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        .ts-dropdown { z-index: 99999 !important; }
        /* Menyeragamkan Tom Select dengan input lainnya */
        .ts-wrapper .ts-control {
            min-height: 44px;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            border-color: #cbd5e1; /* slate-300 */
            background-color: #fff;
        }
        .dark .ts-wrapper .ts-control {
            border-color: rgba(255, 255, 255, 0.1);
            background-color: #0F1115;
            color: #fff;
        }
        .ts-wrapper.focus .ts-control {
            border-color: #6366f1 !important; /* primary-500 */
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
                nilaiForm: { id: null, tahun: {{ date('Y') }}, nilai: '', sumber_keterangan: @js($defaultSumber) },

                showIndikatorModal: false,
                indikatorMode: 'create',
                indikatorForm: { id: null, tahun: {{ date('Y') }}, nilai: '', id_wilayah: '', sumber_keterangan: @js($defaultSumber) },

                tomSelectKecamatan: null,

                init() {
                    this.$nextTick(() => {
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
                    });
                },

                openNilaiCreate() {
                    this.nilaiMode = 'create';
                    this.nilaiForm = { id: null, tahun: {{ date('Y') }}, nilai: '', sumber_keterangan: @js($defaultSumber) };
                    this.showNilaiModal = true;
                },
                openNilaiEdit(data) {
                    this.nilaiMode = 'edit';
                    this.nilaiForm = { id: data.id, tahun: data.tahun, nilai: data.nilai, sumber_keterangan: data.sumber_keterangan || '' };
                    this.showNilaiModal = true;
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
            const years = @json($years);
            const values = @json($values);
            if (years.length > 0) {
                const ctx = document.getElementById('trendChart').getContext('2d');
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: years,
                        datasets: [{
                            label: '{{ $dataset->satuan ?? "Nilai" }}',
                            data: values,
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointBackgroundColor: '#4f46e5',
                            pointRadius: 4,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } }
                    }
                });
            }
        });
    </script>
    @endpush
</x-layouts.operator>