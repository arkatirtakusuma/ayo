<x-layouts.operator title="Semua Usulan {{ label_wilayah() }} — AYO" active-menu="semua">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Semua Usulan</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Riwayat lengkap usulan dari {{ label_kelurahan_lower() }} di lingkup {{ label_wilayah() }} {{ auth()->user()->wilayah?->nama }}.
        </p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        @if ($usulan->isEmpty())
            <div class="p-12 text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                    <i data-lucide="file-text" class="w-8 h-8 text-slate-400"></i>
                </div>
                <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Belum ada usulan</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Usulan dari {{ label_kelurahan_lower() }} akan muncul di sini.</p>
            </div>
        @else
            <table class="w-full">
                <thead class="bg-slate-50 dark:bg-white/[0.02] border-b border-slate-200 dark:border-white/5">
                    <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 font-semibold">
                        <th class="px-4 py-3">Kode Usulan</th>
                        <th class="px-4 py-3">Usulan</th>
                        <th class="px-4 py-3">Asal {{ label_kelurahan() }}</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach ($usulan as $u)
                        @php
                            $statusColor = match (true) {
                                $u->status->value === 'SELESAI' => 'emerald',
                                in_array($u->status->value, ['DITOLAK_KELURAHAN', 'DITOLAK_KECAMATAN', 'DITOLAK_SKPD']) => 'red',
                                in_array($u->status->value, ['LEWAT_SLA', 'DITANGGAPI_BELUM_TINDAK']) => 'amber',
                                default => 'blue',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs text-slate-900 dark:text-white">{{ $u->kode_ayo }}</div>
                            </td>
                            <td class="px-4 py-3 max-w-md">
                                <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">"{{ $u->permasalahan }}"</p>
                                <p class="text-[10px] text-slate-500 mt-1">{{ $u->lokasi_pekerjaan_teks ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs text-slate-700 dark:text-slate-300">{{ $u->wilayah?->nama }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium bg-{{ $statusColor }}-50 dark:bg-{{ $statusColor }}-500/10 text-{{ $statusColor }}-700 dark:text-{{ $statusColor }}-400 border border-{{ $statusColor }}-200 dark:border-{{ $statusColor }}-500/20 px-2 py-1 rounded-full">
                                    {{ $u->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs text-slate-600 dark:text-slate-400">{{ $u->created_at->format('d M Y') }}</div>
                                <div class="text-[10px] text-slate-400 dark:text-slate-600">{{ $u->created_at->format('H:i') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('operator.kecamatan.detail', $u->id) }}"
                                   class="inline-flex bg-white dark:bg-white/5 hover:bg-primary-600 hover:text-white dark:hover:bg-primary-600 text-slate-700 dark:text-slate-300 text-xs font-medium px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10 hover:border-primary-600 transition">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($usulan->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-white/5">
                    {{ $usulan->appends(request()->query())->links() }}
                </div>
            @endif
        @endif
    </div>

</x-layouts.operator>