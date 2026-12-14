@if ($items->isEmpty())
    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-12 text-center">
        <i data-lucide="book-open" class="w-12 h-12 text-slate-300 mx-auto mb-4"></i>
        <p class="text-base font-bold text-slate-700">Belum ada item kamus</p>
        <p class="text-sm text-slate-500 mt-1">Tidak ada item yang cocok dengan filter Anda.</p>
    </div>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap w-24">Kode</th>
                    <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 w-1/4">Nama Item</th>
                    <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 hidden md:table-cell w-1/5">Kategori</th>
                    <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 hidden md:table-cell w-32">Kewenangan</th>
                    <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 hidden lg:table-cell">Definisi Operasional</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($items as $it)
                    <tr class="hover:bg-slate-50 transition group cursor-pointer"
                        onclick="window.location='{{ route('kamus.publik.show', $it->id) }}'">
                        
                        <td class="px-5 py-5 whitespace-nowrap align-top">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-white border border-slate-200 text-xs font-bold font-mono text-slate-700 shadow-sm">
                                {{ $it->kode }}
                            </span>
                        </td>
                        
                        <td class="px-5 py-5 align-top">
                            <div class="font-bold text-sm text-slate-900 leading-snug group-hover:text-primary-600 transition">
                                {{ $it->nama_item }}
                            </div>
                            @if ($it->kategori)
                                <div class="text-[11px] font-medium text-slate-500 mt-1.5 md:hidden">
                                    {{ $it->kategori->nama_kategori }}
                                </div>
                            @endif
                        </td>
                        
                        <td class="px-5 py-5 hidden md:table-cell align-top">
                            @if ($it->kategori)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 text-xs font-semibold text-slate-600">
                                    {{ $it->kategori->nama_kategori }}
                                </span>
                            @else
                                <span class="text-sm text-slate-400 italic">—</span>
                            @endif
                        </td>

                        <td class="px-5 py-5 hidden md:table-cell align-top">
                            @php
                                // Mengambil kewenangan dari relasi kriteria pertama
                                $kewenangan = $it->kriteria->first()?->kewenangan_hasil;
                            @endphp
                            @if ($kewenangan)
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-[10px] font-bold tracking-wide uppercase
                                    {{ $kewenangan->value === 'KELURAHAN' ? 'bg-blue-100 text-blue-700' : 
                                       ($kewenangan->value === 'KECAMATAN' ? 'bg-emerald-100 text-emerald-700' : 
                                       ($kewenangan->value === 'SKPD' ? 'bg-amber-100 text-amber-700' : 
                                       'bg-purple-100 text-purple-700')) }}">
                                    {{ $kewenangan->value }}
                                </span>
                            @else
                                <span class="text-sm text-slate-400 italic">—</span>
                            @endif
                        </td>

                        <td class="px-5 py-5 hidden lg:table-cell align-top">
                            <div class="text-sm text-slate-600 leading-relaxed line-clamp-3 mb-2">
                                {{ Str::limit(strip_tags($it->definisi_operasional ?? ''), 250) ?: 'Belum ada definisi.' }}
                            </div>
                            @if (!empty($it->definisi_operasional))
                                <span class="inline-flex items-center gap-1 text-xs font-bold text-primary-600 group-hover:underline">
                                    Lihat Detail <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                </span>
                            @endif
                        </td>
                        
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($items instanceof \Illuminate\Support\Collection || $items instanceof \Illuminate\Pagination\LengthAwarePaginator)
        @if (method_exists($items, 'hasPages') && $items->hasPages())
            <div class="mt-8 pt-6 border-t border-slate-100">
                {{ $items->links() }}
            </div>
        @endif
    @endif
@endif