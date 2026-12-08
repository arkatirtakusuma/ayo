<x-layouts.operator title="Manajemen Tahun Kamus — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="kamus-tahun">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif

    {{-- ✅ FIX v17.2: render flash session('error') dari controller --}}
    @if (session('error'))
    <div x-data="{ show: true }" x-show="show"
        class="mb-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 rounded-xl p-4 flex items-start gap-3">
        <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 dark:text-red-400 flex-shrink-0 mt-0.5"></i>
        <div class="flex-1 text-sm text-red-800 dark:text-red-300">
            {{ session('error') }}
        </div>
        <button type="button" x-on:click="show = false" aria-label="Tutup error"
                class="p-1 rounded-lg text-red-500 hover:bg-red-100 dark:hover:bg-red-500/20 transition flex-shrink-0">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>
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
                    <h4 class="text-xs font-semibold text-blue-900 dark:text-blue-200">1. Clone</h4>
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
                                    {{-- Cek jika ada tahun lain yang sedang buka --}}
                                    @if ($tahunOpen && $tahunOpen->tahun != $row->tahun)
                                    {{-- Tampilkan tombol disabled dengan tooltip peringatan --}}
                                    <button type="button" disabled
                                            title="Tidak bisa dibuka. Kamus tahun {{ $tahunOpen->tahun }} masih berstatus OPEN. Tutup terlebih dahulu."
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-slate-400 bg-slate-100 dark:bg-white/5 dark:text-slate-500 px-3 py-1.5 rounded-lg cursor-not-allowed opacity-70">
                                        <i data-lucide="lock" class="w-3 h-3"></i> Buka
                                    </button>
                                    @elseif ($bisaBuka)
                                    {{-- Tombol normal jika tidak ada tahun lain yang buka --}}
                                    <button type="button" onclick="openBukaModal({{ $row->tahun }}, {{ $row->total_item }})"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 rounded-lg transition">
                                        <i data-lucide="unlock" class="w-3 h-3"></i> Buka
                                    </button>
                                    @elseif ($statusValue === 'DRAFT' && $row->total_item === 0)
                                    <span class="inline-flex items-center gap-1 text-xs text-slate-400 dark:text-slate-500 px-3 py-1.5" title="Tambah item dulu sebelum bisa dibuka">
                                        <i data-lucide="lock" class="w-3 h-3"></i> Belum ada item
                                    </span>
                                    @endif

                                    @if ($bisaTutup)
                                        @php
                                            $__siklus = $siklusMap->get($row->tahun);
                                            $__siklusAktif = $__siklus && $__siklus->window_akhir && now()->lte($__siklus->window_akhir);
                                            $__windowAkhir = $__siklus && $__siklus->window_akhir
                                                ? $__siklus->window_akhir->translatedFormat('d M Y')
                                                : '';
                                            $__usulanCount = $usulanCounts->get($row->tahun) ?? 0;
                                        @endphp
                                        <button type="button"
                                                onclick="openTutupModal({{ $row->tahun }}, {{ $row->total_item }}, {{ $__usulanCount }}, '{{ $__windowAkhir }}', {{ $__siklusAktif ? 'true' : 'false' }})"
                                                class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 px-3 py-1.5 rounded-lg transition">
                                            <i data-lucide="lock" class="w-3 h-3"></i> Tutup
                                        </button>
                                    @endif

                                    @if ($statusValue === 'CLOSED')
                                        <button type="button"
                                                onclick="openRevertModal({{ $row->tahun }})"
                                                class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 dark:text-blue-400 bg-blue-50 hover:bg-blue-100 dark:bg-blue-500/10 dark:hover:bg-blue-500/20 px-3 py-1.5 rounded-lg transition">
                                            <i data-lucide="rotate-ccw" class="w-3 h-3"></i> Kembalikan ke Draft
                                        </button>
                                    @endif

                                    <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $row->tahun]) }}"
                                       class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 dark:text-primary-400 dark:bg-primary-500/10 dark:hover:bg-primary-500/20 px-3 py-1.5 rounded-lg transition">
                                        <i data-lucide="pencil" class="w-3 h-3"></i> {{ $bisaDiubah ? 'Kelola' : 'Lihat' }}
                                    </a>

                                    {{-- TOMBOL HAPUS: Hanya untuk DRAFT --}}
                                    @if ($row->status === \App\Enums\StatusKamusTahun::DRAFT)
                                        <button type="button" 
                                                onclick="openDeleteModal({{ $row->tahun }}, {{ $row->total_item ?? 0 }})"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20 rounded-lg transition"
                                                title="Hapus Kamus Tahun {{ $row->tahun }}">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            Hapus
                                        </button>
                                    @endif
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

    {{-- ============ MODAL BUKA ============ --}}
    <div id="modal-buka" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 dark:border-white/10">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="unlock" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Buka Kamus <span id="buka-tahun"></span></h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Setelah dibuka, warga bisa submit usulan.</p>
                    </div>
                </div>
            </div>
            <form method="POST" id="form-buka" class="p-6 space-y-4">
                @csrf
                <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-lg p-3">
                    <p class="text-xs text-blue-800 dark:text-blue-300 mb-2"><strong>Setelah dibuka:</strong></p>
                    <ul class="text-xs text-blue-700 dark:text-blue-400 list-disc list-inside space-y-0.5">
                        <li>Warga bisa submit usulan tahun ini</li>
                        <li>SLA 7 hari mulai berjalan untuk setiap usulan</li>
                        <li>Untuk menutup kembali, ada proses audit</li>
                    </ul>
                </div>
                <div class="space-y-2">
                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Konfirmasi persiapan:</p>
                    <label class="flex items-start gap-2 cursor-pointer text-xs">
                        <input type="checkbox" class="buka-check mt-0.5" data-target="buka-submit">
                        <span>Semua item kamus tahun <span id="buka-tahun-check"></span> sudah di-review</span>
                    </label>
                    <label class="flex items-start gap-2 cursor-pointer text-xs">
                        <input type="checkbox" class="buka-check mt-0.5" data-target="buka-submit">
                        <span>Tema & kategori sudah lengkap</span>
                    </label>
                    <label class="flex items-start gap-2 cursor-pointer text-xs">
                        <input type="checkbox" class="buka-check mt-0.5" data-target="buka-submit">
                        <span>Saya yakin periode ini sudah waktunya dibuka untuk warga</span>
                    </label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeBukaModal()"
                            class="px-4 py-2 text-sm text-slate-700 dark:text-slate-300 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" id="buka-submit" disabled
                            class="px-5 py-2 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">
                        Buka Kamus
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============ MODAL TUTUP ============ --}}
    <div id="modal-tutup" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-2xl border border-slate-200 dark:border-white/10 max-h-[90vh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="lock" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Tutup Kamus <span id="tutup-tahun"></span></h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tindakan ini <strong>tidak bisa dibatalkan</strong> kecuali revert ke Draft.</p>
                    </div>
                </div>
            </div>
            <form method="POST" id="form-tutup" class="p-6 space-y-4">
                @csrf
            
                <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-lg p-3">
                    <p class="text-xs text-amber-800 dark:text-amber-300">
                        <strong id="tutup-info"></strong>
                    </p>
                    <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                        Setelah ditutup, warga tidak bisa submit usulan baru. Usulan yang sudah ada tetap diproses.
                    </p>
                </div>
            
                <div id="tutup-siklus-warning" class="hidden bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 rounded-lg p-3">
                    <div class="flex items-start gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-red-600 dark:text-red-400 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <p class="text-xs font-bold text-red-800 dark:text-red-300">
                                ⚠️ Perhatian: Window Siklus Masih Aktif
                            </p>
                            <p class="text-xs text-red-700 dark:text-red-400 mt-1" id="tutup-siklus-info"></p>
                            <p class="text-xs text-red-600 dark:text-red-500 mt-2 italic">
                                💡 Saran: Pertimbangkan untuk mengubah window siklus di menu <strong>Pengaturan Siklus</strong> terlebih dahulu agar konsisten dengan status kamus.
                            </p>
                        </div>
                    </div>
                </div>
            
                <div id="tutup-alasan-wrapper" class="hidden">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Alasan Penutupan Lebih Awal <span class="text-red-500">*</span>
                    </label>
                    <textarea name="alasan_tutup_awal" id="tutup-alasan-input" rows="3" minlength="10" maxlength="500"
                              placeholder="Contoh: Musrenbang dipercepat karena jadwal Pemilu / force majeure / keputusan pimpinan..."
                              class="w-full rounded-lg border border-red-300 dark:border-red-500/30 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-red-500"></textarea>
                    <p class="text-[10px] text-slate-500 mt-1">Alasan akan tercatat di audit log sebagai "tutup lebih awal".</p>
                </div>
            
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Ketik <strong id="tutup-tahun-confirm"></strong> untuk konfirmasi:
                    </label>
                    <input type="text" name="confirm" id="tutup-confirm-input" autocomplete="off" required
                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500"
                           placeholder="Ketik tahun di sini...">
                </div>
            
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeTutupModal()"
                            class="px-4 py-2 text-sm text-slate-700 dark:text-slate-300 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" id="tutup-submit" disabled
                            class="px-5 py-2 text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">
                        Tutup Kamus
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============ MODAL REVERT ============ --}}
    <div id="modal-revert" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 dark:border-white/10">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="rotate-ccw" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Kembalikan Kamus <span id="revert-tahun-title"></span> ke Draft</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tindakan ini akan tercatat di audit log.</p>
                    </div>
                </div>
            </div>
            <form method="POST" id="form-revert" class="p-6 space-y-4">
                @csrf
                <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-lg p-3">
                    <p class="text-xs text-blue-800 dark:text-blue-300">
                        <strong>Revert akan:</strong>
                    </p>
                    <ul class="text-xs text-blue-700 dark:text-blue-400 list-disc list-inside mt-1 space-y-0.5">
                        <li>Status kembali ke <strong>DRAFT</strong></li>
                        <li>Tombol Buka akan aktif kembali</li>
                        <li>Tindakan ini tercatat untuk audit BPK</li>
                    </ul>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Alasan revert <span class="text-slate-400 text-[10px]">(wajib jika ada usulan / Super Admin)</span>
                    </label>
                    <textarea name="alasan" id="revert-alasan" rows="3" maxlength="500"
                              class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-blue-500"
                              placeholder="Contoh: Salah klik Tombol Buka & Tutup, kamus belum siap dibuka untuk warga."></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Ketik <strong id="revert-tahun-confirm"></strong> untuk konfirmasi:
                    </label>
                    <input type="text" name="confirm" id="revert-confirm-input" autocomplete="off" required
                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-blue-500"
                           placeholder="Ketik tahun di sini...">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeRevertModal()"
                            class="px-4 py-2 text-sm text-slate-700 dark:text-slate-300 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" id="revert-submit" disabled
                            class="px-5 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">
                        Kembalikan ke Draft
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ==================== MODAL HAPUS KAMUS TAHUN ==================== --}}
    <div id="modalHapusKamus" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-md">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-500/20 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="alert-triangle" class="w-6 h-6 text-red-600 dark:text-red-400"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Hapus Kamus Tahun?</h3>
                        <p class="text-xs text-slate-500" id="hapusSubtitle">Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <div class="p-4 bg-red-50 dark:bg-red-500/10 rounded-lg border border-red-200 dark:border-red-500/20 mb-4">
                    <p class="text-sm text-red-800 dark:text-red-300 leading-relaxed">
                        Menghapus kamus tahun <strong id="hapusTahunLabel">-</strong> akan menghapus:
                    </p>
                    <ul class="list-disc list-inside text-xs text-red-700 dark:text-red-400 mt-2 space-y-1 ml-2">
                        <li>Seluruh Item Kamus (<span id="hapusJumlahItem">0</span> item)</li>
                        <li>Kategori & Kriteria Kewenangan</li>
                        <li>Embedding AI</li>
                    </ul>
                    <p class="text-xs text-red-700 dark:text-red-400 mt-3 font-semibold">
                        Data yang sudah dihapus tidak dapat dikembalikan.
                    </p>
                </div>

                <form id="formHapusKamus" method="POST" action="">
                    @csrf
                    @method('DELETE')

                    <div class="mb-4">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Ketik tahun <strong id="hapusTahunLabel2">-</strong> untuk konfirmasi
                        </label>
                        <input type="number" 
                               name="konfirmasi_tahun" 
                               id="inputKonfirmasiTahun"
                               required
                               placeholder="Ketik tahun..."
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-red-500 focus:ring-1 focus:ring-red-500 outline-none">
                        <p class="text-[10px] text-slate-500 mt-1">Ketik persis sama dengan tahun yang muncul di atas.</p>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" 
                                onclick="closeDeleteModal()"
                                class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 rounded-lg transition">
                            Batal
                        </button>
                        <button type="submit" 
                                id="btnHapusKamus"
                                class="px-6 py-2 text-sm font-bold text-white bg-red-600 hover:bg-red-700 rounded-lg transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed"
                                disabled>
                            Hapus Permanen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // ===== MODAL BUKA =====
            function openBukaModal(tahun, totalItem) {
                const modal = document.getElementById('modal-buka');
                document.getElementById('buka-tahun').textContent = tahun;
                document.getElementById('buka-tahun-check').textContent = tahun;
                document.getElementById('form-buka').action = `/operator/bappeda/kamus-tahun/${tahun}/open`;
                document.querySelectorAll('.buka-check').forEach(c => c.checked = false);
                document.getElementById('buka-submit').disabled = true;

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => window.lucide && lucide.createIcons(), 100);
            }
            function closeBukaModal() {
                document.getElementById('modal-buka').classList.add('hidden');
                document.getElementById('modal-buka').classList.remove('flex');
            }
            document.querySelectorAll('.buka-check').forEach(chk => {
                chk.addEventListener('change', () => {
                    const all = document.querySelectorAll('.buka-check');
                    const allChecked = Array.from(all).every(c => c.checked);
                    document.getElementById('buka-submit').disabled = !allChecked;
                });
            });

            // ===== MODAL TUTUP =====
            function openTutupModal(tahun, totalItem, usulanCount, windowAkhir, siklusAktif) {
                const modal = document.getElementById('modal-tutup');
                document.getElementById('tutup-tahun').textContent = tahun;
                document.getElementById('tutup-tahun-confirm').textContent = tahun;
                
                document.getElementById('tutup-info').innerHTML = `
                    Terdapat <strong>${totalItem} item kamus</strong> dan <strong>${usulanCount} usulan warga</strong> untuk tahun ${tahun}.
                `;
                
                document.getElementById('form-tutup').action = `/operator/bappeda/kamus-tahun/${tahun}/close`;
                document.getElementById('tutup-confirm-input').value = '';
                document.getElementById('tutup-submit').disabled = true;

                const warningEl    = document.getElementById('tutup-siklus-warning');
                const alasanWrap   = document.getElementById('tutup-alasan-wrapper');
                const alasanInput  = document.getElementById('tutup-alasan-input');

                if (siklusAktif && windowAkhir) {
                    document.getElementById('tutup-siklus-info').innerHTML =
                        `Window input siklus tahun <strong>${tahun}</strong> masih berjalan hingga <strong>${windowAkhir}</strong>. ` +
                        `Menutup kamus sekarang akan membuat warga <strong>TIDAK BISA</strong> submit usulan, ` +
                        `padahal periode perencanaan masih berlangsung.`;

                    warningEl.classList.remove('hidden');
                    alasanWrap.classList.remove('hidden');
                    alasanInput.required = true;
                } else {
                    warningEl.classList.add('hidden');
                    alasanWrap.classList.add('hidden');
                    alasanInput.required = false;
                    alasanInput.value = '';
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => window.lucide && lucide.createIcons(), 100);
            }

            function closeTutupModal() {
                document.getElementById('modal-tutup').classList.add('hidden');
                document.getElementById('modal-tutup').classList.remove('flex');
            }

            function __checkTutupValidity() {
                const confirmInput = document.getElementById('tutup-confirm-input');
                const alasanInput  = document.getElementById('tutup-alasan-input');
                const alasanWrap   = document.getElementById('tutup-alasan-wrapper');
                const submitBtn    = document.getElementById('tutup-submit');
                const targetYear   = document.getElementById('tutup-tahun-confirm').textContent.trim();

                const tahunValid  = confirmInput.value.trim() === targetYear;
                const alasanWajib = !alasanWrap.classList.contains('hidden');
                const alasanValid = !alasanWajib || alasanInput.value.trim().length >= 10;

                submitBtn.disabled = !(tahunValid && alasanValid);
            }

            document.getElementById('tutup-confirm-input')?.addEventListener('input', __checkTutupValidity);
            document.getElementById('tutup-alasan-input')?.addEventListener('input', __checkTutupValidity);

            // ===== MODAL REVERT =====
            function openRevertModal(tahun) {
                const modal = document.getElementById('modal-revert');
                document.getElementById('revert-tahun-title').textContent = tahun;
                document.getElementById('revert-tahun-confirm').textContent = tahun;
                document.getElementById('form-revert').action = `/operator/bappeda/kamus-tahun/${tahun}/revert`;
                document.getElementById('revert-confirm-input').value = '';
                document.getElementById('revert-alasan').value = '';
                document.getElementById('revert-submit').disabled = true;

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => window.lucide && lucide.createIcons(), 100);
            }
            function closeRevertModal() {
                document.getElementById('modal-revert').classList.add('hidden');
                document.getElementById('modal-revert').classList.remove('flex');
            }
            document.getElementById('revert-confirm-input')?.addEventListener('input', function () {
                const target = document.getElementById('revert-tahun-confirm').textContent.trim();
                document.getElementById('revert-submit').disabled = this.value.trim() !== target;
            });

            // ===== MODAL HAPUS =====
            let currentHapusTahun = null;

            function openDeleteModal(tahun, totalItem) {
                currentHapusTahun = tahun;
                document.getElementById('hapusTahunLabel').textContent = tahun;
                document.getElementById('hapusTahunLabel2').textContent = tahun;
                document.getElementById('hapusJumlahItem').textContent = totalItem;
                document.getElementById('inputKonfirmasiTahun').value = '';
                document.getElementById('btnHapusKamus').disabled = true;
                document.getElementById('formHapusKamus').action = '/operator/bappeda/kamus-tahun/' + tahun;
                
                const modal = document.getElementById('modalHapusKamus');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => window.lucide && lucide.createIcons(), 100);
            }

            function closeDeleteModal() {
                document.getElementById('modalHapusKamus').classList.add('hidden');
                document.getElementById('modalHapusKamus').classList.remove('flex');
                currentHapusTahun = null;
            }

            document.getElementById('inputKonfirmasiTahun')?.addEventListener('input', function() {
                const cocok = parseInt(this.value) === currentHapusTahun;
                document.getElementById('btnHapusKamus').disabled = !cocok;
            });
        </script>
    @endpush
</x-layouts.operator>