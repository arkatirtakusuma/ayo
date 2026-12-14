<x-layouts.publik :title="$item->nama_item . ' — Kamus Usulan'">

    {{-- ========== HERO SECTION (Gelap) ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-24 pb-32">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="p-6 md:p-10">
                {{-- Breadcrumb (Putih Transparan) --}}
                <nav class="mb-6 flex items-center gap-2 text-xs text-white/60 flex-wrap">
                    <a href="{{ route('beranda') }}" class="hover:text-white transition">Beranda</a>
                    <i data-lucide="chevron-right" class="w-3 h-3 text-white/30"></i>
                    <a href="{{ route('kamus.publik.index') }}" class="hover:text-white transition">Kamus</a>
                    <i data-lucide="chevron-right" class="w-3 h-3 text-white/30"></i>
                    <a href="{{ route('kamus.publik.index', ['tahun' => $item->tahun_kamus]) }}" class="hover:text-white transition">{{ $item->tahun_kamus }}</a>
                    <i data-lucide="chevron-right" class="w-3 h-3 text-white/30"></i>
                    <span class="text-white font-medium">{{ $item->kode }}</span>
                </nav>

                {{-- Header Judul --}}
                <div class="mb-2">
                    <div class="flex items-center gap-2 flex-wrap mb-4">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-white/10 border border-white/20 text-xs font-bold text-white font-mono backdrop-blur-sm">
                            {{ $item->kode }}
                        </span>
                        @if ($item->kode_konsep)
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-white/5 border border-white/10 text-[10px] font-mono uppercase tracking-wider text-slate-300 backdrop-blur-sm">
                                {{ $item->kode_konsep }}
                            </span>
                        @endif
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-black text-white leading-tight tracking-tight">
                        {{ $item->nama_item }}
                    </h1>

                    <div class="mt-4 flex items-center gap-3 text-sm text-slate-300 flex-wrap">
                        @if ($item->kategori)
                            <span class="inline-flex items-center gap-1.5">
                                <i data-lucide="tag" class="w-4 h-4"></i>
                                {{ $item->kategori->nama_kategori }}
                            </span>
                            <span class="text-white/20">·</span>
                        @endif
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                            Tahun {{ $item->tahun_kamus }}
                        </span>
                        <span class="text-white/20">·</span>
                        @if ($item->status_perubahan === 'BARU')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white/10 border border-white/20 text-xs font-bold text-white uppercase tracking-wide">
                                <i data-lucide="git-compare" class="w-3.5 h-3.5"></i>
                                BARU {{ $item->tahun_kamus }}
                            </span>
                        @elseif ($item->status_perubahan === 'BERUBAH')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white/10 border border-white/20 text-xs font-bold text-white uppercase tracking-wide">
                                <i data-lucide="git-compare" class="w-3.5 h-3.5"></i>
                                BERUBAH dari {{ $item->tahun_kamus - 1 }}
                            </span>
                        @elseif ($item->status_perubahan === 'TETAP')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white/10 border border-white/20 text-xs font-bold text-white uppercase tracking-wide">
                                <i data-lucide="git-compare" class="w-3.5 h-3.5"></i>
                                TETAP
                            </span>
                        @endif
                        @if ($item->kriteria->first()?->kewenangan_hasil)
                            <span class="text-white/20">·</span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white/10 border border-white/20 text-xs font-bold text-white uppercase tracking-wide">
                                <i data-lucide="shield" class="w-3.5 h-3.5"></i>
                                Kewenangan: {{ $item->kriteria->first()->kewenangan_hasil->value }}
                            </span>
                        @endif
                        @if ($kamusTahun && $kamusTahun->isOpen())
                            <span class="text-white/20">·</span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-500/20 text-emerald-300 text-xs font-semibold border border-emerald-500/30">
                                <i data-lucide="unlock" class="w-3.5 h-3.5"></i> Kamus Dibuka
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ========== AREA KONTEN (Putih Melayang) ========== --}}
    <main class="relative -mt-16 z-10 pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 md:p-10 space-y-8">
                
                {{-- 1. Definisi Operasional --}}
                @if ($item->definisi_operasional)
                    <section class="pb-8 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 mb-4">
                            <i data-lucide="book-open" class="w-5 h-5 text-primary-600"></i>
                            Definisi Operasional
                        </h2>
                        <div class="wysiwyg-content text-sm text-slate-600 leading-relaxed">
                            {!! $item->definisi_operasional !!}
                        </div>
                    </section>
                @endif

                {{-- 2. Syarat & Ketentuan --}}
                @if ($item->syarat_ketentuan)
                    <section class="pb-8 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 mb-4">
                            <i data-lucide="info" class="w-5 h-5 text-primary-600"></i>
                            Syarat &amp; Ketentuan
                        </h2>
                        <div class="wysiwyg-content text-sm text-slate-600 leading-relaxed">
                            {!! $item->syarat_ketentuan !!}
                        </div>
                    </section>
                @endif

                {{-- 3. Harga Satuan --}}
                <section class="pb-8 border-b border-slate-100">
                    <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 mb-4">
                        <i data-lucide="banknote" class="w-5 h-5 text-primary-600"></i>
                        Harga Satuan
                    </h2>

                    @if ($item->harga_satuan_min || $item->harga_satuan_max || $item->harga_satuan_teks)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @if ($item->harga_satuan_min)
                                <div class="rounded-2xl bg-slate-50 border border-slate-100 p-5">
                                    <div class="text-[11px] uppercase tracking-wider text-slate-500 font-bold mb-1">Minimum</div>
                                    <div class="text-2xl font-black text-slate-900">
                                        Rp {{ number_format((float) $item->harga_satuan_min, 0, ',', '.') }}
                                    </div>
                                    @if ($item->satuan)
                                        <div class="text-xs font-medium text-slate-500 mt-1">per {{ $item->satuan }}</div>
                                    @endif
                                </div>
                            @endif
                            @if ($item->harga_satuan_max)
                                <div class="rounded-2xl bg-slate-50 border border-slate-100 p-5">
                                    <div class="text-[11px] uppercase tracking-wider text-slate-500 font-bold mb-1">Maksimum</div>
                                    <div class="text-2xl font-black text-slate-900">
                                        Rp {{ number_format((float) $item->harga_satuan_max, 0, ',', '.') }}
                                    </div>
                                    @if ($item->satuan)
                                        <div class="text-xs font-medium text-slate-500 mt-1">per {{ $item->satuan }}</div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        @if ($item->harga_satuan_teks)
                            <div class="mt-5 p-4 rounded-xl bg-blue-50 border border-blue-100 text-blue-900 text-sm">
                                <div class="text-[10px] uppercase tracking-wider text-blue-600 font-bold mb-1">Catatan Harga</div>
                                <p class="whitespace-pre-line">{{ $item->harga_satuan_teks }}</p>
                            </div>
                        @endif
                    @else
                        <p class="text-sm text-slate-500 italic bg-slate-50 p-4 rounded-xl border border-slate-100">Harga belum tersedia untuk item ini.</p>
                    @endif
                </section>

                {{-- 4. Versi Tahun Sebelumnya --}}
                @if ($versiLampau->isNotEmpty())
                    <section class="pb-8 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 mb-4">
                            <i data-lucide="history" class="w-5 h-5 text-primary-600"></i>
                            Versi Tahun Sebelumnya
                        </h2>
                        <div class="space-y-2">
                            @foreach ($versiLampau as $v)
                                <a href="{{ route('kamus.publik.show', $v->id) }}"
                                   class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border border-slate-200 hover:border-primary-300 hover:bg-slate-50 transition group">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 text-xs font-bold text-slate-700 font-mono flex-shrink-0 group-hover:bg-primary-100 group-hover:text-primary-700 transition">
                                            {{ $v->tahun_kamus }}
                                        </span>
                                        <span class="text-sm font-medium text-slate-700 truncate">{{ $v->nama_item }}</span>
                                    </div>
                                    <div class="flex items-center gap-3 flex-shrink-0">
                                        @if ($v->status_perubahan === 'BARU')
                                            <span class="text-[10px] font-bold text-emerald-600">BARU</span>
                                        @elseif ($v->status_perubahan === 'BERUBAH')
                                            <span class="text-[10px] font-bold text-amber-600">BERUBAH</span>
                                        @else
                                            <span class="text-[10px] font-bold text-slate-400">TETAP</span>
                                        @endif
                                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300 group-hover:text-primary-500 transition"></i>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- 5. Item Terkait --}}
                @if ($terkait->isNotEmpty())
                    <section>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 mb-4">
                            <i data-lucide="layers" class="w-5 h-5 text-primary-600"></i>
                            Item Terkait
                        </h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach ($terkait as $t)
                                <a href="{{ route('kamus.publik.show', $t->id) }}"
                                   class="group rounded-2xl border border-slate-200 p-4 hover:border-primary-300 hover:shadow-md transition">
                                    <div class="text-[11px] font-mono font-bold text-slate-500 mb-1.5">{{ $t->kode }}</div>
                                    <div class="text-sm font-bold text-slate-900 group-hover:text-primary-600 transition line-clamp-2 leading-snug">
                                        {{ $t->nama_item }}
                                    </div>
                                    @if ($t->harga_satuan_min)
                                        <div class="mt-2 text-xs font-medium text-slate-500">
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
            
            {{-- Tombol Kembali --}}
            <div class="mt-8 text-center sm:text-left">
                <a href="{{ route('kamus.publik.index', ['tahun' => $item->tahun_kamus]) }}"
                   class="inline-flex items-center gap-2 text-sm font-bold text-slate-600 hover:text-primary-600 bg-white hover:bg-slate-50 px-5 py-3 rounded-xl border border-slate-200 shadow-sm transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Kembali ke Daftar Kamus
                </a>
            </div>

        </div>
    </main>

</x-layouts.publik>