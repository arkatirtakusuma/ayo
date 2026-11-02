<x-layouts.operator title="Preview Import — AYO" active-menu="kamus">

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

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Baris</th>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama Item</th>
                            <th class="px-4 py-3">Aksi</th>
                            <th class="px-4 py-3">Perubahan</th>
                            <th class="px-4 py-3">Resolusi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($data['items'] as $item)
                            <tr class="{{ $item['has_warning'] ? 'bg-amber-50/50 dark:bg-amber-500/5' : '' }}">
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $item['row_index'] + 1 }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $item['kode'] ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $item['nama_item'] }}</div>
                                    <div class="text-[10px] text-slate-500 font-mono mt-0.5">{{ $item['kode_konsep'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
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
                                <td class="px-4 py-3 text-xs">
                                    @if ($item['has_warning'])
                                        <div class="space-y-0.5 text-amber-700 dark:text-amber-400">
                                            @foreach ($item['diff'] as $field => $d)
                                                <div>⚠ {{ str_replace('_', ' ', $field) }}</div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400 italic">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($item['has_warning'])
                                        <div class="flex flex-col gap-1">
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

        <div class="mt-4 flex flex-wrap justify-between items-center gap-3">
            <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $data['tahun_kamus']]) }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg transition">
                <i data-lucide="x" class="w-4 h-4"></i> Batal & Hapus Temp
            </a>

            <button type="submit" id="commitBtn"
                    class="inline-flex items-center gap-2 px-6 py-2 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                <span id="commitBtnLabel">Commit Import</span>
            </button>
        </div>
    </form>

    @push('scripts')
    <script>
        const totalWarnings = {{ $data['summary']['warning'] }};

        function checkAllResolved() {
            if (totalWarnings === 0) return true;
            const resolved = document.querySelectorAll('.resolve-radio:checked').length;
            return resolved >= totalWarnings;
        }

        function updateCommitBtn() {
            const btn = document.getElementById('commitBtn');
            const label = document.getElementById('commitBtnLabel');
            if (totalWarnings === 0) {
                btn.disabled = false;
                label.textContent = 'Commit Import';
            } else if (checkAllResolved()) {
                btn.disabled = false;
                label.textContent = 'Commit Import';
            } else {
                btn.disabled = true;
                const resolved = document.querySelectorAll('.resolve-radio:checked').length;
                label.textContent = `Commit (${resolved}/${totalWarnings} resolved)`;
            }
        }

        function bulkResolve(value) {
            document.querySelectorAll('.resolve-radio').forEach(r => {
                if (value === null) {
                    r.checked = false;
                } else if (r.value === value) {
                    r.checked = true;
                }
            });
            updateCommitBtn();
        }

        document.querySelectorAll('.resolve-radio').forEach(r => {
            r.addEventListener('change', updateCommitBtn);
        });

        document.addEventListener('DOMContentLoaded', updateCommitBtn);
    </script>
    @endpush

</x-layouts.operator>