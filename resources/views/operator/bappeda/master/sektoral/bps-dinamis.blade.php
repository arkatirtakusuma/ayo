<x-layouts.operator title="Integrasi BPS Dinamis — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    <div x-data="bpsDinamisManager()">
        {{-- HEADER & TAB --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-4">
                <a href="{{ route('operator.bappeda.sektoral.index') }}" class="text-sm font-semibold text-primary-600 hover:underline flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Sinkronisasi
                </a>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Integrasi BPS WebAPI</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pilih sumber data yang ingin ditarik ke dalam AYO.</p>
        </div>

        {{-- TAB NAVIGASI --}}
        <div class="flex border-b border-slate-200 dark:border-slate-700 mb-6">
            <a href="{{ route('operator.bappeda.sektoral.bps.index') }}" class="px-6 py-3 text-sm font-bold text-slate-500 hover:text-slate-800 dark:text-slate-400 transition">
                Tabel Statis (Excel)
            </a>
            <a href="{{ route('operator.bappeda.sektoral.bps-dinamis.index') }}" class="px-6 py-3 text-sm font-bold text-primary-600 border-b-2 border-primary-600 bg-primary-50 dark:bg-primary-500/10">
                Tabel Dinamis (JSON)
            </a>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- KONTEN UTAMA (FULL WIDTH) --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden w-full">
            <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">Variabel Dinamis yang Dipantau</h2>
                    <p class="text-xs text-slate-500 mt-1">Data JSON BPS ditarik secara otomatis per tahun berdasarkan var_id.</p>
                </div>
                <button @click="isModalOpen = true" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-4 py-2 rounded-lg transition flex items-center gap-2 whitespace-nowrap">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Variabel BPS
                </button>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-white/5">
                        <tr>
                            <th class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 font-serif text-slate-600 dark:text-slate-400">Nama Indikator</th>
                            <th class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 font-serif text-slate-600 dark:text-slate-400 text-center">Variabel ID</th>
                            <th class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 font-serif text-slate-600 dark:text-slate-400 text-center">Terakhir Sync</th>
                            <th class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 font-serif text-slate-600 dark:text-slate-400 text-center w-64">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($mappings as $m)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400 text-[10px] font-bold rounded uppercase tracking-wider">BPS JSON</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200 text-base">{{ $m->nama_indikator }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center font-mono text-sm text-slate-600 dark:text-slate-400">
                                {{ $m->var_id }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($m->last_synced_at)
                                    <span class="text-xs text-emerald-600 font-semibold"><i data-lucide="check-circle" class="w-3 h-3 inline mr-1"></i> {{ $m->last_synced_at->format('d/m/y H:i') }}</span>
                                @else
                                    <span class="text-xs text-slate-400 italic">Belum pernah</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex justify-center gap-2">
                                    <form method="POST" action="{{ route('operator.bappeda.sektoral.bps-dinamis.sync', $m->id) }}" onsubmit="return confirm('Tarik data terbaru dari BPS untuk variabel ini?')">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 rounded text-xs font-bold transition flex items-center gap-1">
                                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Sync
                                        </button>
                                    </form>
                                    @if($m->sektoral_dataset_id)
                                        <a href="{{ route('operator.bappeda.sektoral.dataset-detail', $m->sektoral_dataset_id) }}" class="px-3 py-1.5 bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400 rounded text-xs font-bold transition flex items-center gap-1">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i> Detail
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('operator.bappeda.sektoral.bps-dinamis.hapus', $m->id) }}" onsubmit="return confirm('Hapus variabel ini beserta seluruh datanya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 rounded text-xs font-bold transition flex items-center gap-1">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-slate-500 italic">
                                <div class="flex flex-col items-center justify-center">
                                    <i data-lucide="database" class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3"></i>
                                    <p>Belum ada variabel dinamis BPS yang ditambahkan.</p>
                                    <p class="text-xs mt-1">Klik tombol "Tambah Variabel BPS" di atas untuk mulai mencari.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- MODAL TAMBAH VARIABEL --}}
        <div x-show="isModalOpen" x-cloak x-init="initTomSelect()" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" style="display: none;">
            <div @click.away="isModalOpen = false" class="bg-white dark:bg-[#16171C] rounded-xl shadow-2xl w-full max-w-lg border border-slate-200 dark:border-white/10">
                <form method="POST" action="{{ route('operator.bappeda.sektoral.bps-dinamis.simpan') }}">
                    @csrf
                    <div class="p-5 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Tambah Variabel Dinamis</h3>
                        <p class="text-xs text-slate-500 mt-1">Cari indikator BPS, sistem akan mengisi var_id secara otomatis.</p>
                    </div>
                    <div class="p-6 space-y-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">Cari Variabel BPS <span class="text-red-500">*</span></label>
                            <select id="pilih-variabel" class="w-full text-sm"></select>
                            <p class="text-[10px] text-slate-500 mt-2">Ketik nama indikator (misal: Kemiskinan, IPM, TPT) untuk mencari.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">Nama Indikator di AYO <span class="text-red-500">*</span></label>
                            <input type="text" name="nama_indikator" id="input-nama-indikator" required placeholder="Akan terisi otomatis" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:ring-primary-500 focus:border-primary-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">Variabel ID (Otomatis)</label>
                            <input type="text" name="var_id" id="input-var-id" required readonly class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 bg-slate-100 dark:bg-black/20 text-slate-500 text-sm font-mono cursor-not-allowed">
                        </div>
                    </div>
                    <div class="p-5 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2 bg-slate-50 dark:bg-white/[0.02]">
                        <button type="button" @click="isModalOpen = false" class="px-5 py-2.5 bg-white dark:bg-transparent border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 transition">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-lg transition">Simpan Variabel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        .ts-wrapper .ts-control { min-height: 44px; border-radius: 0.5rem; border-color: #cbd5e1; background-color: #fff; }
        .dark .ts-wrapper .ts-control { border-color: rgba(255,255,255,0.1); background-color: #0F1115; color: #fff; }
        .ts-dropdown { z-index: 99999 !important; }
    </style>
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('bpsDinamisManager', () => ({
                isModalOpen: false,
                tsVariabel: null,

                initTomSelect() {
                    setTimeout(() => {
                        if (this.tsVariabel) {
                            this.tsVariabel.clear();
                            return;
                        }

                        if (document.getElementById('pilih-variabel') && typeof TomSelect !== 'undefined') {
                            this.tsVariabel = new TomSelect('#pilih-variabel', {
                                create: false,
                                placeholder: 'Ketik nama variabel (misal: kemiskinan)...',
                                dropdownParent: 'body',
                                load: function(query, callback) {
                                    if (!query.length) return callback();
                                    
                                    fetch(`{{ route('operator.bappeda.sektoral.bps-dinamis.ajax-variables') }}`)
                                        .then(response => response.json())
                                        .then(json => {
                                            const filtered = json.data.filter(item => 
                                                item.text.toLowerCase().includes(query.toLowerCase())
                                            ).slice(0, 50);
                                            callback(filtered);
                                        })
                                        .catch(() => callback());
                                },
                                onChange: function(value) {
                                    const item = this.options[value];
                                    if (item) {
                                        document.getElementById('input-var-id').value = value;
                                        const title = item.text.split(' (')[0];
                                        document.getElementById('input-nama-indikator').value = title;
                                    }
                                }
                            });
                        }
                    }, 300);
                }
            }));
        });
    </script>
    @endpush
</x-layouts.operator>