<x-layouts.operator title="Verifikasi Bukti — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="verifikasi-bukti">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Verifikasi Bukti Dukung</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Bukti dukung yang diunggah SKPD — menunggu validasi Bappeda.
        </p>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Menunggu', 'value' => $stats['menunggu'], 'icon' => 'clock', 'color' => 'amber', 'alert' => $stats['menunggu'] > 0],
                ['label' => 'Valid', 'value' => $stats['valid'], 'icon' => 'check-circle-2', 'color' => 'emerald'],
                ['label' => 'Perlu Perbaikan', 'value' => $stats['perbaikan'], 'icon' => 'edit', 'color' => 'sky'],
                ['label' => 'Tidak Valid', 'value' => $stats['tidak_valid'], 'icon' => 'x-circle', 'color' => 'red'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-8 h-8 rounded-lg bg-{{ $card['color'] }}-500/10 flex items-center justify-center">
                        <i data-lucide="{{ $card['icon'] }}" class="w-4 h-4 text-{{ $card['color'] }}-600 dark:text-{{ $card['color'] }}-400"></i>
                    </div>
                    @if (!empty($card['alert']))
                        <span class="w-2 h-2 rounded-full bg-{{ $card['color'] }}-500 animate-pulse"></span>
                    @endif
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $card['value'] }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-500 mt-0.5">{{ $card['label'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Filter tab --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-3 mb-4 flex flex-wrap items-center gap-2">
        @foreach (['menunggu' => 'Menunggu', 'valid' => 'Valid', 'perbaikan' => 'Perlu Perbaikan', 'tidak_valid' => 'Tidak Valid'] as $key => $label)
            <a href="{{ route('operator.bappeda.verifikasi-bukti', ['tab' => $key]) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === $key ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
                {{ $label }} ({{ $stats[$key] }})
            </a>
        @endforeach
    </div>

    {{-- List --}}
    @if ($bukti->isEmpty())
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                <i data-lucide="check-circle-2" class="w-8 h-8 text-emerald-400"></i>
            </div>
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Tidak ada bukti</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada bukti dukung dalam kategori ini.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($bukti as $b)
                @php
                    $color = match ($b->status_verifikasi->value) {
                        'VALID' => 'emerald',
                        'PERLU_PERBAIKAN' => 'sky',
                        'TIDAK_VALID' => 'red',
                        default => 'amber',
                    };
                @endphp
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden border-l-4 border-l-{{ $color }}-500">
                    {{-- Header --}}
                    <div class="p-4 border-b border-slate-100 dark:border-white/5 flex items-start justify-between gap-3 flex-wrap">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1 flex-wrap">
                                <span class="font-mono text-xs text-slate-900 dark:text-white">{{ $b->penerusan?->usulan?->kode_ayo }}</span>
                                <span class="text-[10px] font-semibold bg-{{ $color }}-100 dark:bg-{{ $color }}-500/15 text-{{ $color }}-800 dark:text-{{ $color }}-300 px-2 py-0.5 rounded-full">
                                    {{ str_replace('_', ' ', $b->status_verifikasi->value) }}
                                </span>
                                <span class="text-[10px] text-slate-500">Versi {{ $b->versi }}</span>
                            </div>
                            <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-1">"{{ $b->penerusan?->usulan?->permasalahan }}"</p>
                        </div>
                    </div>

                    {{-- Body: Info --}}
                    <div class="p-4 bg-slate-50 dark:bg-white/[0.02] grid md:grid-cols-3 gap-3 text-xs">
                        <div>
                            <div class="text-slate-500 dark:text-slate-500 mb-0.5">Dari SKPD</div>
                            <div class="text-slate-900 dark:text-white font-medium">{{ $b->penerusan?->skpd?->nama }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500 dark:text-slate-500 mb-0.5">Asal Usulan</div>
                            <div class="text-slate-900 dark:text-white">{{ $b->penerusan?->usulan?->wilayah?->nama }}</div>
                            <div class="text-[10px] text-slate-500">{{ $b->penerusan?->usulan?->wilayah?->induk?->nama }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500 dark:text-slate-500 mb-0.5">Diunggah</div>
                            <div class="text-slate-900 dark:text-white">{{ $b->uploaded_at->format('d M Y, H:i') }}</div>
                            <div class="text-[10px] text-slate-500">oleh {{ $b->uploader?->name ?? 'SKPD' }}</div>
                        </div>
                    </div>

                    {{-- Bukti --}}
                    <div class="p-4">
                        <div class="mb-2">
                            <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-500 uppercase tracking-wider">Path Bukti</span>
                            <p class="text-sm font-mono text-slate-900 dark:text-white break-all">{{ $b->path }}</p>
                        </div>
                        @if ($b->keterangan)
                            <div>
                                <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-500 uppercase tracking-wider">Keterangan</span>
                                <p class="text-sm text-slate-700 dark:text-slate-300 italic">{{ $b->keterangan }}</p>
                            </div>
                        @endif
                        @if ($b->catatan_verifikasi)
                            <div class="mt-2 pt-2 border-t border-slate-200 dark:border-white/5">
                                <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-500 uppercase tracking-wider">Catatan Bappeda Sebelumnya</span>
                                <p class="text-xs text-slate-700 dark:text-slate-300">{{ $b->catatan_verifikasi }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Aksi verifikasi (kalau MENUNGGU) --}}
                    @if ($b->status_verifikasi->value === 'MENUNGGU')
                        <div class="p-4 border-t border-slate-200 dark:border-white/5">
                            <details>
                                <summary class="cursor-pointer text-sm font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300 inline-flex items-center gap-1.5">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                    Verifikasi Bukti Ini
                                </summary>
                                <form method="POST" action="{{ route('operator.bappeda.verifikasi-bukti.proses', $b->id) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <div class="grid grid-cols-3 gap-2">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="hasil" value="VALID" class="sr-only peer" required>
                                            <div class="rounded-lg border-2 border-slate-200 dark:border-white/10 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 dark:peer-checked:bg-emerald-500/10 p-3 text-center transition">
                                                <i data-lucide="check-circle-2" class="w-5 h-5 mx-auto text-emerald-600 mb-1"></i>
                                                <div class="text-xs font-semibold text-slate-900 dark:text-white">Valid</div>
                                                <div class="text-[10px] text-slate-500">Bukti memadai</div>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="hasil" value="PERLU_PERBAIKAN" class="sr-only peer">
                                            <div class="rounded-lg border-2 border-slate-200 dark:border-white/10 peer-checked:border-sky-500 peer-checked:bg-sky-50 dark:peer-checked:bg-sky-500/10 p-3 text-center transition">
                                                <i data-lucide="edit" class="w-5 h-5 mx-auto text-sky-600 mb-1"></i>
                                                <div class="text-xs font-semibold text-slate-900 dark:text-white">Perbaikan</div>
                                                <div class="text-[10px] text-slate-500">Minta unggah ulang</div>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="hasil" value="TIDAK_VALID" class="sr-only peer">
                                            <div class="rounded-lg border-2 border-slate-200 dark:border-white/10 peer-checked:border-red-500 peer-checked:bg-red-50 dark:peer-checked:bg-red-500/10 p-3 text-center transition">
                                                <i data-lucide="x-circle" class="w-5 h-5 mx-auto text-red-600 mb-1"></i>
                                                <div class="text-xs font-semibold text-slate-900 dark:text-white">Tidak Valid</div>
                                                <div class="text-[10px] text-slate-500">LEWAT_SLA</div>
                                            </div>
                                        </label>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                            Catatan <span class="text-[10px] text-slate-500">(wajib untuk Perbaikan / Tidak Valid)</span>
                                        </label>
                                        <textarea name="catatan" rows="2" maxlength="1000"
                                                  class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500"></textarea>
                                    </div>
                                    <button type="submit" class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition">
                                        Kirim Verifikasi
                                    </button>
                                </form>
                            </details>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($bukti->hasPages())
            <div class="mt-4">{{ $bukti->appends(request()->query())->links() }}</div>
        @endif
    @endif

</x-layouts.operator>