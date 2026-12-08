<x-layouts.operator title="Antrean {{ label_wilayah() }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="antrean">

    {{-- ✅ TAMBAHKAN BLOK ALERT INI --}}
    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
    @endif
    @if ($errors->any())
        <div class="mb-4 p-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-xl text-sm text-red-800 dark:text-red-400">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    {{-- ✅ BATAS TAMBAHAN ALERT --}}

    <div class="mb-6 flex items-end justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                Antrean Verifikasi {{ label_wilayah() }}
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                {{ label_wilayah() }} {{ auth()->user()->wilayah?->nama }} ·
                {{ $stats['semua'] }} usulan menunggu tindakan
            </p>
        </div>
    </div>

    {{-- Card Statistik --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Diteruskan dari ' . label_kelurahan(), 'value' => $stats['masuk'], 'icon' => 'inbox', 'color' => 'blue', 'trend' => 'Perlu diputuskan'],
                ['label' => 'Hampir SLA', 'value' => $stats['hampir_sla'], 'icon' => 'clock', 'color' => 'amber', 'trend' => '≤ 1 hari', 'alert' => $stats['hampir_sla'] > 0],
                ['label' => 'Lewat SLA', 'value' => $stats['lewat_sla'], 'icon' => 'alert-triangle', 'color' => 'red', 'trend' => 'Perlu tindakan', 'alert' => $stats['lewat_sla'] > 0],
                ['label' => 'Diteruskan ke SKPD', 'value' => $stats['diteruskan_skpd'], 'icon' => 'send', 'color' => 'indigo', 'trend' => 'Total'],
                ['label' => 'Rekap ' . label_wilayah(), 'value' => $stats['rekap_kecamatan'], 'icon' => 'check-circle', 'color' => 'emerald', 'trend' => 'Disetujui'],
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
                <div class="text-[10px] text-slate-400 dark:text-slate-600 mt-2">{{ $card['trend'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Tab Menu --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-3 mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('operator.kecamatan.antrean') }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'semua' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Semua ({{ $stats['semua'] }})
        </a>
        <a href="{{ route('operator.kecamatan.antrean', ['tab' => 'baru']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'baru' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Dari {{ label_kelurahan() }} ({{ $stats['baru'] }})
        </a>
        
        <a href="{{ route('operator.kecamatan.antrean', ['tab' => 'dari_skpd']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'dari_skpd' ? 'bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Dikembalikan SKPD ({{ $stats['dari_skpd'] }})
        </a>

        <a href="{{ route('operator.kecamatan.antrean', ['tab' => 'perlu_pencocokan']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'perlu_pencocokan' ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Perlu Pencocokan ({{ $stats['perlu_pencocokan'] }})
        </a>
        <a href="{{ route('operator.kecamatan.antrean', ['tab' => 'rekap_kecamatan']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $tab === 'rekap_kecamatan' ? 'bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
            Rekap {{ label_wilayah() }} ({{ $stats['rekap_kecamatan'] }})
        </a>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden shadow-sm">
        @if ($usulan->isEmpty())
            <div class="p-12 text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                    <i data-lucide="{{ $tab === 'rekap_kecamatan' ? 'check-circle' : 'inbox' }}" class="w-8 h-8 text-slate-400"></i>
                </div>
                <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Tidak ada usulan</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    @if($tab === 'rekap_kecamatan')
                        Belum ada usulan yang diputuskan sebagai kewenangan {{ label_wilayah_lower() }}.
                    @else
                        Belum ada usulan yang sesuai dengan filter ini.
                    @endif
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 dark:bg-white/[0.02] border-b border-slate-200 dark:border-white/5">
                        <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 font-semibold">
                            <th class="px-4 py-3 w-40">Kode Usulan</th>
                            <th class="px-4 py-3">Usulan</th>
                            <th class="px-4 py-3 w-48">Asal {{ label_kelurahan() }}</th>
                            <th class="px-4 py-3 w-48">Kategori</th>
                            <th class="px-4 py-3 w-32">SLA</th>
                            <th class="px-4 py-3 w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($usulan as $u)
                            @php
                                $sisa = $u->sla_deadline ? (int) ceil(now()->diffInDays($u->sla_deadline, false)) : null;
                                $slaColor = $sisa === null ? 'slate' : ($sisa < 0 ? 'red' : ($sisa <= 1 ? 'amber' : 'emerald'));
                                $slaText = $sisa === null ? '—' : ($sisa < 0 ? 'Lewat ' . abs($sisa) . ' hari' : $sisa . ' hari');
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                                <td class="px-4 py-3 align-top">
                                    <div class="font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $u->kode_ayo }}</div>
                                    <div class="text-[10px] text-slate-500 mt-1">{{ $u->created_at->format('d M Y') }}</div>
                                    
                                    @if($u->status->value === 'DIKEMBALIKAN_KE_KECAMATAN')
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 px-1.5 py-0.5 rounded mt-1">
                                            <i data-lucide="undo-2" class="w-3 h-3"></i> Dari SKPD
                                        </span>
                                    @elseif($u->status->value === 'KEWENANGAN_KECAMATAN')
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 px-1.5 py-0.5 rounded mt-1">
                                            <i data-lucide="check" class="w-3 h-3"></i> Disetujui Kec.
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top max-w-md">
                                    <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">"{{ $u->permasalahan }}"</p>
                                    <p class="text-[10px] text-slate-500 mt-1">{{ $u->lokasi_pekerjaan_teks ?? '—' }}</p>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="text-xs text-slate-700 dark:text-slate-300">{{ $u->wilayah?->nama }}</div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    @if ($u->itemKamus)
                                        <div class="text-xs text-slate-700 dark:text-slate-300">{{ $u->itemKamus->kategori?->nama_kategori }}</div>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400 border border-amber-200 dark:border-amber-500/20 px-2 py-1 rounded">
                                            <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                            Manual
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top">
                                    @if($tab === 'rekap_kecamatan')
                                        <span class="text-xs font-semibold text-slate-400">—</span>
                                    @else
                                        <div class="flex items-center gap-1.5">
                                            <div class="w-1.5 h-1.5 rounded-full bg-{{ $slaColor }}-500"></div>
                                            <span class="text-xs font-medium text-{{ $slaColor }}-600 dark:text-{{ $slaColor }}-400">{{ $slaText }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top text-right">
                                    @if($tab === 'rekap_kecamatan')
                                        <a href="{{ route('operator.kecamatan.detail', $u->id) }}" class="inline-flex bg-white dark:bg-white/5 hover:bg-slate-100 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 text-xs font-medium px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10 transition">
                                            Lihat Detail
                                        </a>
                                    @else
                                        <a href="{{ route('operator.kecamatan.detail', $u->id) }}" class="inline-flex bg-white dark:bg-white/5 hover:bg-primary-600 hover:text-white dark:hover:bg-primary-600 text-slate-700 dark:text-slate-300 text-xs font-medium px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10 hover:border-primary-600 transition">
                                            Proses
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($usulan->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                    {{ $usulan->appends(request()->query())->links() }}
                </div>
            @endif
        @endif
    </div>

</x-layouts.operator>