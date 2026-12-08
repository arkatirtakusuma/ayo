<x-layouts.operator title="Preview Import — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="kamus">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Preview Import Kamus</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Tahun <strong>{{ $data['tahun_kamus'] }}</strong> · Review sebelum commit — data belum masuk database.
        </p>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
            <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $data['summary']['total'] }}</div>
            <div class="text-xs text-slate-500 mt-0.5">Total Item</div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
            <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $data['summary']['new_items'] }}</div>
            <div class="text-xs text-slate-500 mt-0.5">Item Baru</div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
            <div class="text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $data['summary']['warning'] }}</div>
            <div class="text-xs text-slate-500 mt-0.5">Warning</div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
            <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $data['summary']['total'] - $data['summary']['new_items'] }}</div>
            <div class="text-xs text-slate-500 mt-0.5">Item Update</div>
        </div>
    </div>

    @if ($data['summary']['warning'] > 0)
        <div class="mb-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5"></i>
                <div class="flex-1">
                    <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                        {{ $data['summary']['warning'] }} item ditandai TETAP tapi ada field material yang berubah
                    </h3>
                    <p class="text-xs text-amber-700 dark:text-amber-300 mt-1">
                        Pilih tindakan untuk setiap item di bawah. Tombol <strong>Commit Import</strong> baru aktif setelah semua warning ditangani.
                    </p>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" onclick="bulkResolve('berubah')"
                        class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white transition">
                    ✓ Tandai semua BERUBAH
                </button>
                <button type="button" onclick="bulkResolve('tetap')"
                        class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-slate-600 hover:bg-slate-700 text-white transition">
                    ✓ Tandai semua TETAP
                </button>
                <button type="button" onclick="bulkResolve(null)"
                        class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-white dark:bg-white/10 border border-slate-300 dark:border-white/20 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/20 transition">
                    Reset
                </button>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('operator.bappeda.kamus.import-commit') }}" id="importCommitForm">
        @csrf
        <input type="hidden" name="uuid" value="{{ $uuid }}">

        {{-- Table Container (Dibatasi agar tidak melebarkan layar) --}}
        <div class="w-full max-w-full overflow-hidden bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 w-16 whitespace-nowrap">Baris</th>
                            <th class="px-4 py-3 w-24 whitespace-nowrap">Kode</th>
                            <th class="px-4 py-3 min-w-[250px]">Nama Item</th>
                            <th class="px-4 py-3 w-24 whitespace-nowrap">Aksi</th>
                            <th class="px-4 py-3 min-w-[150px]">Perubahan</th>
                            <th class="px-4 py-3 w-32 whitespace-nowrap">Resolusi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($data['items'] as $item)
                            <tr class="{{ $item['has_warning'] ? 'bg-amber-50/50 dark:bg-amber-500/5' : '' }}">
                                <td class="px-4 py-3 text-xs text-slate-500 align-top whitespace-nowrap">{{ $item['row_index'] + 1 }}</td>
                                <td class="px-4 py-3 font-mono text-xs align-top whitespace-nowrap">{{ $item['kode'] ?? '—' }}</td>
                                
                                {{-- Kolom Nama Item (bisa text wrap) --}}
                                <td class="px-4 py-3 align-top">
                                    <div class="font-medium text-slate-900 dark:text-white leading-snug">{{ $item['nama_item'] }}</div>
                                    <div class="text-[10px] text-slate-500 font-mono mt-1 break-all">{{ $item['kode_konsep'] }}</div>
                                </td>
                                
                                <td class="px-4 py-3 text-xs align-top whitespace-nowrap">
                                    @if ($item['action'] === 'create')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 font-semibold">
                                            BARU
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-400 font-semibold">
                                            UPDATE
                                        </span>
                                    @endif
                                </td>
                                
                                {{-- Kolom Perubahan (bisa text wrap) --}}
                                <td class="px-4 py-3 text-xs align-top">
                                    @if ($item['has_warning'])
                                        <div class="space-y-1 text-amber-700 dark:text-amber-400 leading-snug">
                                            @foreach ($item['diff'] as $field => $d)
                                                <div class="flex items-start gap-1">
                                                    <span>⚠</span>
                                                    <span>{{ str_replace('_', ' ', $field) }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400 italic">—</span>
                                    @endif
                                </td>
                                
                                <td class="px-4 py-3 align-top whitespace-nowrap">
                                    @if ($item['has_warning'])
                                        <div class="flex flex-col gap-1.5">
                                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                                <input type="radio" name="resolve[{{ $item['row_index'] }}]" value="berubah" class="resolve-radio" data-row="{{ $item['row_index'] }}">
                                                <span class="text-amber-700 dark:text-amber-400 font-semibold">BERUBAH</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                                <input type="radio" name="resolve[{{ $item['row_index'] }}]" value="tetap" class="resolve-radio" data-row="{{ $item['row_index'] }}">
                                                <span class="text-slate-700 dark:text-slate-300">TETAP</span>
                                            </label>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Tidak perlu</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Action Bar Normal (Tidak Melayang) --}}
        <div class="mt-6 flex flex-col-reverse sm:flex-row justify-between items-center gap-4 w-full">
            <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $data['tahun_kamus']]) }}"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-xl transition border border-slate-200 dark:border-white/10">
                <i data-lucide="x" class="w-4 h-4"></i> Batal & Hapus Temp
            </a>

            <div class="flex items-center gap-4 w-full sm:w-auto justify-end">
                <div id="commitStatus" class="text-xs font-medium text-amber-600 dark:text-amber-400">
                    <!-- Pesan status dinamis -->
                </div>
                <button type="submit" id="commitBtn"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-2.5 text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition shadow-lg shadow-emerald-600/30 disabled:opacity-50 disabled:bg-slate-400 disabled:shadow-none disabled:cursor-not-allowed">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                    <span id="commitBtnLabel">Commit Import</span>
                </button>
            </div>
        </div>
    </form>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const totalWarnings = {{ $data['summary']['warning'] }};
            const btn = document.getElementById('commitBtn');
            const label = document.getElementById('commitBtnLabel');
            const statusText = document.getElementById('commitStatus');
            const radios = document.querySelectorAll('.resolve-radio');

            function checkAllResolved() {
                if (totalWarnings === 0) return true;
                const resolved = document.querySelectorAll('.resolve-radio:checked').length;
                return resolved >= totalWarnings;
            }

            function updateCommitBtn() {
                if (!btn) return;
                
                if (totalWarnings === 0) {
                    btn.disabled = false;
                    label.textContent = 'Commit Import';
                    statusText.textContent = '';
                } else if (checkAllResolved()) {
                    btn.disabled = false;
                    label.textContent = 'Commit Import';
                    statusText.textContent = '';
                } else {
                    btn.disabled = true;
                    const resolved = document.querySelectorAll('.resolve-radio:checked').length;
                    label.textContent = `Commit (${resolved}/${totalWarnings})`;
                    statusText.textContent = `Selesaikan ${totalWarnings - resolved} warning lagi`;
                }
            }

            window.bulkResolve = function(value) {
                radios.forEach(r => {
                    if (value === null) {
                        r.checked = false;
                    } else if (r.value === value) {
                        r.checked = true;
                    }
                });
                updateCommitBtn();
            };

            radios.forEach(r => {
                r.addEventListener('change', updateCommitBtn);
            });

            // Jalankan saat pertama kali load
            updateCommitBtn();
        });
    </script>
    @endpush

</x-layouts.operator>