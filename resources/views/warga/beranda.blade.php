<x-layouts.app title="Beranda Warga — AYO">
    <div class="max-w-7xl mx-auto space-y-6">
        
        {{-- 
            ============================================================
            HERO SECTION: Sambutan & Info Siklus
            ============================================================
        --}}
        <div class="relative bg-gradient-to-br from-primary-600 to-indigo-800 rounded-3xl p-6 sm:p-8 overflow-hidden shadow-xl shadow-primary-900/10">
            {{-- Dekorasi Background --}}
            <div class="absolute top-0 right-0 -mt-10 -mr-10 w-40 h-40 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute bottom-0 right-20 -mb-10 w-32 h-32 bg-blue-400/20 rounded-full blur-xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex-1">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-white text-xs font-semibold mb-3 backdrop-blur-sm">
                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                        Tahun Siklus {{ tahun_siklus_aktif() }}
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Halo, {{ explode(' ', $user->name)[0] }}! 👋
                    </h1>
                    <p class="text-sm text-primary-100 mt-2 max-w-xl leading-relaxed">
                        Selamat datang di portal aspirasi warga {{ label_kelurahan() }} {{ $user->wilayah?->nama }}. 
                        Sampaikan ide pembangunan di wilayah Anda dan pantau prosesnya hingga masuk ke Musrenbang.
                    </p>
                </div>
                <div class="flex shrink-0 gap-3">
                    <a href="{{ route('warga.usulan.input') }}" 
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-white text-primary-700 hover:bg-slate-50 px-6 py-3 text-sm font-bold shadow-lg transition-transform hover:-translate-y-0.5">
                        <i data-lucide="plus-circle" class="w-5 h-5"></i>
                        Buat Usulan Baru
                    </a>
                </div>
            </div>
        </div>

        {{-- 
            ============================================================
            STATISTIK CARDS (Bento Style)
            ============================================================
        --}}
        {{-- BARIS 1: STATISTIK PERSONAL WARGA --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div class="bg-primary-600 rounded-2xl p-6 text-white shadow-lg shadow-primary-600/30">
                <div class="flex items-center gap-3 mb-2">
                    <i data-lucide="file-text" class="w-6 h-6 text-primary-200"></i>
                    <span class="text-sm font-semibold text-primary-100 uppercase tracking-widest">Usulan Saya</span>
                </div>
                <div class="text-4xl font-extrabold">{{ $stats['warga_count'] }}</div>
                <div class="text-xs text-primary-200 mt-2">Total usulan yang Anda buat</div>
            </div>
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <i data-lucide="wallet" class="w-6 h-6 text-emerald-500"></i>
                    <span class="text-sm font-semibold text-slate-500 uppercase tracking-widest">Total Anggaran Saya</span>
                </div>
                <div class="text-4xl font-extrabold text-slate-900 dark:text-white">
                    <span class="text-lg text-slate-400 font-normal mr-1">Rp</span>{{ number_format($stats['warga_anggaran'], 0, ',', '.') }}
                </div>
                <div class="text-xs text-slate-500 mt-2">Akumulasi anggaran usulan Anda</div>
            </div>
        </div>

        {{-- BARIS 2: STATISTIK LINGKUP WILAYAH --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
            <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-2xl p-5 flex items-center justify-between">
                <div>
                    <div class="text-[10px] font-bold uppercase text-slate-500 mb-1">Total Usulan di {{ label_kelurahan() }}</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['kel_count'] }} Usulan</div>
                    <div class="text-sm font-semibold text-emerald-600 mt-1">Rp {{ number_format($stats['kel_anggaran'], 0, ',', '.') }}</div>
                </div>
                <div class="w-12 h-12 rounded-full bg-slate-200 dark:bg-white/10 flex items-center justify-center">
                    <i data-lucide="building" class="w-6 h-6 text-slate-500"></i>
                </div>
            </div>

            <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-2xl p-5 flex items-center justify-between">
                <div>
                    <div class="text-[10px] font-bold uppercase text-slate-500 mb-1">Total Usulan di {{ label_wilayah() }}</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['kec_count'] }} Usulan</div>
                    <div class="text-sm font-semibold text-amber-600 mt-1">Rp {{ number_format($stats['kec_anggaran'], 0, ',', '.') }}</div>
                </div>
                <div class="w-12 h-12 rounded-full bg-slate-200 dark:bg-white/10 flex items-center justify-center">
                    <i data-lucide="landmark" class="w-6 h-6 text-slate-500"></i>
                </div>
            </div>
        </div>
        {{-- 
            ============================================================
            MAIN CONTENT (2 Kolom)
            ============================================================
        --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            {{-- Kolom Kiri: Riwayat Usulan (Span 2) --}}
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="history" class="w-5 h-5 text-slate-400"></i>
                        Usulan Terakhir Anda
                    </h3>
                    <a href="{{ route('cek-status.form') }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700 bg-primary-50 dark:bg-primary-500/10 px-3 py-1.5 rounded-lg transition">
                        Lacak Usulan Lain
                    </a>
                </div>

                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl overflow-hidden shadow-sm">
                    <div class="divide-y divide-slate-100 dark:divide-white/5">
                        @forelse($usulans as $u)
                            <div class="p-5 hover:bg-slate-50 dark:hover:bg-white/[0.02] transition group">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                                    <div class="flex-1 min-w-0">
                                        
                                        {{-- Header: Kode, Badge Status, Waktu --}}
                                        <div class="flex items-center gap-2 mb-2 flex-wrap">
                                            <span class="font-mono text-[11px] font-bold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-white/10 px-2 py-0.5 rounded">
                                                {{ $u->kode_ayo }}
                                            </span>
                                            
                                            {{-- Status Badge Dinamis berdasarkan Enum --}}
                                            @php
                                                $statusColor = match(true) {
                                                    in_array($u->status->value, ['USULAN_BARU', 'DIVERIFIKASI']) => 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400',
                                                    in_array($u->status->value, ['DITERUSKAN_KE_SKPD', 'DITINDAKLANJUTI']) => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-400',
                                                    in_array($u->status->value, ['SELESAI', 'MASUK_REKAP_KOTA']) => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400',
                                                    in_array($u->status->value, ['DITOLAK_SKPD', 'DITOLAK_KELURAHAN', 'DITOLAK_KECAMATAN']) => 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400',
                                                    default => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400'
                                                };
                                            @endphp
                                            <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full {{ $statusColor }}">
                                                {{ str_replace('_', ' ', $u->status->value) }}
                                            </span>
                                            
                                            <span class="text-[11px] text-slate-400 ml-auto sm:ml-0">{{ $u->created_at->diffForHumans() }}</span>
                                        </div>

                                        {{-- Judul & Detail --}}
                                        <h4 class="text-sm font-bold text-slate-900 dark:text-white leading-snug line-clamp-2 mb-2 group-hover:text-primary-600 transition">
                                            {{ $u->permasalahan }}
                                        </h4>
                                        
                                        <div class="flex items-center flex-wrap gap-x-4 gap-y-2 text-[11px] text-slate-500 dark:text-slate-400">
                                            <span class="flex items-center gap-1.5 bg-slate-50 dark:bg-white/5 px-2 py-1 rounded-md">
                                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i> 
                                                <span class="truncate max-w-[150px]">{{ $u->lokasi_pekerjaan_teks }}</span>
                                            </span>
                                            @if($u->volume_teks)
                                                <span class="flex items-center gap-1.5 bg-slate-50 dark:bg-white/5 px-2 py-1 rounded-md">
                                                    <i data-lucide="layers" class="w-3.5 h-3.5 text-slate-400"></i> 
                                                    {{ $u->volume_teks }}
                                                </span>
                                            @endif
                                            
                                            @if($u->itemKamus)
                                                <span class="flex items-center gap-1.5 bg-slate-50 dark:bg-white/5 px-2 py-1 rounded-md">
                                                    <i data-lucide="book" class="w-3.5 h-3.5 text-slate-400"></i> 
                                                    {{ $u->namaItemTampil() }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    
                                    {{-- Tombol Detail --}}
                                    <a href="{{ route('cek-status.detail', $u->kode_ayo) }}" class="shrink-0 flex items-center justify-center w-full sm:w-auto gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 bg-white dark:bg-[#0F1014] border border-slate-200 dark:border-white/10 hover:border-primary-400 hover:text-primary-600 px-4 py-2.5 rounded-xl transition shadow-sm mt-2 sm:mt-0">
                                        Lihat Detail <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-16">
                                <div class="w-20 h-20 rounded-full bg-slate-50 dark:bg-white/5 flex items-center justify-center mx-auto mb-4 border border-slate-100 dark:border-white/10">
                                    <i data-lucide="inbox" class="w-10 h-10 text-slate-300 dark:text-slate-500"></i>
                                </div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Belum Ada Usulan</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-xs mx-auto">Anda belum pernah membuat usulan di siklus ini. Mari mulai sampaikan aspirasi Anda!</p>
                                <a href="{{ route('warga.usulan.input') }}" class="inline-flex items-center gap-2 mt-4 text-xs font-bold text-primary-600 bg-primary-50 dark:bg-primary-500/10 px-4 py-2 rounded-lg hover:bg-primary-100 transition">
                                    <i data-lucide="plus" class="w-4 h-4"></i> Buat Usulan Pertama
                                </a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Info Tambahan --}}
            <div class="space-y-4">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <i data-lucide="info" class="w-5 h-5 text-slate-400"></i>
                    Informasi Siklus
                </h3>

                {{-- Card Konsep Kelurahan (Opsional, jika data ada) --}}
                <div class="bg-gradient-to-b from-blue-50 to-white dark:from-blue-900/20 dark:to-[#16171C] border border-blue-100 dark:border-blue-500/20 rounded-2xl p-5 shadow-sm">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="p-1.5 bg-blue-100 dark:bg-blue-500/30 rounded-lg">
                            <i data-lucide="book-open" class="w-4 h-4 text-blue-700 dark:text-blue-400"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">Tema {{ label_kelurahan() }}</h2>
                    </div>
                    
                    @php
                        // Ambil konsep tahun ini untuk ditampilkan sebagai info
                        $konsepTahunIni = \App\Models\KonsepKelurahan::where('id_wilayah', $user->id_wilayah)
                            ->where('tahun_siklus', tahun_siklus_aktif())
                            ->first();
                    @endphp

                    @if($konsepTahunIni && $konsepTahunIni->tema_utama)
                        <div class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-4 wysiwyg-content">
                            {!! strip_tags($konsepTahunIni->tema_utama) !!}
                        </div>
                        <div class="mt-3 pt-3 border-t border-blue-100 dark:border-white/10">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">Status Konsep</span>
                            <div class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $konsepTahunIni->status->label() }}</div>
                        </div>
                    @else
                        <p class="text-xs text-slate-500 italic">Belum ada tema pembangunan yang ditetapkan untuk tahun ini.</p>
                    @endif
                </div>

                {{-- Card Panduan Singkat --}}
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2">
                        <i data-lucide="help-circle" class="w-4 h-4 text-slate-400"></i>
                        Alur Pengusulan
                    </h4>
                    <ul class="space-y-3 relative before:absolute before:inset-0 before:ml-2 before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-gradient-to-b before:from-transparent before:via-slate-200 dark:before:via-slate-700 before:to-transparent">
                        <li class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                            <div class="flex items-center justify-center w-5 h-5 rounded-full border-2 border-white dark:border-[#16171C] bg-primary-500 text-white shadow shrink-0 z-10">
                                <span class="text-[9px] font-bold">1</span>
                            </div>
                            <div class="w-[calc(100%-2rem)] ml-3 text-xs text-slate-600 dark:text-slate-400">
                                Isi formulir usulan & dapatkan rekomendasi AI.
                            </div>
                        </li>
                        <li class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                            <div class="flex items-center justify-center w-5 h-5 rounded-full border-2 border-white dark:border-[#16171C] bg-slate-300 dark:bg-slate-600 text-white shadow shrink-0 z-10">
                                <span class="text-[9px] font-bold">2</span>
                            </div>
                            <div class="w-[calc(100%-2rem)] ml-3 text-xs text-slate-600 dark:text-slate-400">
                                Verifikasi & penentuan kewenangan oleh {{ label_kelurahan() }}.
                            </div>
                        </li>
                        <li class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                            <div class="flex items-center justify-center w-5 h-5 rounded-full border-2 border-white dark:border-[#16171C] bg-slate-300 dark:bg-slate-600 text-white shadow shrink-0 z-10">
                                <span class="text-[9px] font-bold">3</span>
                            </div>
                            <div class="w-[calc(100%-2rem)] ml-3 text-xs text-slate-600 dark:text-slate-400">
                                Pembahasan di tingkat {{ label_wilayah() }} hingga SKPD.
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
            
        </div>
    </div>
</x-layouts.app>