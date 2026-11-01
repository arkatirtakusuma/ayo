<x-layouts.operator title="Manajemen Tahun Kamus — AYO" active-menu="kamus">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <div class="mb-6 flex flex-col md:flex-row md:items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Tahun Kamus</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Siklus kamus usulan: clone dari tahun sebelumnya, buka untuk warga, tutup saat periode selesai.
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('operator.bappeda.kamus.index') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 px-4 py-2.5 text-sm font-semibold transition">
                <i data-lucide="list" class="w-4 h-4"></i> Kelola Item Kamus
            </a>
        </div>
    </div>

    <div x-data="kamusCloneModal()" class="mb-4">
        <button type="button"
                x-on:click="open()"
                class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2.5 text-sm font-semibold transition shadow-sm shadow-primary-600/30">
            <i data-lucide="copy-plus" class="w-4 h-4"></i> Clone ke Tahun Baru
        </button>

        {{-- Modal Clone --}}
        <div x-show="show" x-cloak
             x-on:keydown.escape.window="show = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <form method="POST" action="{{ route('operator.bappeda.kamus-tahun.clone') }}"
                  x-on:click.outside="show = false"
                  class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 dark:border-white/10">
                @csrf
                <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Clone Kamus</h3>
                    <button type="button" x-on:click="show = false" class="p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5">
                        <i data-lucide="x" class="w-4 h-4 text-slate-400"></i>
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Semua item aktif dari <strong>tahun sumber</strong> akan diduplikasi ke <strong>tahun target</strong>
                        dengan status <code class="px-1 py-0.5 rounded bg-slate-100 dark:bg-white/10 text-[10px]">TETAP</code>.
                        Setelah itu edit yang perlu jadi BERUBAH atau tambah item BARU.
                    </p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tahun Sumber</label>
                            <select name="source_year" required x-model="source"
                                    class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">
                                <option value="">— Pilih —</option>
                                <template x-for="t in years" :key="t">
                                    <option :value="t" x-text="t"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tahun Target</label>
                            <input type="number" name="target_year" required min="2000" max="2100"
                                   x-model.number="target"
                                   class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">
                        </div>
                    </div>
                    <p class="text-[11px] text-amber-600 dark:text-amber-400" x-show="source && target && source === target">
                        ⚠️ Tahun sumber dan target harus berbeda.
                    </p>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2 bg-slate-50 dark:bg-white/[0.02]">
                    <button type="button" x-on:click="show = false"
                            class="px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="!source || !target || source === target"
                            :class="(source && target && source !== target) ? 'bg-primary-600 hover:bg-primary-700' : 'bg-slate-300 dark:bg-white/10 cursor-not-allowed'"
                            class="px-4 py-2 text-sm font-semibold text-white rounded-lg transition">
                        Clone Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Tahun --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Tahun</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-center">Item Aktif</th>
                        <th class="px-4 py-3">Dibuka</th>
                        <th class="px-4 py-3">Ditutup</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse ($tahunList as $row)
                        @php
                            $badge = $row->status->color();
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 font-bold text-slate-900 dark:text-white">{{ $row->tahun }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                             bg-{{ $badge }}-100 dark:bg-{{ $badge }}-500/20
                                             text-{{ $badge }}-700 dark:text-{{ $badge }}-400">
                                    <i data-lucide="{{ $row->status->icon() }}" class="w-3 h-3"></i>
                                    {{ $row->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold">{{ $row->total_item }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">
                                {{ $row->dibuka_pada?->format('d M Y, H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">
                                {{ $row->ditutup_pada?->format('d M Y, H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($row->status === \App\Enums\StatusKamusTahun::DRAFT)
                                        <form method="POST" action="{{ route('operator.bappeda.kamus-tahun.open', $row->tahun) }}"
                                              onsubmit="return confirm('Buka kamus {{ $row->tahun }}? Warga akan bisa submit usulan.')">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 rounded-lg">
                                                <i data-lucide="unlock" class="w-3 h-3"></i> Buka
                                            </button>
                                        </form>
                                    @elseif ($row->status === \App\Enums\StatusKamusTahun::OPEN)
                                        <form method="POST" action="{{ route('operator.bappeda.kamus-tahun.close', $row->tahun) }}"
                                              onsubmit="return confirm('Tutup kamus {{ $row->tahun }}? Warga tidak bisa submit usulan baru.')">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 px-3 py-1.5 rounded-lg">
                                                <i data-lucide="lock" class="w-3 h-3"></i> Tutup
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('operator.bappeda.kamus.index') }}?tahun={{ $row->tahun }}"
                                       class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 dark:text-primary-400 dark:bg-primary-500/10 px-3 py-1.5 rounded-lg">
                                        <i data-lucide="list" class="w-3 h-3"></i> Item
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-500">
                                <i data-lucide="book-open" class="w-10 h-10 text-slate-300 dark:text-white/20 mx-auto mb-2"></i>
                                <p class="text-sm">Belum ada tahun kamus.</p>
                                <p class="text-xs mt-1">Klik "Clone ke Tahun Baru" untuk memulai.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('kamusCloneModal', () => ({
                show: false,
                source: '',
                target: {{ (int) (($tahunList->first()?->tahun ?? now()->year) + 1) }},
                years: @json($tahunList->pluck('tahun')),
                open() {
                    this.show = true;
                    this.$nextTick(() => window.lucide && lucide.createIcons());
                },
            }));
        });
    </script>
    @endpush
</x-layouts.operator>