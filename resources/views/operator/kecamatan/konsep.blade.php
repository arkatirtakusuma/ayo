<x-layouts.operator title="Konsep {{ label_kelurahan() }} — Kemantren" active-menu="konsep">

    {{-- ============ FLASH ============ --}}
    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)
                <div>• {{ $e }}</div>
            @endforeach
        </x-alert>
    @endif

    {{-- ============ HEADER ============ --}}
    <div class="mb-6 flex flex-col md:flex-row md:items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                Konsep {{ label_kelurahan() }}
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Daftar konsep pembangunan dari seluruh {{ label_kelurahan_lower() }} di wilayah
                {{ label_wilayah() }} {{ auth()->user()->wilayah?->nama }}.
            </p>
        </div>
    </div>

    {{-- ============ TABEL ============ --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">{{ label_kelurahan() }}</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-center">{{ label_kampung() }}</th>
                        <th class="px-4 py-3">Diajukan</th>
                        <th class="px-4 py-3">Terakhir Diubah</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse ($konsep as $k)
                        @php
                            $statusColor = match ($k->status->value) {
                                'DRAFT'                  => 'slate',
                                'DISEPAKATI_FORUM'       => 'amber',
                                'DIVERIFIKASI_KECAMATAN' => 'teal',
                                'DIVERIFIKASI_BAPPEDA'   => 'emerald',
                                'DITOLAK'                => 'red',
                                'DIBATALKAN'             => 'slate',
                                default                  => 'slate',
                            };

                            $permintaanAktif = $k->permintaanPerbaikan
                                ?->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI'])
                                ->first();

                            $permintaanMenungguVerifikasi = $k->permintaanPerbaikan
                                ?->where('status', 'DIPERBAIKI')
                                ->sortByDesc('selesai_pada')
                                ->first();

                            $bolehVerifikasi = $k->status->value === 'DISEPAKATI_FORUM'
                                && ! $permintaanAktif
                                && ! $permintaanMenungguVerifikasi;
                            $bolehVerifPerbaikan = (bool) $permintaanMenungguVerifikasi;
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                            {{-- Kelurahan --}}
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900 dark:text-white">
                                    {{ $k->wilayah?->nama ?? '—' }}
                                </div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-500 mt-0.5">
                                    TA {{ $k->tahun_siklus }}
                                </div>
                            </td>

                            {{-- Status + indikator --}}
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-full
                                             bg-{{ $statusColor }}-100 dark:bg-{{ $statusColor }}-500/20
                                             text-{{ $statusColor }}-700 dark:text-{{ $statusColor }}-400">
                                    {{ $k->status->label() }}
                                </span>
                                @if ($permintaanAktif)
                                    <div class="text-[10px] text-blue-600 dark:text-blue-400 mt-1 flex items-center gap-1">
                                        <i data-lucide="clock" class="w-3 h-3"></i>
                                        Menunggu perbaikan {{ $label_kelurahan ?? '' }}
                                    </div>
                                @elseif ($permintaanMenungguVerifikasi)
                                    <div class="text-[10px] text-amber-600 dark:text-amber-400 mt-1 flex items-center gap-1">
                                        <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                        Perbaikan perlu verifikasi
                                    </div>
                                @endif
                            </td>

                            {{-- Jumlah Kampung --}}
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full bg-slate-100 dark:bg-white/5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    {{ $k->kampung->count() }}
                                </span>
                            </td>

                            {{-- Tanggal Diajukan --}}
                            <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                @if ($k->disepakati_forum_pada)
                                    <div>{{ $k->disepakati_forum_pada->format('d M Y') }}</div>
                                    <div class="text-[10px]">{{ $k->disepakati_forum_pada->format('H:i') }} WIB</div>
                                @else
                                    <span class="italic text-slate-400">—</span>
                                @endif
                            </td>

                            {{-- Terakhir Diubah --}}
                            <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                {{ $k->updated_at->format('d M Y, H:i') }}
                            </td>

                            {{-- Aksi --}}
                            <td class="px-4 py-3 text-right">
                                @if ($bolehVerifPerbaikan)
                                    <a href="{{ route('operator.kecamatan.konsep.detail', $k->id) }}"
                                       class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-amber-500 hover:bg-amber-600 px-3 py-1.5 rounded-lg transition shadow-sm">
                                        <i data-lucide="shield-check" class="w-3 h-3"></i>
                                        Verifikasi Perbaikan
                                    </a>
                                @elseif ($bolehVerifikasi)
                                    <a href="{{ route('operator.kecamatan.konsep.detail', $k->id) }}"
                                       class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 px-3 py-1.5 rounded-lg transition shadow-sm">
                                        <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                                        Verifikasi
                                    </a>
                                @else
                                    <a href="{{ route('operator.kecamatan.konsep.detail', $k->id) }}"
                                       class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 dark:text-primary-400 dark:bg-primary-500/10 dark:hover:bg-primary-500/20 px-3 py-1.5 rounded-lg transition">
                                        <i data-lucide="eye" class="w-3 h-3"></i>
                                        Lihat
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
                                <i data-lucide="book-open" class="w-10 h-10 text-slate-300 dark:text-white/20 mx-auto mb-2"></i>
                                <p class="text-sm text-slate-500 dark:text-slate-400">
                                    Belum ada konsep {{ label_kelurahan_lower() }} yang diajukan di wilayah ini.
                                </p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                                    Konsep akan muncul setelah {{ label_kelurahan_lower() }} mengajukan Form 1.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if (method_exists($konsep, 'hasPages') && $konsep->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-white/5">
                {{ $konsep->links() }}
            </div>
        @endif
    </div>

</x-layouts.operator>