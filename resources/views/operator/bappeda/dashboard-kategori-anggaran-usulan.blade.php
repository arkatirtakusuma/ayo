<x-layouts.operator title="Detail Usulan Kategori Anggaran {{ $judul }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="dashboard-bappeda">
    <div class="flex items-center gap-2 mb-6 text-sm font-semibold text-slate-500 flex-wrap">
        <a href="{{ route('dashboard') }}" class="hover:text-primary-600 transition">Dashboard</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kategori-anggaran-global', $kodeKategori) }}" class="hover:text-primary-600 transition">Kategori Anggaran: {{ $judul }}</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kategori-anggaran-kecamatan', ['kode' => $kodeKategori, 'id' => $kecamatan->id]) }}" class="hover:text-primary-600 transition">{{ $kecamatan->nama }}</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <a href="{{ route('dashboard.kategori-anggaran-kelurahan', ['kode' => $kodeKategori, 'id' => $kelurahan->id]) }}" class="hover:text-primary-600 transition">{{ $kelurahan->nama }}</a>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
        <span class="text-slate-800 dark:text-slate-200">{{ $kampung->nama }}</span>
    </div>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Daftar Usulan Kategori Anggaran: {{ $judul }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ label_kampung() }} {{ $kampung->nama }}, {{ $kelurahan->nama }}, {{ $kecamatan->nama }}.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        {{-- Card Total Usulan (Proporsi 1/5) --}}
        <div class="lg:col-span-1 md:col-span-1 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="copy" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-0.5">Total Usulan</p>
                <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ number_format($totalUsulan) }}</h3>
            </div>
        </div>

        {{-- Card Total Estimasi Anggaran (Proporsi 2/5) --}}
        <div class="lg:col-span-2 md:col-span-1 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-orange-50 dark:bg-orange-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="users" class="w-6 h-6 text-orange-500 dark:text-orange-400"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-0.5">Total Estimasi Anggaran</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white whitespace-nowrap overflow-hidden text-ellipsis">
                    <span class="text-base font-semibold">Rp</span> {{ number_format($totalEstimasi, 0, ',', '.') }}
                </h3>
            </div>
        </div>

        {{-- Card Total Alokasi Anggaran / Pagu Disetujui (Proporsi 2/5) --}}
        <div class="lg:col-span-2 md:col-span-2 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="wallet" class="w-6 h-6 text-emerald-500 dark:text-emerald-400"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-0.5">Total Alokasi Anggaran (Form)</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white whitespace-nowrap overflow-hidden text-ellipsis">
                    <span class="text-base font-semibold">Rp</span> {{ number_format($totalDisetujui, 0, ',', '.') }}
                </h3>
            </div>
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
                        <tr><td colspan="6" class="px-6 py-12 text-center text-slate-500">Belum ada usulan pada kategori anggaran ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($usulans->hasPages())<div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">{{ $usulans->links() }}</div>@endif
    </div>
</x-layouts.operator>