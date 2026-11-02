<x-layouts.operator title="Manajemen Tahun Kamus — AYO" active-menu="kamus-tahun">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </x-alert>
    @endif

    {{-- ============ HEADER ============ --}}
    <div class="mb-6 flex flex-col md:flex-row md:items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Tahun Kamus</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Kelola siklus kamus usulan:<br>
                <strong>Clone</strong> dari tahun sebelumnya →
                <strong>Buka</strong> untuk warga → <strong>Tutup</strong> saat periode selesai.
            </p>
        </div>
        <div class="flex gap-2 flex-wrap">
            <a href="{{ route('operator.bappeda.kamus.index') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 px-4 py-2.5 text-sm font-semibold transition">
                <i data-lucide="list" class="w-4 h-4"></i> Kelola Item
            </a>
            <button type="button" onclick="document.getElementById('modalClone').showModal()"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2.5 text-sm font-semibold transition shadow-sm shadow-primary-600/30">
                <i data-lucide="copy-plus" class="w-4 h-4"></i> Clone ke Tahun Baru
            </button>
        </div>
    </div>

    {{-- ============ INFO BOX ============ --}}
    <div class="mt-6 mb-6 grid md:grid-cols-3 gap-3">
        <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-lg p-3">
            <div class="flex items-start gap-2">
                <i data-lucide="copy" class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                <div>
                    <h4 class="text-xs font-semibold text-blue-900 dark:text-blue-200">1. Clone</p>
                    <p class="text-[11px] text-blue-700 dark:text-blue-300 mt-0.5">
                        Duplikasi dari tahun sebelumnya. Semua item ditandai TETAP, embedding disalin.
                    </p>
                </div>
            </div>
        </div>
        <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-lg p-3">
            <div class="flex items-start gap-2">
                <i data-lucide="pencil" class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                <div>
                    <h4 class="text-xs font-semibold text-amber-900 dark:text-amber-200">2. Edit</h4>
                    <p class="text-[11px] text-amber-700 dark:text-amber-300 mt-0.5">
                        Ubah item yang perlu (set BERUBAH), tambah item BARU, atau import Excel batch.
                    </p>
                </div>
            </div>
        </div>
        <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-lg p-3">
            <div class="flex items-start gap-2">
                <i data-lucide="unlock" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                <div>
                    <h4 class="text-xs font-semibold text-emerald-900 dark:text-emerald-200">3. Buka</h4>
                    <p class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-0.5">
                        Warga bisa submit usulan. Tutup kembali saat periode perencanaan selesai.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ TABEL TAHUN ============ --}}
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
                            $statusValue = $row->status->value;
                            $bisaDiubah = $statusValue !== 'CLOSED';
                            $bisaBuka = $statusValue === 'DRAFT' && $row->total_item > 0;
                            $bisaTutup = $statusValue === 'OPEN';
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 font-bold text-slate-900 dark:text-white text-base text-xs">{{ $row->tahun }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                             bg-{{ $badge }}-100 dark:bg-{{ $badge }}-500/20
                                             text-{{ $badge }}-700 dark:text-{{ $badge }}-400">
                                    <i data-lucide="{{ $row->status->icon() }}" class="w-3 h-3"></i>
                                    {{ $row->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $row->tahun]) }}"
                                   class="inline-flex items-center justify-center min-w-[28px] h-6 px-2 rounded-full bg-slate-100 hover:bg-primary-100 dark:bg-white/5 dark:hover:bg-primary-500/20 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:text-primary-700 dark:hover:text-primary-400 transition">
                                    {{ $row->total_item }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                {{ $row->dibuka_pada?->format('d M Y, H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                {{ $row->ditutup_pada?->format('d M Y, H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5 flex-wrap justify-end">
                                    @if ($bisaBuka)
                                        <form method="POST" action="{{ route('operator.bappeda.kamus-tahun.open', $row->tahun) }}"
                                              onsubmit="return confirm('Buka kamus {{ $row->tahun }}? Warga akan bisa submit usulan untuk tahun {{ $row->tahun }}.')"
                                              class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 rounded-lg transition">
                                                <i data-lucide="unlock" class="w-3 h-3"></i> Buka
                                            </button>
                                        </form>
                                    @elseif ($statusValue === 'DRAFT' && $row->total_item === 0)
                                        <span class="inline-flex items-center gap-1 text-xs text-slate-400 dark:text-slate-500 px-3 py-1.5"
                                              title="Tambah item dulu sebelum bisa dibuka">
                                            <i data-lucide="lock" class="w-3 h-3"></i> Belum ada item
                                        </span>
                                    @endif

                                    @if ($bisaTutup)
                                        <form method="POST" action="{{ route('operator.bappeda.kamus-tahun.close', $row->tahun) }}"
                                              onsubmit="return confirm('Tutup kamus {{ $row->tahun }}? Warga tidak bisa submit usulan baru untuk tahun ini.')"
                                              class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 px-3 py-1.5 rounded-lg transition">
                                                <i data-lucide="lock" class="w-3 h-3"></i> Tutup
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $row->tahun]) }}"
                                       class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 dark:text-primary-400 dark:bg-primary-500/10 dark:hover:bg-primary-500/20 px-3 py-1.5 rounded-lg transition">
                                        <i data-lucide="pencil" class="w-3 h-3"></i> {{ $bisaDiubah ? 'Kelola' : 'Lihat' }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-16 text-center">
                                <i data-lucide="calendar-plus" class="w-12 h-12 text-slate-300 dark:text-white/20 mx-auto mb-3"></i>
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Belum ada tahun kamus.</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                    Klik tombol <strong>"Clone ke Tahun Baru"</strong> di atas untuk memulai siklus kamus.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ MODAL CLONE ============ --}}
    <dialog id="modalClone" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 w-[95%] max-w-lg bg-transparent backdrop:bg-black/50">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl p-6 border border-slate-200 dark:border-white/10 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-1">Clone Kamus</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
                Semua item aktif dari tahun sumber akan diduplikasi ke tahun target dengan status <strong>TETAP</strong>.
                Kategori, kriteria kewenangan, dan embedding juga ikut ter-clone.
            </p>

            <form method="POST" action="{{ route('operator.bappeda.kamus-tahun.clone') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Tahun Sumber <span class="text-red-500">*</span>
                        </label>
                        <select name="source_year" required
                                class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">
                            <option value="">— Pilih —</option>
                            @foreach ($tahunSumberClone as $t)
                                <option value="{{ $t }}" {{ old('source_year') == $t ? 'selected' : '' }}>{{ $t }}</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-500 mt-1">Tahun yang sudah punya item aktif.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Tahun Target <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="target_year" required min="2000" max="2100"
                               value="{{ old('target_year', (int) (($tahunList->first()?->tahun ?? now()->year) + 1)) }}"
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">
                        <p class="text-[10px] text-slate-500 mt-1">Tahun kosong (belum ada item).</p>
                    </div>
                </div>

                <div class="p-3 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-lg">
                    <div class="flex items-start gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                        <p class="text-[11px] text-amber-800 dark:text-amber-300">
                            <strong>Perhatian:</strong> Tahun target harus masih kosong (belum ada item).
                            Jika tahun target sudah punya item, proses akan gagal. Hapus dulu atau pilih tahun lain.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('modalClone').close()"
                            class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg">
                        Clone Sekarang
                    </button>
                </div>
            </form>
        </div>
    </dialog>

</x-layouts.operator>