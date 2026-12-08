<x-layouts.operator title="Detail Visi & Misi — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="visi-misi">
    <div class="max-w-4xl mx-auto space-y-6">

        {{-- Tombol Kembali --}}
        <div class="mb-4">
            <a href="{{ route('operator.bappeda.visi-misi.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary-600 transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Kembali ke Daftar
            </a>
        </div>

        {{-- Header Card --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 sm:p-8 shadow-sm">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold mb-3
                        @if($visiMisi->level === 'VISI') bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400
                        @elseif($visiMisi->level === 'MISI') bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400
                        @elseif($visiMisi->level === 'TUJUAN') bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400
                        @else bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 @endif">
                        {{ $visiMisi->level }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ $visiMisi->nama }}</h1>
                    <div class="mt-2 flex flex-wrap items-center gap-4 text-sm text-slate-500 dark:text-slate-400">
                        <span class="flex items-center gap-1.5"><i data-lucide="hash" class="w-4 h-4"></i> Kode: {{ $visiMisi->kode ?? '-' }}</span>
                        <span class="flex items-center gap-1.5"><i data-lucide="calendar" class="w-4 h-4"></i> {{ $visiMisi->tahun_mulai }} - {{ $visiMisi->tahun_akhir }}</span>
                    </div>
                </div>
                
                <a href="#" onclick="alert('Gunakan tombol Edit di halaman utama untuk mengubah data ini.'); return false;" class="hidden sm:inline-flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-white/5 hover:bg-slate-200 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 px-4 py-2 text-sm font-semibold transition">
                    <i data-lucide="pencil" class="w-4 h-4"></i> Edit
                </a>
            </div>
        </div>

        {{-- Grid Informasi --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            {{-- Induk (Parent) --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4 pb-3 border-b border-slate-100 dark:border-white/5">
                    <i data-lucide="corner-down-right" class="w-4 h-4 text-primary-500"></i> Induk (Parent)
                </h3>
                @if($visiMisi->parents && $visiMisi->parents->count() > 0)
                    <ul class="space-y-2">
                        @foreach($visiMisi->parents as $parent)
                            <li class="text-sm text-slate-700 dark:text-slate-300 flex items-start gap-2">
                                <span class="font-mono text-xs text-slate-500 mt-0.5">{{ $parent->kode }}</span>
                                <span>{{ $parent->nama }}</span>
                            </li>
                        @endforeach
                    </ul>
                @elseif($visiMisi->parent)
                    <div class="text-sm text-slate-700 dark:text-slate-300 flex items-start gap-2">
                        <span class="font-mono text-xs text-slate-500 mt-0.5">{{ $visiMisi->parent->kode }}</span>
                        <span>{{ $visiMisi->parent->nama }}</span>
                    </div>
                @else
                    <p class="text-sm text-slate-500 italic">Tidak ada induk (Level Teratas)</p>
                @endif
            </div>

            {{-- Turunan (Children) --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4 pb-3 border-b border-slate-100 dark:border-white/5">
                    <i data-lucide="git-branch" class="w-4 h-4 text-indigo-500"></i> Turunan (Children)
                </h3>
                @if($visiMisi->children && $visiMisi->children->count() > 0)
                    <ul class="space-y-2">
                        @foreach($visiMisi->children as $child)
                            <li class="text-sm text-slate-700 dark:text-slate-300 flex items-start gap-2">
                                <span class="font-mono text-xs text-slate-500 mt-0.5">{{ $child->kode }}</span>
                                <span>{{ $child->nama }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-slate-500 italic">Belum ada data turunan.</p>
                @endif
            </div>
        </div>

        {{-- Definisi Operasional (Quill HTML) --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4 pb-3 border-b border-slate-100 dark:border-white/5">
                <i data-lucide="file-text" class="w-4 h-4 text-emerald-500"></i> Definisi Operasional
            </h3>
            @if($visiMisi->definisi_operasional)
                {{-- Render HTML dari Quill --}}
                <div class="prose prose-sm dark:prose-invert max-w-none text-slate-700 dark:text-slate-300 leading-relaxed">
                    {!! $visiMisi->definisi_operasional !!}
                </div>
            @else
                <p class="text-sm text-slate-500 italic">Belum ada definisi operasional.</p>
            @endif
        </div>

        {{-- Keywords --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4 pb-3 border-b border-slate-100 dark:border-white/5">
                <i data-lucide="tags" class="w-4 h-4 text-amber-500"></i> Keywords / Kata Kunci
            </h3>
            @if($visiMisi->keywords)
                <div class="flex flex-wrap gap-2">
                    @foreach(explode(',', $visiMisi->keywords) as $kw)
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300 text-xs font-medium border border-slate-200 dark:border-white/5">
                            {{ trim($kw) }}
                        </span>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500 italic">Belum ada keywords.</p>
            @endif
        </div>
        
        {{-- Kategori Terkait --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4 pb-3 border-b border-slate-100 dark:border-white/5">
                <i data-lucide="layers" class="w-4 h-4 text-purple-500"></i> Kategori Terkait
            </h3>
            @if($visiMisi->kategoriItems && $visiMisi->kategoriItems->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($visiMisi->kategoriItems as $kat)
                        <div class="p-3 bg-slate-50 dark:bg-white/5 rounded-lg border border-slate-200 dark:border-white/5 flex items-center gap-3">
                            <span class="font-mono text-xs font-bold text-slate-500">{{ $kat->kode_kategori }}</span>
                            <span class="text-sm text-slate-800 dark:text-slate-200 font-medium">{{ $kat->nama_kategori }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500 italic">Belum ada kategori yang terhubung.</p>
            @endif
        </div>

    </div>
</x-layouts.operator>