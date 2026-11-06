<x-layouts.operator title="Rekap {{ label_wilayah_induk() }} — AYO" active-menu="rekap-kota">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">
            {{ session('sukses') }}
        </x-alert>
    @endif

    @if (session('error'))
        <x-alert type="error" class="mb-4" title="Terjadi Kesalahan">
            {{ session('error') }}
        </x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="error" class="mb-4" title="Validasi Gagal">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Rekap {{ label_wilayah_induk() }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Daftar usulan yang masuk ke Rekap {{ label_wilayah_induk() }} (Ditolak SKPD atau Lewat SLA) dan penentuan kelayakan Musrenbang Rekap {{ label_wilayah_induk() }}.
        </p>
    </div>

    {{-- Stat --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Total Rekap', 'value' => $stats['total_masuk_rekap'] ?? 0, 'icon' => 'inbox', 'color' => 'blue'],
                ['label' => 'Layak Musrenbang', 'value' => $stats['layak_musrenbang'] ?? 0, 'icon' => 'check-circle-2', 'color' => 'emerald'],
                ['label' => 'Belum Diputuskan', 'value' => $stats['belum_diputuskan'] ?? 0, 'icon' => 'clock', 'color' => 'amber'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-8 h-8 rounded-lg bg-{{ $card['color'] }}-500/10 flex items-center justify-center">
                        <i data-lucide="{{ $card['icon'] }}" class="w-4 h-4 text-{{ $card['color'] }}-600 dark:text-{{ $card['color'] }}-400"></i>
                    </div>
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $card['value'] }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-500 mt-0.5">{{ $card['label'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Tab --}}
    @php
        $tabs = [
            'semua' => ['label' => 'Semua Rekap', 'count' => $stats['total_masuk_rekap'] ?? 0],
            'layak' => ['label' => 'Layak Musrenbang', 'count' => $stats['layak_musrenbang'] ?? 0],
            'belum' => ['label' => 'Belum Layak', 'count' => $stats['belum_diputuskan'] ?? 0],
        ];
    @endphp
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-3 mb-4 flex gap-2">
        @foreach ($tabs as $key => $tab)
            <a href="{{ route('operator.bappeda.rekap-kota', ['status' => $key]) }}"
               class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $status === $key ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
                {{ $tab['label'] }} ({{ $tab['count'] }})
            </a>
        @endforeach
    </div>

    {{-- List --}}
    @if ($rekap->isEmpty())
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
            </div>
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Belum ada data rekap</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada usulan pada kategori ini.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($rekap as $item)
                @php
                    $isLayak = $item->layak_musrenbang_kota;
                    $color = $isLayak ? 'emerald' : 'amber';
                @endphp
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden border-l-4 border-l-{{ $color }}-500">
                    <div class="p-4 border-b border-slate-100 dark:border-white/5 flex items-start justify-between gap-3 flex-wrap">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1 flex-wrap">
                                <span class="font-mono text-xs text-slate-900 dark:text-white">{{ $item->kode_ayo_snapshot }}</span>
                                <span class="text-[10px] font-semibold bg-{{ $color }}-100 dark:bg-{{ $color }}-500/15 text-{{ $color }}-800 dark:text-{{ $color }}-300 px-2 py-0.5 rounded-full">
                                    {{ $isLayak ? 'LAYAK MUSRENBANG' : 'BELUM LAYAK' }}
                                </span>
                                <span class="text-[10px] font-semibold bg-blue-100 dark:bg-blue-500/15 text-blue-800 dark:text-blue-300 px-2 py-0.5 rounded-full">
                                    {{ str_replace('_', ' ', $item->alasan_masuk->value) }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">"{{ $item->teks_usulan_snapshot }}"</p>
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50 dark:bg-white/[0.02] grid md:grid-cols-2 gap-3 text-xs">
                        <div>
                            <div class="text-slate-500 mb-0.5">SKPD Asal</div>
                            <div class="text-slate-900 dark:text-white font-medium">{{ $item->skpdAsal?->nama ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500 mb-0.5">Ditandai Pada</div>
                            <div class="text-slate-900 dark:text-white">{{ $item->ditandai_pada ? $item->ditandai_pada->format('d M Y, H:i') : '-' }}</div>
                        </div>
                    </div>

                    @if ($isLayak && $item->alasan_kelayakan)
                        <div class="p-4 border-t border-slate-200 dark:border-white/5">
                            @if ($item->alasan_kelayakan)
                                <div class="mb-3">
                                    <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider">Alasan Kelayakan</span>
                                    <p class="text-sm text-slate-700 dark:text-slate-300">{{ $item->alasan_kelayakan }}</p>
                                </div>
                            @endif
                            
                            <details>
                                {{-- TOMBOL BATALKAN (Hover Effect) --}}
                                <summary class="cursor-pointer text-sm font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 px-3 py-1.5 rounded-lg inline-flex items-center gap-1.5 transition-colors">
                                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                                    Batalkan Kelayakan
                                </summary>
                                
                                <form method="POST" action="{{ route('operator.bappeda.rekap-kota.batal-layak', $item->id) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                            Alasan Pembatalan <span class="text-red-500">*</span>
                                        </label>
                                        <textarea name="alasan_pembatalan" rows="2" required minlength="5" maxlength="500"
                                                class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-red-500"
                                                placeholder="Contoh: Salah pilih usulan, seharusnya masuk kategori lain..."></textarea>
                                    </div>
                                    {{-- TOMBOL KONFIRMASI (Warna Red-600 & Hover) --}}
                                    <button type="submit" class="w-full sm:w-auto rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-6 py-2 transition shadow-sm">
                                        Konfirmasi Pembatalan
                                    </button>
                                </form>
                            </details>
                        </div>
                    @endif

                    @if (!$isLayak)
                        <div class="p-4 border-t border-slate-200 dark:border-white/5">
                            <details>
                                <summary class="cursor-pointer text-sm font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300 inline-flex items-center gap-1.5">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                    Tandai Layak Musrenbang {{ label_wilayah_induk() }}
                                </summary>
                                <form method="POST" action="{{ route('operator.bappeda.rekap-kota.layak', $item->id) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                            Alasan Kelayakan <span class="text-red-500">*</span>
                                        </label>
                                        <textarea name="alasan_kelayakan" rows="2" required minlength="5" maxlength="500"
                                                  class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500"
                                                  placeholder="Contoh: Sesuai dengan prioritas pembangunan {{ label_wilayah_induk() }} {{ tahun_siklus_aktif() }}...">
                                                </textarea>
                                    </div>
                                    <button type="submit" class="w-full sm:w-auto rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-6 py-2 transition">
                                        Simpan Kelayakan
                                    </button>
                                </form>
                            </details>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($rekap->hasPages())
            <div class="mt-4">{{ $rekap->appends(request()->query())->links() }}</div>
        @endif
    @endif

</x-layouts.operator>