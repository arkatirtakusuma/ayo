<x-layouts.operator title="Detail Visi & Misi — Bappeda" active-menu="visi-misi">
    @push('styles')
        <style>
            /* Gaya untuk merender HTML Quill agar rapi di halaman detail */
            .wysiwyg-content ul { list-style-type: disc !important; padding-left: 1.5rem !important; margin-bottom: 1rem; }
            .wysiwyg-content ol { list-style-type: decimal !important; padding-left: 1.5rem !important; margin-bottom: 1rem; }
            .wysiwyg-content p { margin-bottom: 0.75rem; line-height: 1.6; }
            .wysiwyg-content li { margin-bottom: 0.25rem; }
        </style>
    @endpush

    <div class="max-w-4xl mx-auto space-y-6">
        
        {{-- Breadcrumb & Tombol Aksi --}}
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <a href="{{ route('operator.bappeda.visi-misi.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary-600 dark:text-slate-400 dark:hover:text-primary-400 transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Daftar
            </a>
            
            <div class="flex gap-2">
                <a href="{{ route('operator.bappeda.visi-misi.index') }}?edit={{ $visiMisi->id }}" class="hidden items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-700">
                    <i data-lucide="pencil" class="w-4 h-4"></i> Edit
                </a>
            </div>
        </div>

        {{-- Card Utama --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl shadow-sm overflow-hidden">
            
            {{-- Header Card --}}
            <div class="bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] p-6 sm:p-10 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 -mr-8 -mt-8 w-48 h-48 rounded-full bg-white/5 blur-3xl"></div>
                
                <div class="relative z-10">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/10 backdrop-blur-md text-xs font-semibold mb-8 border border-white/10">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-primary-300"></i>
                        RPJMD Periode: {{ $visiMisi->tahun_mulai }} - {{ $visiMisi->tahun_akhir }}
                    </div>
                    
                    @php
                        $namaPemda = app()->bound('tenant') ? app('tenant')->nama_pemda : 'Daerah';
                        $namaPemdaClean = str_replace(['Pemerintah ', 'Pemkot ', 'Pemkab '], '', $namaPemda);
                    @endphp
                    
                    {{-- Judul Kecil (Label) menggunakan H2 --}}
                    <h2 class="text-base sm:text-xs font-bold tracking-[0.2em] uppercase text-primary-300 mb-2">
                        Visi {{ $namaPemdaClean }}
                    </h2>
                    
                    {{-- Kalimat Visi (Besar) menggunakan H1 --}}
                    <h1 class="text-xl sm:text-2xl md:text-3xl font-bold leading-relaxed text-white">
                        "{{ $visiMisi->visi }}"
                    </h1>
                </div>
            </div>

            {{-- Body Card --}}
            <div class="p-6 sm:p-8 space-y-8">
                
                {{-- Misi --}}
                @if($visiMisi->misi)
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-widest text-primary-600 dark:text-primary-400 mb-3 flex items-center gap-2">
                            <i data-lucide="flag" class="w-4 h-4"></i> Misi
                        </h3>
                        <div class="wysiwyg-content text-sm sm:text-base text-slate-700 dark:text-slate-300">
                            {!! $visiMisi->misi !!}
                        </div>
                    </div>
                @endif

                {{-- Tujuan --}}
                @if($visiMisi->tujuan)
                    <hr class="border-slate-100 dark:border-white/5">
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-widest text-primary-600 dark:text-primary-400 mb-3 flex items-center gap-2">
                            <i data-lucide="target" class="w-4 h-4"></i> Tujuan
                        </h3>
                        <div class="wysiwyg-content text-sm sm:text-base text-slate-700 dark:text-slate-300">
                            {!! $visiMisi->tujuan !!}
                        </div>
                    </div>
                @endif

                {{-- Sasaran --}}
                @if($visiMisi->sasaran)
                    <hr class="border-slate-100 dark:border-white/5">
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-widest text-primary-600 dark:text-primary-400 mb-3 flex items-center gap-2">
                            <i data-lucide="crosshair" class="w-4 h-4"></i> Sasaran
                        </h3>
                        <div class="wysiwyg-content text-sm sm:text-base text-slate-700 dark:text-slate-300">
                            {!! $visiMisi->sasaran !!}
                        </div>
                    </div>
                @endif

                @if(!$visiMisi->misi && !$visiMisi->tujuan && !$visiMisi->sasaran)
                    <div class="text-center py-8 text-slate-500">
                        Belum ada detail Misi, Tujuan, atau Sasaran yang diisi.
                    </div>
                @endif

            </div>
            
            {{-- Footer Card --}}
            <div class="bg-slate-50 dark:bg-white/[0.02] px-6 py-4 border-t border-slate-200 dark:border-white/5 text-xs text-slate-500 flex justify-between items-center">
                <span>Terakhir diperbarui: {{ $visiMisi->updated_at->format('d M Y, H:i') }} WIB</span>
            </div>
        </div>
    </div>
</x-layouts.operator>