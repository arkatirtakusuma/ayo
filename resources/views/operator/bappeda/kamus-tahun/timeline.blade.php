<x-layouts.operator title="Timeline Kamus — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="kamus">

    <div class="flex items-center gap-2 mb-3">
        <a href="{{ route('operator.bappeda.kamus.index', ['tahun' => $item->tahun_kamus]) }}"
           class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Manajemen Kamus
        </a>
        <span class="text-slate-300 dark:text-slate-600">·</span>
        <a href="{{ route('operator.bappeda.kamus-tahun.index') }}"
           class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600">
            <i data-lucide="calendar-cog" class="w-4 h-4"></i> Tahun Kamus
        </a>
    </div>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white break-words">{{ $item->nama_item }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-2 flex-wrap">
            <span>Kode Konsep: <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-white/10 font-mono text-xs">{{ $item->kode_konsep ?? '—' }}</code></span>
            <span>· {{ $versiList->count() }} versi lintas tahun</span>
        </p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            {{-- ✅ table-fixed memaksa tabel tidak memanjang melewati layar --}}
            <table class="w-full text-left text-sm table-fixed">
                <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 w-[8%]">Tahun</th>
                        <th class="px-4 py-3 w-[10%]">Kode</th>
                        <th class="px-4 py-3 w-[22%]">Nama</th>
                        <th class="px-4 py-3 w-[35%]">Definisi</th>
                        <th class="px-4 py-3 text-right w-[12%]">Harga</th>
                        <th class="px-4 py-3 w-[8%]">Status</th>
                        <th class="px-4 py-3 text-right w-[5%]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @php $prev = null; @endphp
                    @foreach ($versiList as $v)
                        @php
                            $diffDefinisi = $prev && trim(strip_tags($prev->definisi_operasional ?? '')) !== trim(strip_tags($v->definisi_operasional ?? ''));
                            $diffHarga    = $prev && (float) $prev->harga_satuan_min !== (float) $v->harga_satuan_min;
                            $diffNama     = $prev && $prev->nama_item !== $v->nama_item;
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 font-bold text-slate-900 dark:text-white align-top">{{ $v->tahun_kamus }}</td>
                            <td class="px-4 py-3 font-mono text-xs align-top break-words">{{ $v->kode }}</td>
                            
                            <td class="px-4 py-3 align-top break-words {{ $diffNama ? 'bg-amber-50 dark:bg-amber-500/10' : '' }}">
                                {{ $v->nama_item }}
                            </td>
                            
                            {{-- ✅ Definisi ditampilkan utuh (tanpa Str::limit) --}}
                            <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-400 align-top break-words">
                                <div class="{{ $diffDefinisi ? 'bg-amber-50 dark:bg-amber-500/10 p-1 rounded' : '' }}">
                                    {{ strip_tags($v->definisi_operasional ?? '') }}
                                </div>
                            </td>
                            
                            <td class="px-4 py-3 text-right text-xs whitespace-nowrap align-top {{ $diffHarga ? 'bg-amber-50 dark:bg-amber-500/10' : '' }}">
                                @if ($v->harga_satuan_min)
                                    Rp {{ number_format($v->harga_satuan_min, 0, ',', '.') }}
                                    @if ($v->harga_satuan_max && $v->harga_satuan_max != $v->harga_satuan_min)
                                        – {{ number_format($v->harga_satuan_max, 0, ',', '.') }}
                                    @endif
                                    <span class="text-slate-400 block text-[10px] mt-0.5">/ {{ $v->satuan }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            
                            <td class="px-4 py-3 align-top">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap
                                             {{ $v->status_perubahan === 'BARU' ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400' : '' }}
                                             {{ $v->status_perubahan === 'BERUBAH' ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-400' : '' }}
                                             {{ $v->status_perubahan === 'TETAP' ? 'bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-400' : '' }}">
                                    {{ $v->status_perubahan }}
                                </span>
                            </td>
                            
                            <td class="px-4 py-3 text-right align-top">
                                <a href="{{ route('operator.bappeda.kamus.show', $v->id) }}"
                                   class="text-xs font-semibold text-primary-600 hover:text-primary-800 whitespace-nowrap">
                                    Detail →
                                </a>
                            </td>
                        </tr>
                        @php $prev = $v; @endphp
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <p class="mt-3 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
        <i data-lucide="info" class="w-3 h-3"></i>
        Baris <span class="px-1 py-0.5 rounded bg-amber-50 dark:bg-amber-500/10">berwarna kuning</span> menandakan field yang berbeda dari tahun sebelumnya.
    </p>

</x-layouts.operator>