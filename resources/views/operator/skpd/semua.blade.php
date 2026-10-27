<x-layouts.operator title="Semua Usulan SKPD — AYO" active-menu="semua">
    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Semua Usulan</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Riwayat lengkap usulan yang pernah diteruskan ke {{ auth()->user()->skpd?->nama }}.
        </p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        @if ($penerusan->isEmpty())
            <div class="p-12 text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                    <i data-lucide="file-text" class="w-8 h-8 text-slate-400"></i>
                </div>
                <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Belum ada usulan</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Riwayat usulan akan muncul di sini.</p>
            </div>
        @else
            <table class="w-full">
                <thead class="bg-slate-50 dark:bg-white/[0.02] border-b border-slate-200 dark:border-white/5">
                    <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 font-semibold">
                        <th class="px-4 py-3">Kode Usulan</th>
                        <th class="px-4 py-3">Usulan</th>
                        <th class="px-4 py-3">Asal</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach ($penerusan as $p)
                        @php
                            $color = match ($p->status_tanggapan->value) {
                                'MENUNGGU' => 'blue',
                                'DITINDAKLANJUTI' => 'emerald',
                                'DITANGGAPI' => 'sky',
                                'DITOLAK' => 'red',
                                'DIKEMBALIKAN' => 'amber',
                                'LEWAT_SLA' => 'red',
                                default => 'slate',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs text-slate-900 dark:text-white">{{ $p->usulan?->kode_ayo }}</div>
                            </td>
                            <td class="px-4 py-3 max-w-md">
                                <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">"{{ $p->usulan?->permasalahan }}"</p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs text-slate-700 dark:text-slate-300">{{ $p->usulan?->wilayah?->nama }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center text-[11px] font-medium bg-{{ $color }}-50 dark:bg-{{ $color }}-500/10 text-{{ $color }}-700 dark:text-{{ $color }}-400 border border-{{ $color }}-200 dark:border-{{ $color }}-500/20 px-2 py-1 rounded-full">
                                    {{ $p->status_tanggapan->value }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('operator.skpd.detail', $p->id) }}" class="inline-flex bg-white dark:bg-white/5 hover:bg-primary-600 hover:text-white dark:hover:bg-primary-600 text-slate-700 dark:text-slate-300 text-xs font-medium px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10 transition">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($penerusan->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-white/5">
                    {{ $penerusan->appends(request()->query())->links() }}
                </div>
            @endif
        @endif
    </div>

</x-layouts.operator>