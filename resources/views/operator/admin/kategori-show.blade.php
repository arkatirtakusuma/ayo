<x-layouts.operator title="Detail Kategori — AYO" active-menu="kategori">
    <div class="mb-6">
        <a href="{{ route('operator.bappeda.kategori.index') }}" class="text-sm text-primary-600 hover:underline mb-2 inline-flex items-center gap-1">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Manajemen Kategori
        </a>
        <div class="flex items-end justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                    Kategori: {{ $kategori->kode_kategori }} - {{ $kategori->nama_kategori }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Menampilkan {{ $kategori->items->count() }} Item Kamus Usulan di bawah kategori ini.
                </p>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
            <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
                <tr>
                    <th class="px-4 py-3">Kode AYO</th>
                    <th class="px-4 py-3">Nama Item</th>
                    <th class="px-4 py-3">Definisi Operasional</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                @forelse($kategori->items as $item)
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 font-mono text-xs font-bold text-slate-900 dark:text-white">
                            {{ $item->kode_ayo }}
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">
                            {{ $item->nama_item }}
                        </td>
                        <td class="px-4 py-3 text-xs line-clamp-2 max-w-xs">
                            {{ $item->definisi_operasional ?? '-' }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-semibold {{ $item->aktif ? 'text-emerald-600' : 'text-red-500' }}">
                                {{ $item->aktif ? 'Aktif' : 'Non-Aktif' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-12 text-center">
                            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                                <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
                            </div>
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Belum ada item kamus</h3>
                            <p class="text-sm text-slate-500 dark:text-slate-400">Kategori ini belum memiliki item kamus usulan.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.operator>