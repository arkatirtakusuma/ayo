<x-layouts.publik title="Tatakala Musrenbang — AYO">
    <div class="max-w-4xl mx-auto py-12 px-4 sm:px-6">
        
        {{-- Header --}}
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary-100 dark:bg-primary-500/20 mb-4 shadow-sm">
                <i data-lucide="calendar-days" class="w-8 h-8 text-primary-600 dark:text-primary-400"></i>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Tatakala Musrenbang</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 max-w-xl mx-auto">
                Jadwal resmi pelaksanaan Musyawarah Perencanaan Pembangunan (Musrenbang) untuk Perencanaan Tahun Anggaran <strong>{{ $tahun }}</strong>.
            </p>
        </div>

        @if(!$konfigurasi)
            <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-2xl p-6 text-center">
                <i data-lucide="alert-triangle" class="w-10 h-10 text-amber-500 mx-auto mb-3"></i>
                <h3 class="text-lg font-bold text-amber-900 dark:text-amber-200">Jadwal Belum Tersedia</h3>
                <p class="text-sm text-amber-700 dark:text-amber-400 mt-1">Bappeda belum mempublikasikan jadwal untuk tahun siklus ini.</p>
            </div>
        @else
            <div class="max-w-3xl mx-auto">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white mb-8 flex items-center gap-2 border-b border-slate-200 dark:border-white/10 pb-4">
                    <i data-lucide="flag" class="w-5 h-5 text-primary-500"></i> Tahapan & Batas Waktu
                </h2>

                @php
                    $slas = [
                        ['label' => 'Verifikasi {{ label_kelurahan() }}', 'hari' => $konfigurasi->sla_verifikasi_kelurahan],
                        ['label' => 'Terus ke {{ label_wilayah() }}', 'hari' => $konfigurasi->sla_terus_kecamatan],
                        ['label' => 'Terus ke SKPD', 'hari' => $konfigurasi->sla_terus_skpd],
                        ['label' => 'Tanggapan SKPD', 'hari' => $konfigurasi->sla_tanggapan_skpd],
                        ['label' => 'Verifikasi Bappeda', 'hari' => $konfigurasi->sla_verifikasi_bappeda],
                        ['label' => 'Keputusan Bappeda', 'hari' => $konfigurasi->sla_keputusan_bappeda],
                    ];
                @endphp

                <div class="relative border-l-2 border-slate-200 dark:border-white/10 ml-3 space-y-8 pb-4">
                    
                    {{-- 1. Input Warga --}}
                    <div class="relative pl-8">
                        <div class="absolute -left-[17px] top-1 w-8 h-8 rounded-full bg-primary-600 text-white flex items-center justify-center shadow-md">
                            <span class="text-xs font-bold">1</span>
                        </div>
                        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                            <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Pengusulan Warga</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-3">Warga dapat menyampaikan aspirasi melalui portal AYO.</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 px-2.5 py-1.5 rounded-lg border border-emerald-200 dark:border-emerald-500/20">
                                    <i data-lucide="play-circle" class="w-3.5 h-3.5"></i> 
                                    Mulai: {{ $konfigurasi->window_mulai->translatedFormat('d F Y') }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400 px-2.5 py-1.5 rounded-lg border border-red-200 dark:border-red-500/20">
                                    <i data-lucide="stop-circle" class="w-3.5 h-3.5"></i> 
                                    Tutup: {{ $konfigurasi->window_akhir->translatedFormat('d F Y') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Proses Verifikasi (SLA) --}}
                    <div class="relative pl-8">
                        <div class="absolute -left-[17px] top-1 w-8 h-8 rounded-full bg-slate-700 text-white flex items-center justify-center shadow-md">
                            <span class="text-xs font-bold">2</span>
                        </div>
                        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                            <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                                Proses Validasi & Verifikasi
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Usulan diproses berjenjang dengan batas waktu maksimal (SLA) sebagai berikut:</p>
                            
                            {{-- Grid untuk SLA agar rapi --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach($slas as $sla)
                                    <div class="flex items-center justify-between bg-slate-50 dark:bg-white/5 px-3 py-2 rounded-lg border border-slate-100 dark:border-white/5">
                                        <span class="text-xs text-slate-600 dark:text-slate-400">{{ $sla['label'] }}</span>
                                        <span class="text-xs font-bold text-primary-600 dark:text-primary-400 whitespace-nowrap">
                                            {{ $sla['hari'] }} Hari
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- 3. Cut-off Rekap --}}
                    <div class="relative pl-8">
                        <div class="absolute -left-[17px] top-1 w-8 h-8 rounded-full bg-slate-800 text-white flex items-center justify-center shadow-md">
                            <span class="text-xs font-bold">3</span>
                        </div>
                        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                            <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Batas Cut-off Rekap {{ label_wilayah_induk() }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-3">Batas akhir penginputan dan verifikasi usulan sebelum dibahas di tingkat {{ label_wilayah_induk() }}.</p>
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400 px-2.5 py-1.5 rounded-lg border border-amber-200 dark:border-amber-500/20">
                                <i data-lucide="calendar-x" class="w-3.5 h-3.5"></i> 
                                {{ $konfigurasi->cut_off_rekap->translatedFormat('d F Y') }}
                            </span>
                        </div>
                    </div>

                    {{-- 4. Musrenbang Kota --}}
                    <div class="relative pl-8">
                        <div class="absolute -left-[17px] top-1 w-8 h-8 rounded-full bg-primary-600 text-white flex items-center justify-center shadow-md">
                            <span class="text-xs font-bold">4</span>
                        </div>
                        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                            <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Puncak Musrenbang {{ label_wilayah_induk() }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-3">Forum puncak penentuan prioritas pembangunan tingkat {{ label_wilayah_induk() }}.</p>
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 px-2.5 py-1.5 rounded-lg border border-indigo-200 dark:border-indigo-500/20">
                                <i data-lucide="users" class="w-3.5 h-3.5"></i> 
                                {{ $konfigurasi->tanggal_musrenbang_kota->translatedFormat('d F Y') }}
                            </span>
                        </div>
                    </div>

                </div>
            </div>
        @endif

        {{-- Tombol Aksi --}}
        <div class="mt-12 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="{{ route('warga.usulan.input') }}" class="w-full sm:w-auto px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-primary-600/30 transition text-center flex items-center justify-center gap-2">
                <i data-lucide="plus-circle" class="w-4 h-4"></i> Buat Usulan Sekarang
            </a>
            <a href="{{ route('beranda') }}" class="w-full sm:w-auto px-6 py-3 bg-white dark:bg-white/5 border border-slate-300 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 font-bold text-sm rounded-xl transition text-center">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</x-layouts.publik>