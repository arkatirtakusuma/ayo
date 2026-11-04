<x-layouts.publik :title="$item->nama_item . ' — Kamus Usulan'">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
        {{-- Breadcrumb --}}
        <nav class="mb-6 flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 flex-wrap">
            <a href="{{ route('beranda') }}" class="hover:text-slate-700 dark:hover:text-slate-200">Beranda</a>
            <i data-lucide="chevron-right" class="w-3 h-3 text-slate-300"></i>
            <a href="{{ route('kamus.publik.index') }}" class="hover:text-slate-700 dark:hover:text-slate-200">Kamus</a>
            <i data-lucide="chevron-right" class="w-3 h-3 text-slate-300"></i>
            <a href="{{ route('kamus.publik.index', ['tahun' => $item->tahun_kamus]) }}" class="hover:text-slate-700 dark:hover:text-slate-200">{{ $item->tahun_kamus }}</a>
            <i data-lucide="chevron-right" class="w-3 h-3 text-slate-300"></i>
            <span class="text-slate-700 dark:text-slate-200 font-medium">{{ $item->kode }}</span>
        </nav>
    
        {{-- Header --}}
        <div class="mb-8">
            <div class="flex items-center gap-2 flex-wrap mb-3">
                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-white/5 text-xs font-bold text-slate-700 dark:text-slate-300 font-mono">
                    {{ $item->kode }}
                </span>
                @if ($item->kode_konsep)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-white/5 text-[10px] font-mono uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        {{ $item->kode_konsep }}
                    </span>
                @endif
                @if ($item->status_perubahan === 'BARU')
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300">BARU {{ $item->tahun_kamus }}</span>
                @elseif ($item->status_perubahan === 'BERUBAH')
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300">BERUBAH dari {{ $item->tahun_kamus - 1 }}</span>
                @elseif ($item->status_perubahan === 'TETAP')
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-400">TETAP</span>
                @endif
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white leading-tight">
                {{ $item->nama_item }}
            </h1>
            <div class="mt-2 flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400 flex-wrap">
                @if ($item->kategori)
                    <span class="inline-flex items-center gap-1.5">
                        <i data-lucide="tag" class="w-3.5 h-3.5"></i>
                        {{ $item->kategori->nama_kategori }}
                    </span>
                    <span class="text-slate-300">·</span>
                @endif
                <span class="inline-flex items-center gap-1.5">
                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    Tahun {{ $item->tahun_kamus }}
                </span>
                @if ($kamusTahun && $kamusTahun->isOpen())
                    <span class="text-slate-300">·</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
                        <i data-lucide="unlock" class="w-3 h-3"></i> Kamus Dibuka
                    </span>
                @endif
            </div>
        </div>
    
        {{-- Konten --}}
        <div class="space-y-6">
    
            @if ($item->definisi_operasional)
                <section class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#16171C] p-6">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                        <i data-lucide="book-open" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                        Definisi Operasional
                    </h2>
                    <div class="wysiwyg-content text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                        {!! $item->definisi_operasional !!}
                    </div>
                </section>
            @endif
    
            @if ($item->syarat_ketentuan)
                <section class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#16171C] p-6">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                        <i data-lucide="info" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                        Syarat &amp; Ketentuan
                    </h2>
                    <div class="wysiwyg-content text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                        {!! $item->syarat_ketentuan !!}
                    </div>
                </section>
            @endif
    
            <section class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#16171C] p-6">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                    <i data-lucide="banknote" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                    Harga Satuan
                </h2>
    
                @if ($item->harga_satuan_min || $item->harga_satuan_max || $item->harga_satuan_teks)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @if ($item->harga_satuan_min)
                            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-4">
                                <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-semibold mb-1">Minimum</div>
                                <div class="text-lg font-bold text-slate-900 dark:text-white">
                                    Rp {{ number_format((float) $item->harga_satuan_min, 0, ',', '.') }}
                                </div>
                                @if ($item->satuan)
                                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">per {{ $item->satuan }}</div>
                                @endif
                            </div>
                        @endif
                        @if ($item->harga_satuan_max)
                            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-4">
                                <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-semibold mb-1">Maksimum</div>
                                <div class="text-lg font-bold text-slate-900 dark:text-white">
                                    Rp {{ number_format((float) $item->harga_satuan_max, 0, ',', '.') }}
                                </div>
                                @if ($item->satuan)
                                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">per {{ $item->satuan }}</div>
                                @endif
                            </div>
                        @endif
                    </div>
    
                    @if ($item->harga_satuan_teks)
                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                            <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-semibold mb-1">Catatan Harga</div>
                            <p class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line">{{ $item->harga_satuan_teks }}</p>
                        </div>
                    @endif
                @else
                    <p class="text-sm text-slate-400 italic">Harga belum tersedia untuk item ini.</p>
                @endif
            </section>
    
            @if ($versiLampau->isNotEmpty())
                <section class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#16171C] p-6">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                        <i data-lucide="history" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                        Versi Tahun Sebelumnya
                    </h2>
                    <div class="space-y-2">
                        @foreach ($versiLampau as $v)
                            <a href="{{ route('kamus.publik.show', $v->id) }}"
                               class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 dark:hover:bg-white/5 transition group">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 dark:bg-white/10 text-[11px] font-bold text-slate-700 dark:text-slate-300 font-mono flex-shrink-0">
                                        {{ $v->tahun_kamus }}
                                    </span>
                                    <span class="text-sm text-slate-700 dark:text-slate-300 truncate">{{ $v->nama_item }}</span>
                                </div>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    @if ($v->status_perubahan === 'BARU')
                                        <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">BARU</span>
                                    @elseif ($v->status_perubahan === 'BERUBAH')
                                        <span class="text-[10px] font-bold text-amber-600 dark:text-amber-400">BERUBAH</span>
                                    @else
                                        <span class="text-[10px] font-bold text-slate-400">TETAP</span>
                                    @endif
                                    <i data-lucide="chevron-right" class="w-3 h-3 text-slate-300 group-hover:text-slate-500 transition"></i>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
    
            @if ($terkait->isNotEmpty())
                <section class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#16171C] p-6">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                        <i data-lucide="layers" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                        Item Terkait
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($terkait as $t)
                            <a href="{{ route('kamus.publik.show', $t->id) }}"
                               class="group rounded-xl border border-slate-200 dark:border-white/10 p-3 hover:border-primary-300 dark:hover:border-primary-500/50 transition">
                                <div class="text-[11px] font-mono font-bold text-slate-500 dark:text-slate-400 mb-1">{{ $t->kode }}</div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-white group-hover:text-primary-600 dark:group-hover:text-primary-400 transition line-clamp-2">
                                    {{ $t->nama_item }}
                                </div>
                                @if ($t->harga_satuan_min)
                                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Mulai Rp {{ number_format((float) $t->harga_satuan_min, 0, ',', '.') }}
                                        @if ($t->satuan) /{{ $t->satuan }} @endif
                                    </div>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
    
        </div>
    
        <div class="mt-8">
            <a href="{{ route('kamus.publik.index', ['tahun' => $item->tahun_kamus]) }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Kembali ke Daftar Kamus
            </a>
        </div>
    </div>
    </x-layouts.publik>