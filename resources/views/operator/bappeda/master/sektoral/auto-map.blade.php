<x-layouts.operator title="Auto-Map Sektoral — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="sektoral">
    <div x-data="autoMapManager({{ json_encode($progress) }})" x-init="init()">

        {{-- HEADER --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('operator.bappeda.sektoral.mapping') }}" class="text-sm font-semibold text-primary-600 hover:underline flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Mapping Manual
                </a>
            </div>
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Auto-Map Sektoral</h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Usulan pemetaan otomatis dataset ke kategori usulan (embedding + AI rerank).</p>
                </div>
                <button type="button" @click="openAutoMapModal()" :disabled="progress.status === 'RUNNING'"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed text-white px-4 py-2 text-sm font-semibold transition whitespace-nowrap">
                    <i data-lucide="sparkles" class="w-4 h-4"></i>
                    Jalankan Auto-Map
                </button>
            </div>
        </div>

        {{-- ALERTS --}}
        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="{{ session('alert_title') ?? 'Berhasil!' }}">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif
        @if (session('warning'))
            <x-alert type="warning" class="mb-4" title="Perhatian">{{ session('warning') }}</x-alert>
        @endif

        {{-- STATS --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5">
                <div class="text-xs font-bold text-amber-500 uppercase tracking-widest mb-1">Perlu Review</div>
                <div class="text-3xl font-bold text-slate-900 dark:text-white">{{ $stats['pending'] }}</div>
                <div class="text-xs text-slate-500 mt-1">Usulan menunggu persetujuan</div>
            </div>
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5">
                <div class="text-xs font-bold text-emerald-500 uppercase tracking-widest mb-1">Disetujui</div>
                <div class="text-3xl font-bold text-slate-900 dark:text-white">{{ $stats['approved'] }}</div>
                <div class="text-xs text-slate-500 mt-1">Sudah masuk ke mapping</div>
            </div>
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5">
                <div class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1">Ditolak</div>
                <div class="text-3xl font-bold text-slate-900 dark:text-white">{{ $stats['rejected'] }}</div>
                <div class="text-xs text-slate-500 mt-1">Disimpan sebagai audit trail</div>
            </div>
        </div>

        {{-- PROGRESS --}}
        <div x-show="progress.status === 'RUNNING' || progress.status === 'FAILED'" x-cloak x-transition
            class="mb-6 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
            <div class="flex justify-between items-center mb-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Status Auto-Map</h3>
                <div class="flex items-center gap-3">
                    <span class="text-sm font-bold" :class="progress.status === 'FAILED' ? 'text-red-500' : 'text-primary-500'"
                        x-text="progress.status + ' (' + progress.percentage + '%)'"></span>
                    {{-- TOMBOL BATALKAN (hanya saat RUNNING) --}}
                    <form method="POST" action="{{ route('operator.bappeda.sektoral.auto-map.cancel') }}"
                        x-show="progress.status === 'RUNNING'" x-cloak @submit="stopPollingBeforeSubmit()">
                        @csrf
                        <button type="submit" class="px-3 py-1 bg-red-100 text-red-700 text-xs font-bold rounded hover:bg-red-200 transition">
                            Batalkan
                        </button>
                    </form>
                </div>
            </div>
            <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-4 mb-2 overflow-hidden">
                <div class="h-4 rounded-full transition-all duration-500"
                    :class="progress.status === 'FAILED' ? 'bg-red-500' : 'bg-primary-600'"
                    :style="`width: ${progress.percentage}%`"></div>
            </div>
            <p class="text-sm font-semibold text-slate-700 dark:text-slate-300" x-text="progress.message"></p>
        </div>

        {{-- CARD: DIBATALKAN --}}
        <div x-show="progress.status === 'CANCELLED'" x-cloak x-transition
            class="mb-6 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-xl p-6 flex items-start gap-4">
            <div class="p-2 bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 rounded-full flex-shrink-0">
                <i data-lucide="x-circle" class="w-6 h-6"></i>
            </div>
            <div class="flex-1">
                <h3 class="text-lg font-bold text-amber-800 dark:text-amber-400">Auto-Map Dibatalkan</h3>
                <p class="text-sm text-amber-700 dark:text-amber-300 mt-1" x-text="progress.message || 'Proses auto-map telah dihentikan oleh pengguna.'"></p>
                <p class="text-xs text-amber-600 dark:text-amber-500 mt-2 opacity-80">
                    Anda bisa memulai auto-map baru kapan saja.
                </p>
            </div>
        </div>

        {{-- TABS --}}
        <div class="mb-4 border-b border-slate-200 dark:border-slate-700">
            <div class="flex gap-2">
                <a href="{{ route('operator.bappeda.sektoral.auto-map.index', ['status' => 'PENDING']) }}"
                    class="px-4 py-2 text-sm font-bold border-b-2 transition {{ $status === 'PENDING' ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                    Perlu Review ({{ $stats['pending'] }})
                </a>
                <a href="{{ route('operator.bappeda.sektoral.auto-map.index', ['status' => 'APPROVED']) }}"
                    class="px-4 py-2 text-sm font-bold border-b-2 transition {{ $status === 'APPROVED' ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                    Disetujui ({{ $stats['approved'] }})
                </a>
                <a href="{{ route('operator.bappeda.sektoral.auto-map.index', ['status' => 'REJECTED']) }}"
                    class="px-4 py-2 text-sm font-bold border-b-2 transition {{ $status === 'REJECTED' ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                    Ditolak ({{ $stats['rejected'] }})
                </a>
            </div>
        </div>

        @if($status === 'PENDING' && $stats['pending'] > 0)
        {{-- BULK ACTIONS --}}
        <div class="mb-4 flex flex-wrap gap-2">
            <form method="POST" action="{{ route('operator.bappeda.sektoral.auto-map.approve-all') }}"
                onsubmit="return confirm('Approve semua {{ $stats['pending'] }} suggestion? Yang konflik dengan manual akan dilewati.')" class="m-0">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 text-sm font-semibold transition">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    Approve Semua (Skip Conflict)
                </button>
            </form>
            <form method="POST" action="{{ route('operator.bappeda.sektoral.auto-map.reject-all') }}"
                onsubmit="return confirm('Reject semua {{ $stats['pending'] }} suggestion?')" class="m-0">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold transition">
                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                    Reject Semua
                </button>
            </form>
        </div>
        @endif

        {{-- TABLE --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Dataset</th>
                            <th class="px-4 py-3">Kategori Usulan</th>
                            <th class="px-4 py-3 text-center">Relevansi</th>
                            <th class="px-4 py-3">Alasan AI</th>
                            <th class="px-4 py-3 text-center w-44">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @forelse($suggestions as $s)
                            @php
                                $hasConflict = in_array($s->id, $conflictIds ?? []);
                                $scoreColor = $s->relevansi >= 80 ? 'emerald' : ($s->relevansi >= 60 ? 'amber' : 'slate');
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-3 align-top">
                                    <div class="font-bold text-slate-900 dark:text-white text-sm">{{ $s->dataset?->nama ?? '(dataset dihapus)' }}</div>
                                    @if($hasConflict)
                                        <span class="inline-block mt-1 text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400">
                                            ⚠ Konflik Manual
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top text-sm text-slate-700 dark:text-slate-300">
                                    {{ $s->kategoriItem?->nama_kategori ?? '(kategori dihapus)' }}
                                </td>
                                <td class="px-4 py-3 align-top text-center">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-{{ $scoreColor }}-100 text-{{ $scoreColor }}-700 dark:bg-{{ $scoreColor }}-500/20 dark:text-{{ $scoreColor }}-400">
                                        {{ $s->relevansi }}%
                                    </span>
                                </td>
                                <td class="px-4 py-3 align-top text-xs text-slate-600 dark:text-slate-400 italic max-w-xs">
                                    {{ $s->ai_alasan ?? '-' }}
                                </td>
                                <td class="px-4 py-3 align-top text-center">
                                    @if($s->status_approval === 'PENDING')
                                        <div class="flex flex-col gap-1.5">
                                            <form method="POST" action="{{ route('operator.bappeda.sektoral.auto-map.approve', $s->id) }}"
                                                onsubmit="return {{ $hasConflict ? 'confirm(\'Sudah ada mapping untuk pair ini. Timpa mapping yang ada?\')' : 'true' }}" class="m-0">
                                                @csrf
                                                @if($hasConflict)
                                                    <input type="hidden" name="force" value="1">
                                                @endif
                                                <button type="submit" class="w-full text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg transition">
                                                    ✓ Approve
                                                </button>
                                            </form>
                                            <button type="button"
                                                @click="openEditSuggestion(@js(['id' => $s->id, 'relevansi' => $s->relevansi, 'ai_alasan' => $s->ai_alasan ?? '', 'dataset_nama' => $s->dataset?->nama ?? '-', 'kategori_nama' => $s->kategoriItem?->nama_kategori ?? '-']))"
                                                class="w-full text-xs font-bold bg-blue-50 hover:bg-blue-100 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400 px-3 py-1.5 rounded-lg transition">
                                                ✏ Edit
                                            </button>
                                            <form method="POST" action="{{ route('operator.bappeda.sektoral.auto-map.reject', $s->id) }}" class="m-0">
                                                @csrf
                                                <button type="submit" class="w-full text-xs font-bold bg-red-50 hover:bg-red-100 text-red-600 dark:bg-red-500/10 dark:text-red-400 px-3 py-1.5 rounded-lg transition">
                                                    ✗ Reject
                                                </button>
                                            </form>
                                        </div>
                                    @elseif($s->status_approval === 'APPROVED')
                                        <div class="flex flex-col gap-1.5">
                                            <div class="text-xs">
                                                <span class="font-bold text-emerald-600">✓ APPROVED</span>
                                                @if($s->reviewer)
                                                    <div class="text-[10px] text-slate-500 mt-0.5">oleh {{ $s->reviewer->name ?? '-' }}</div>
                                                @endif
                                            </div>
                                            <form method="POST" action="{{ route('operator.bappeda.sektoral.auto-map.cancel-approval', $s->id) }}"
                                                onsubmit="return confirm('Hapus mapping yang sudah di-approve dan kembalikan ke Perlu Review?')" class="m-0">
                                                @csrf
                                                <button type="submit" class="w-full text-xs font-bold bg-amber-50 hover:bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400 px-3 py-1.5 rounded-lg transition">
                                                    ↺ Batalkan Approval
                                                </button>
                                            </form>
                                        </div>
                                    @elseif($s->status_approval === 'REJECTED')
                                        <div class="flex flex-col gap-1.5">
                                            <div class="text-xs">
                                                <span class="font-bold text-slate-500">✗ REJECTED</span>
                                                @if($s->reviewer)
                                                    <div class="text-[10px] text-slate-500 mt-0.5">oleh {{ $s->reviewer->name ?? '-' }}</div>
                                                @endif
                                            </div>
                                            <form method="POST" action="{{ route('operator.bappeda.sektoral.auto-map.cancel-rejection', $s->id) }}"
                                                onsubmit="return confirm('Kembalikan suggestion ini ke Perlu Review?')" class="m-0">
                                                @csrf
                                                <button type="submit" class="w-full text-xs font-bold bg-blue-50 hover:bg-blue-100 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400 px-3 py-1.5 rounded-lg transition">
                                                    ↺ Kembalikan ke Review
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-12 text-center text-slate-500">
                                    @if($status === 'PENDING')
                                        <i data-lucide="sparkles" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                                        <p class="font-bold">Belum ada usulan untuk direview.</p>
                                        <p class="text-xs mt-1">Klik tombol "Jalankan Auto-Map" di atas untuk generate usulan.</p>
                                    @else
                                        <p class="italic">Tidak ada data.</p>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($suggestions->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-white/5">
                    {{ $suggestions->links() }}
                </div>
            @endif
        </div>

        {{-- MODAL: MODE AUTO-MAP --}}
        <div x-show="isAutoMapModalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm" style="display: none;">
            <div @click.away="closeAutoMapModal()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl w-full max-w-lg shadow-2xl max-h-[90vh] overflow-y-auto">
                <form method="POST" action="{{ route('operator.bappeda.sektoral.auto-map.trigger') }}">
                    @csrf
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02] sticky top-0 z-10">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Jalankan Auto-Map</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">Pilih cakupan dataset yang akan diproses.</p>
                    </div>
                    <div class="p-6 space-y-4">
                        {{-- Tahap 5C: Year Picker --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tahun Kamus</label>
                            <select name="tahun_kamus" x-model.number="autoMapForm.tahunKamus"
                                class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">
                                @foreach($tahunList as $th)
                                    <option value="{{ $th }}" {{ $th == $tahunKamus ? 'selected' : '' }}>{{ $th }}</option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-slate-500 mt-1">
                                Menentukan kategori kamus yang dipakai. Kalau mengubah tahun, <strong>refresh halaman dengan ?tahun=YYYY</strong> setelah selesai untuk melihat hasil tahun tsb.
                            </p>
                        </div>

                        {{-- Mode select --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Mode</label>
                            <select name="mode" x-model="autoMapForm.mode" @change="onAutoMapModeChange()"
                                class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="all">Semua Dataset ({{ $allDatasets->count() }})</option>
                                <option value="opd">Per OPD / Produsen Data ({{ $allOpds->count() }})</option>
                                <option value="dataset">Per Dataset Spesifik ({{ $allDatasets->count() }})</option>
                                <option value="kategori">Per Kategori Spesifik ({{ $allKategoris->count() }})</option>
                            </select>
                        </div>

                        {{-- OPD select (visible if mode = opd) --}}
                        <div x-show="autoMapForm.mode === 'opd'" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih OPD / Produsen Data</label>
                            <select x-ref="modalOpdSelect" class="w-full">
                                <option value="">-- Cari OPD --</option>
                                @foreach($allOpds as $opd)
                                    <option value="{{ $opd->id }}">{{ $opd->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Dataset select (visible if mode = dataset) --}}
                        <div x-show="autoMapForm.mode === 'dataset'" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Dataset</label>
                            <select x-ref="modalDatasetSelect" class="w-full">
                                <option value="">-- Cari Dataset --</option>
                                @foreach($allDatasets as $ds)
                                    <option value="{{ $ds->id }}">{{ $ds->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Kategori select (visible if mode = kategori) --}}
                        <div x-show="autoMapForm.mode === 'kategori'" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Kategori</label>
                            <select x-ref="modalKategoriSelect" class="w-full">
                                <option value="">-- Cari Kategori --</option>
                                @foreach($allKategoris as $kat)
                                    <option value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </div>

                        <input type="hidden" name="specific_id" x-model="autoMapForm.specificId">

                        {{-- Min score --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Min Score (0-100)</label>
                            <input type="number" name="min_score" x-model.number="autoMapForm.minScore" min="0" max="100"
                                class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">
                            <p class="text-[10px] text-slate-500 mt-1">Hanya suggestion dengan skor ≥ nilai ini yang disimpan. Default: 60.</p>
                        </div>

                        {{-- Skip embedded --}}
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" name="skip_embedded" value="1" x-model="autoMapForm.skipEmbedded" class="mt-0.5 rounded border-slate-300 dark:border-white/10">
                            <div>
                                <span class="text-sm font-semibold text-slate-700 dark:text-slate-300">Skip Embedding</span>
                                <p class="text-[10px] text-slate-500">Lewati tahap embedding (hanya rerank). Hanya aman jika embedding sudah lengkap sebelumnya.</p>
                            </div>
                        </label>
                    </div>
                    <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2 bg-slate-50 dark:bg-white/[0.02] sticky bottom-0">
                        <button type="button" @click="closeAutoMapModal()" class="px-4 py-2 bg-slate-100 dark:bg-white/5 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-lg hover:bg-slate-200 dark:hover:bg-white/10 transition">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold rounded-lg transition">
                            Jalankan →
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: EDIT SUGGESTION --}}
        <div x-show="isEditModalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm" style="display: none;">
            <div @click.away="closeEditModal()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl w-full max-w-md shadow-2xl">
                <form @submit.prevent="submitEditSuggestion()">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit Suggestion AI</h3>
                        <p class="text-sm text-slate-600 dark:text-slate-400 mt-0.5" x-text="editForm.dataset_nama"></p>
                        <p class="text-xs text-slate-500 mt-0.5">Kategori: <strong class="text-primary-600 dark:text-primary-400" x-text="editForm.kategori_nama"></strong></p>
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Skor Relevansi (0-100)</label>
                            <input type="number" x-model.number="editForm.relevansi" min="0" max="100" required
                                class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Alasan / Catatan</label>
                            <textarea x-model="editForm.ai_alasan" rows="3" maxlength="2000" placeholder="Alasan mengapa relevan atau tidak..."
                                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500 transition-colors"></textarea>
                            <p class="text-[10px] text-slate-500 mt-1">Alasan akan dipakai sebagai catatan mapping saat di-approve.</p>
                        </div>
                    </div>
                    <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2 bg-slate-50 dark:bg-white/[0.02]">
                        <button type="button" @click="closeEditModal()" class="px-4 py-2 bg-slate-100 dark:bg-white/5 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-lg hover:bg-slate-200 dark:hover:bg-white/10 transition">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSaving" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 disabled:opacity-50 text-white text-sm font-semibold rounded-lg transition">
                            <span x-show="!isSaving">Simpan Perubahan</span>
                            <span x-show="isSaving">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        .ts-dropdown { z-index: 99999 !important; }
        .ts-wrapper .ts-control { min-height: 44px; border-radius: 0.5rem; border-color: #cbd5e1; background-color: #fff; }
        .dark .ts-wrapper .ts-control { border-color: rgba(255,255,255,0.1); background-color: #0F1115; color: #fff; }
    </style>
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        function autoMapManager(initialProgress) {
            return {
                progress: initialProgress,
                pollingInterval: null,

                // === STATE EDIT SUGGESTION (TAHAP 3) ===
                isEditModalOpen: false,
                isSaving: false,
                editForm: {
                    id: null,
                    dataset_nama: '',
                    kategori_nama: '',
                    relevansi: 50,
                    ai_alasan: ''
                },

                // === STATE MODAL MODE AUTO-MAP (TAHAP 4B) ===
                isAutoMapModalOpen: false,
                autoMapForm: {
                    mode: 'all',
                    specificId: '',
                    tahunKamus: {{ $tahunKamus }},
                    minScore: 60,
                    skipEmbedded: false
                },
                modalOpdSelect: null,
                modalDatasetSelect: null,
                modalKategoriSelect: null,

                init() {
                    if (this.progress && this.progress.status === 'RUNNING') {
                        this.startPolling();
                        fetch('{{ route('operator.bappeda.sektoral.auto-map.run-worker') }}')
                            .catch(e => console.log(e));
                    }
                },

                stopPollingBeforeSubmit() {
                    if (this.pollingInterval) {
                        clearInterval(this.pollingInterval);
                        this.pollingInterval = null;
                    }
                },

                startPolling() {
                    this.pollingInterval = setInterval(() => {
                        fetch('{{ route('operator.bappeda.sektoral.auto-map.progress') }}')
                            .then(res => res.json())
                            .then(data => {
                                this.progress = data;
                                if (data.status !== 'RUNNING') {
                                    clearInterval(this.pollingInterval);
                                    if (['COMPLETED', 'FAILED', 'CANCELLED'].includes(data.status)) {
                                        setTimeout(() => { window.location.reload(); }, 1500);
                                    }
                                }
                            });
                    }, 3000);
                },

                // === EDIT SUGGESTION ===
                openEditSuggestion(data) {
                    this.editForm = {
                        id: data.id,
                        dataset_nama: data.dataset_nama,
                        kategori_nama: data.kategori_nama,
                        relevansi: data.relevansi,
                        ai_alasan: data.ai_alasan || ''
                    };
                    this.isEditModalOpen = true;
                },

                closeEditModal() {
                    this.isEditModalOpen = false;
                    this.editForm = {
                        id: null,
                        dataset_nama: '',
                        kategori_nama: '',
                        relevansi: 50,
                        ai_alasan: ''
                    };
                },

                async submitEditSuggestion() {
                    if (this.isSaving || !this.editForm.id) return;
                    this.isSaving = true;

                    try {
                        const res = await fetch(`{{ url('/operator/bappeda/master/sektoral/auto-map') }}/${this.editForm.id}/update`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                relevansi: parseInt(this.editForm.relevansi) || 0,
                                ai_alasan: this.editForm.ai_alasan || null
                            })
                        });

                        const data = await res.json();

                        if (res.ok && data.success) {
                            this.closeEditModal();
                            window.location.reload();
                        } else {
                            alert(data.message || 'Gagal menyimpan perubahan.');
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Terjadi kesalahan saat menyimpan. Coba lagi.');
                    } finally {
                        this.isSaving = false;
                    }
                },

                // === MODAL MODE AUTO-MAP (TAHAP 4B) ===
                openAutoMapModal() {
                    this.autoMapForm = {
                        mode: 'all',
                        specificId: '',
                        tahunKamus: {{ $tahunKamus }},
                        minScore: 60,
                        skipEmbedded: false
                    };
                    this.isAutoMapModalOpen = true;

                    setTimeout(() => {
                        if (!this.modalOpdSelect && this.$refs.modalOpdSelect) {
                            this.modalOpdSelect = new TomSelect(this.$refs.modalOpdSelect, {
                                create: false,
                                sortField: { field: 'text', direction: 'asc' },
                                placeholder: 'Cari OPD...',
                                dropdownParent: 'body',
                                onChange: (v) => {
                                    if (this.autoMapForm.mode === 'opd') {
                                        this.autoMapForm.specificId = v;
                                    }
                                }
                            });
                        }
                        if (!this.modalDatasetSelect && this.$refs.modalDatasetSelect) {
                            this.modalDatasetSelect = new TomSelect(this.$refs.modalDatasetSelect, {
                                create: false,
                                sortField: { field: 'text', direction: 'asc' },
                                placeholder: 'Cari dataset...',
                                dropdownParent: 'body',
                                onChange: (v) => {
                                    if (this.autoMapForm.mode === 'dataset') {
                                        this.autoMapForm.specificId = v;
                                    }
                                }
                            });
                        }
                        if (!this.modalKategoriSelect && this.$refs.modalKategoriSelect) {
                            this.modalKategoriSelect = new TomSelect(this.$refs.modalKategoriSelect, {
                                create: false,
                                sortField: { field: 'text', direction: 'asc' },
                                placeholder: 'Cari kategori...',
                                dropdownParent: 'body',
                                onChange: (v) => {
                                    if (this.autoMapForm.mode === 'kategori') {
                                        this.autoMapForm.specificId = v;
                                    }
                                }
                            });
                        }
                    }, 200);
                },

                closeAutoMapModal() {
                    this.isAutoMapModalOpen = false;
                },

                onAutoMapModeChange() {
                    this.autoMapForm.specificId = '';
                    if (this.modalOpdSelect) this.modalOpdSelect.clear();
                    if (this.modalDatasetSelect) this.modalDatasetSelect.clear();
                    if (this.modalKategoriSelect) this.modalKategoriSelect.clear();
                }
            };
        }
    </script>
    @endpush
</x-layouts.operator>