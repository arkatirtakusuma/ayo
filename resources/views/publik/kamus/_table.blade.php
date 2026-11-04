@if ($items->isEmpty())
    <div class="rounded-2xl border border-dashed border-slate-300 dark:border-white/10 bg-white dark:bg-[#16171C] p-12 text-center">
        <i data-lucide="book-open" class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3"></i>
        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Belum ada item kamus</p>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Tidak ada item yang cocok dengan filter Anda.
        </p>
    </div>
@else
    <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#16171C] shadow-sm">
        <table class="min-w-full">
            <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                <tr>
                    <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap w-24">Kode</th>
                    <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 w-1/4">Nama Item</th>
                    <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 hidden md:table-cell w-1/5">Kategori</th>
                    <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 hidden lg:table-cell">Definisi Operasional</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                @foreach ($items as $it)
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition group cursor-pointer"
                        onclick="window.location='{{ route('kamus.publik.show', $it->id) }}'">
                        
                        <td class="px-4 py-4 whitespace-nowrap align-top">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 dark:bg-white/5 text-[11px] font-bold font-mono text-slate-700 dark:text-slate-300">
                                {{ $it->kode }}
                            </span>
                        </td>
                        
                        <td class="px-4 py-4 align-top">
                            <div class="font-semibold text-sm text-slate-900 dark:text-white leading-snug group-hover:text-primary-600 dark:group-hover:text-primary-400 transition">
                                {{ $it->nama_item }}
                            </div>
                            {{-- Tampil di mobile karena kolom lain disembunyikan --}}
                            @if ($it->kategori)
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 md:hidden">
                                    {{ $it->kategori->nama_kategori }}
                                </div>
                            @endif
                        </td>
                        
                        <td class="px-4 py-4 hidden md:table-cell align-top">
                            @if ($it->kategori)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 text-xs font-medium text-slate-700 dark:text-slate-300">
                                    {{ $it->kategori->nama_kategori }}
                                </span>
                            @else
                                <span class="text-sm text-slate-400 italic">—</span>
                            @endif
                        </td>

                        <td class="px-4 py-4 hidden lg:table-cell align-top">
                            <div class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed line-clamp-3 mb-2">
                                {{ Str::limit(strip_tags($it->definisi_operasional ?? ''), 300) ?: 'Belum ada definisi.' }}
                            </div>
                            @if (!empty($it->definisi_operasional))
                                <a href="{{ route('kamus.publik.show', $it->id) }}" 
                                   class="inline-flex items-center gap-1 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-700 dark:hover:text-primary-300 group-hover:underline">
                                    Selengkapnya
                                    <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                </a>
                            @endif
                        </td>
                        
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($items instanceof \Illuminate\Support\Collection || $items instanceof \Illuminate\Pagination\LengthAwarePaginator)
        @if (method_exists($items, 'hasPages') && $items->hasPages())
            <div class="mt-6">
                {{ $items->links() }}
            </div>
        @endif
    @endif
@endif