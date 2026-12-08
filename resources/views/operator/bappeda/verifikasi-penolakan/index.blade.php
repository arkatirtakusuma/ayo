<x-layouts.operator title="Verifikasi Penolakan SKPD — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="verifikasi-penolakan">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Verifikasi Penolakan SKPD</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Penolakan usulan oleh SKPD — perlu diverifikasi Bappeda dalam 7 hari kalender.
        </p>
    </div>

    {{-- Stat --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Menunggu Verifikasi', 'value' => $stats['menunggu'], 'icon' => 'clock', 'color' => 'amber', 'alert' => $stats['menunggu'] > 0],
                ['label' => 'Selesai Diverifikasi', 'value' => $stats['selesai'], 'icon' => 'check-circle-2', 'color' => 'emerald'],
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

    {{-- Tab --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-3 mb-4 flex gap-2">
        <a href="{{ route('operator.bappeda.verifikasi-penolakan', ['tab' => 'menunggu']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'menunggu' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Menunggu ({{ $stats['menunggu'] }})
        </a>
        <a href="{{ route('operator.bappeda.verifikasi-penolakan', ['tab' => 'selesai']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'selesai' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Selesai ({{ $stats['selesai'] }})
        </a>
    </div>

    {{-- List --}}
    @if ($penolakan->isEmpty())
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                <i data-lucide="check-circle-2" class="w-8 h-8 text-emerald-400"></i>
            </div>
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Tidak ada penolakan</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada penolakan SKPD dalam kategori ini.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($penolakan as $p)
                @php
                    $penerusan = $p->usulan?->penerusanSkpd()->orderByDesc('urutan')->first();
                    $isMenunggu = $p->usulan?->status->value === 'DITOLAK_SKPD';
                    $color = $isMenunggu ? 'amber' : 'emerald';
                @endphp
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden border-l-4 border-l-{{ $color }}-500">
                    <div class="p-4 border-b border-slate-100 dark:border-white/5 flex items-start justify-between gap-3 flex-wrap">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1 flex-wrap">
                                <span class="font-mono text-xs text-slate-900 dark:text-white">{{ $p->usulan?->kode_ayo }}</span>
                                <span class="text-[10px] font-semibold bg-{{ $color }}-100 dark:bg-{{ $color }}-500/15 text-{{ $color }}-800 dark:text-{{ $color }}-300 px-2 py-0.5 rounded-full">
                                    {{ str_replace('_', ' ', $p->alasan->value) }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">"{{ $p->usulan?->permasalahan }}"</p>
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50 dark:bg-white/[0.02] grid md:grid-cols-3 gap-3 text-xs">
                        <div>
                            <div class="text-slate-500 mb-0.5">Ditolak oleh</div>
                            <div class="text-slate-900 dark:text-white font-medium">{{ $penerusan?->skpd?->nama }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500 mb-0.5">SKPD Saran</div>
                            <div class="text-slate-900 dark:text-white">{{ $p->skpdSaran?->nama ?? '— tidak ada saran —' }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500 mb-0.5">Ditolak pada</div>
                            <div class="text-slate-900 dark:text-white">{{ $p->ditolak_pada->format('d M Y, H:i') }}</div>
                        </div>
                    </div>

                    <div class="p-4">
                        <div class="mb-2">
                            <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider">Catatan SKPD</span>
                            <p class="text-sm text-slate-700 dark:text-slate-300">{{ $p->catatan }}</p>
                        </div>
                    </div>

                    @if ($isMenunggu)
                        <div class="p-4 border-t border-slate-200 dark:border-white/5">
                            <details>
                                <summary class="cursor-pointer text-sm font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300 inline-flex items-center gap-1.5">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                    Verifikasi Penolakan Ini
                                </summary>
                                <form method="POST" action="{{ route('operator.bappeda.verifikasi-penolakan.proses', $p->id) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <div class="grid md:grid-cols-3 gap-2">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="keputusan" value="VALID_RE_ROUTING" class="sr-only peer" required {{ ! $p->id_skpd_saran ? 'disabled' : '' }}>
                                            <div class="rounded-lg border-2 border-slate-200 dark:border-white/10 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 dark:peer-checked:bg-emerald-500/10 p-3 text-center transition {{ ! $p->id_skpd_saran ? 'opacity-50 cursor-not-allowed' : '' }}">
                                                <i data-lucide="arrow-right-circle" class="w-5 h-5 mx-auto text-emerald-600 mb-1"></i>
                                                <div class="text-xs font-semibold text-slate-900 dark:text-white">Valid — Re-routing</div>
                                                <div class="text-[10px] text-slate-500">Teruskan ke SKPD saran</div>
                                                @if (! $p->id_skpd_saran)
                                                    <div class="text-[9px] text-red-500 mt-1">Tidak ada saran</div>
                                                @endif
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="keputusan" value="VALID_REKAP_KOTA" class="sr-only peer">
                                            <div class="rounded-lg border-2 border-slate-200 dark:border-white/10 peer-checked:border-blue-500 peer-checked:bg-blue-50 dark:peer-checked:bg-blue-500/10 p-3 text-center transition">
                                                <i data-lucide="inbox" class="w-5 h-5 mx-auto text-blue-600 mb-1"></i>
                                                <div class="text-xs font-semibold text-slate-900 dark:text-white">Valid — Rekap Kota</div>
                                                <div class="text-[10px] text-slate-500">Masuk Rekap Kota</div>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="keputusan" value="TIDAK_VALID" class="sr-only peer">
                                            <div class="rounded-lg border-2 border-slate-200 dark:border-white/10 peer-checked:border-red-500 peer-checked:bg-red-50 dark:peer-checked:bg-red-500/10 p-3 text-center transition">
                                                <i data-lucide="undo-2" class="w-5 h-5 mx-auto text-red-600 mb-1"></i>
                                                <div class="text-xs font-semibold text-slate-900 dark:text-white">Tidak Valid</div>
                                                <div class="text-[10px] text-slate-500">Kembali ke SKPD asal</div>
                                            </div>
                                        </label>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                            Catatan Verifikasi <span class="text-red-500">*</span>
                                        </label>
                                        <textarea name="catatan_verifikasi" rows="3" required minlength="10" maxlength="1000"
                                                  class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500"
                                                  placeholder="Jelaskan alasan keputusan...">{{ old('catatan_verifikasi') }}</textarea>
                                    </div>
                                    <button type="submit" class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition">
                                        Kirim Keputusan
                                    </button>
                                </form>
                            </details>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($penolakan->hasPages())
            <div class="mt-4">{{ $penolakan->appends(request()->query())->links() }}</div>
        @endif
    @endif

</x-layouts.operator>