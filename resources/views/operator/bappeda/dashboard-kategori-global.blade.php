<x-layouts.operator title="Detail Kategori — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="dashboard-bappeda">
    <div class="flex items-center gap-2 mb-6 text-sm font-semibold text-slate-500 flex-wrap">
        <a href="{{ route('dashboard') }}" class="hover:text-primary-600 transition">Dashboard</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <span class="text-slate-800 dark:text-slate-200">{{ $judul }}</span>
    </div>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ $judul }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar usulan pada Tahun Anggaran <strong>{{ $tahunAktif }}</strong>.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-5 text-white shadow-lg relative overflow-hidden">
            <p class="text-[11px] font-bold text-amber-100 uppercase tracking-widest mb-1">Estimasi Anggaran</p>
            <h3 class="text-2xl font-extrabold whitespace-nowrap overflow-hidden text-ellipsis"><span class="text-lg font-medium">Rp</span> {{ number_format($totalEstimasi, 0, ',', '.') }}</h3>
        </div>
        <div class="bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl p-5 text-white shadow-lg relative overflow-hidden">
            <p class="text-[11px] font-bold text-emerald-100 uppercase tracking-widest mb-1">Pagu Disetujui</p>
            <h3 class="text-2xl font-extrabold whitespace-nowrap overflow-hidden text-ellipsis"><span class="text-lg font-medium">Rp</span> {{ number_format($totalDisetujui, 0, ',', '.') }}</h3>
        </div>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2"><i data-lucide="list" class="w-5 h-5 text-primary-500"></i> Daftar Usulan</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $usulans->total() }} Usulan</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 py-3 font-semibold w-32">Kode AYO</th>
                        <th class="text-left px-6 py-3 font-semibold">Usulan / Permasalahan</th>
                        <th class="text-center px-6 py-3 font-semibold">Status</th>
                        <th class="text-right px-6 py-3 font-semibold">Estimasi (Rp)</th>
                        <th class="text-right px-6 py-3 font-semibold">Pagu (Rp)</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($usulans as $u)
                        @php
                            $sumberUsulan = $u->sumber_usulan instanceof \App\Enums\SumberUsulan
                                ? $u->sumber_usulan->value
                                : $u->sumber_usulan;
                        
                            if (
                                $sumberUsulan === 'WARGA' &&
                                ($u->estimasi_harga_warga ?? 0) > 0
                            ) {
                                $estimasiUsulan = (float) $u->estimasi_harga_warga;
                            } elseif (
                                in_array($sumberUsulan, ['KELURAHAN', 'KECAMATAN']) &&
                                ($u->estimasi_harga_operator ?? 0) > 0
                            ) {
                                $estimasiUsulan = (float) $u->estimasi_harga_operator;
                            } else {
                                $estimasiUsulan = (float) (
                                    ($u->volume_nilai ?? 0) *
                                    (
                                        (($u->harga_satuan_min_snapshot ?? 0) +
                                        ($u->harga_satuan_max_snapshot ?? 0)) / 2
                                    )
                                );
                            }
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                            <td class="px-6 py-4 font-mono font-bold text-primary-600 dark:text-primary-400">{{ $u->kode_ayo }}</td>
                            <td class="px-6 py-4">
                                <p class="font-semibold text-slate-800 dark:text-slate-200 line-clamp-2" title="{{ $u->permasalahan }}">{{ $u->permasalahan }}</p>
                                @if ($sumberUsulan === 'WARGA')
                                    <p class="text-xs text-slate-500 mt-1">
                                        Sumber: Warga · {{ $u->warga->name ?? 'Anonim' }}
                                    </p>
                                @elseif ($sumberUsulan === 'KELURAHAN')
                                    <p class="text-xs text-slate-500 mt-1">Sumber: Kelurahan</p>
                                @elseif ($sumberUsulan === 'KECAMATAN')
                                    <p class="text-xs text-slate-500 mt-1">Sumber: Kecamatan</p>
                                @else
                                    <p class="text-xs text-slate-500 mt-1">Sumber: Tidak diketahui</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex px-2 py-1 rounded text-[10px] font-bold uppercase tracking-wider
                                    {{ str_contains($u->status->value, 'DITOLAK') ? 'bg-red-100 text-red-700' : 
                                       (in_array($u->status->value, ['SELESAI', 'MASUK_REKAP_KOTA']) ? 'bg-emerald-100 text-emerald-700' : 
                                       'bg-blue-100 text-blue-700') }}">
                                    {{ str_replace('_', ' ', $u->status->value) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right font-mono text-slate-500 whitespace-nowrap">{{ number_format($estimasiUsulan, 0, ',', '.') }}</td>
                            <td class="px-6 py-4 text-right font-mono text-emerald-600 dark:text-emerald-400 whitespace-nowrap">{{ number_format(($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0), 0, ',', '.') }}</td>
                            <td class="px-6 md:px-8 py-4 text-right">
                                <a href="{{ route('dashboard.usulan', $u->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition"><i data-lucide="eye" class="w-3.5 h-3.5"></i> Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-slate-500">Belum ada usulan pada kategori ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($usulans->hasPages())<div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">{{ $usulans->links() }}</div>@endif
    </div>
</x-layouts.operator>