<x-layouts.publik title="Tatakala Musrenbang — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">
    
    {{-- ========================================================= --}}
    {{-- KONTEN --}}
    {{-- ========================================================= --}}
    <main>
        {{-- ✅ HERO SECTION (Menempel Atas, di belakang Navbar) --}}
        <section class="relative overflow-hidden bg-[#0A0F1E] text-white">
            <div class="absolute inset-0 bg-gradient-to-b from-[#0A0F1E] via-[#0F172A] to-[#1E293B] opacity-50"></div>
            <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full max-w-3xl h-[400px] bg-blue-600/20 rounded-full blur-[120px]"></div>
            <div class="absolute bottom-0 right-0 w-[500px] h-[500px] bg-indigo-600/10 rounded-full blur-[100px]"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>
            <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-blue-400/50 to-transparent"></div>

            {{-- pt-32 pb-32 agar konten aman dari navbar dan ada ruang di bawah --}}
            <div class="relative max-w-4xl mx-auto px-6 pt-40 pb-24 text-center">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/5 border border-white/10 text-xs font-semibold tracking-widest uppercase text-blue-300 mb-8 backdrop-blur-md">
                    <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                    Tahun Siklus {{ $tahun }}
                </div>
                
                <h1 class="text-6xl md:text-8xl lg:text-9xl font-black tracking-tighter leading-[0.9] mb-8">
                    Tatakala<br>
                    <span class="bg-gradient-to-r from-blue-400 via-indigo-400 to-purple-400 bg-clip-text text-transparent">Musrenbang</span>
                </h1>
                
                <p class="text-lg md:text-xl text-slate-400 font-medium leading-relaxed max-w-2xl mx-auto mb-12">
                    Jejak langkah aspirasi warga. Dari cerita di tingkat RT, hingga menjadi prioritas pembangunan {{ label_wilayah_induk() }}.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="{{ route('warga.usulan.input') }}" class="group relative inline-flex items-center justify-center gap-2 bg-white text-[#0A0F1E] px-8 py-4 rounded-full font-bold text-sm overflow-hidden transition-all hover:scale-105 shadow-[0_0_40px_rgba(255,255,255,0.1)]">
                        <span class="absolute inset-0 w-full h-full bg-gradient-to-r from-blue-100 to-white opacity-0 group-hover:opacity-100 transition-opacity"></span>
                        <span class="relative flex items-center gap-2">
                            Mulai Buat Usulan <i data-lucide="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform"></i>
                        </span>
                    </a>
                    @if($konfigurasi)
                    <a href="#timeline" class="inline-flex items-center justify-center gap-2 bg-white/5 hover:bg-white/10 border border-white/10 text-white px-8 py-4 rounded-full font-bold text-sm transition-all backdrop-blur-sm">
                        Lihat Alur Jadwal
                    </a>
                    @endif
                </div>
            </div>

            {{-- Scroll Indicator --}}
            <div class="absolute bottom-6 left-1/2 -translate-x-1/2 animate-bounce">
                <a href="#timeline" class="text-white/30 hover:text-white transition">
                    <i data-lucide="chevron-down" class="w-8 h-8"></i>
                </a>
            </div>
        </section>

        {{-- ✅ TIMELINE SECTION (Background Putih & Text Gelap) --}}
        <section class="bg-white border-t border-slate-200">
            <div id="timeline" class="relative py-24 md:py-32 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto text-slate-900">
                
                @if(!$konfigurasi)
                    <div class="text-center py-20">
                        <h3 class="text-3xl font-bold text-slate-900 mb-4">Jadwal Belum Tersedia</h3>
                        <p class="text-slate-600 text-lg">Bappeda belum mempublikasikan jadwal untuk tahun siklus ini.</p>
                    </div>
                @else
                    @php
                        $now = now();

                        $status1 = $now->between($konfigurasi->window_mulai, $konfigurasi->window_akhir) ? 'Aktif' : ($now->gt($konfigurasi->window_akhir) ? 'Selesai' : 'Mendatang');
                        $dot1 = $status1 === 'Aktif' ? 'bg-emerald-500 animate-pulse' : ($status1 === 'Selesai' ? 'bg-slate-300' : 'bg-blue-500');

                        $status2 = $now->between($konfigurasi->window_mulai, $konfigurasi->cut_off_rekap) ? 'Aktif' : ($now->gt($konfigurasi->cut_off_rekap) ? 'Selesai' : 'Mendatang');
                        $dot2 = $status2 === 'Aktif' ? 'bg-emerald-500 animate-pulse' : ($status2 === 'Selesai' ? 'bg-slate-300' : 'bg-blue-500');

                        $status3 = $now->startOfDay()->gt($konfigurasi->cut_off_rekap->startOfDay()) ? 'Selesai' : ($now->startOfDay()->eq($konfigurasi->cut_off_rekap->startOfDay()) ? 'Hari Ini' : 'Mendatang');
                        $dot3 = $status3 === 'Hari Ini' ? 'bg-amber-500 animate-pulse' : ($status3 === 'Selesai' ? 'bg-slate-300' : 'bg-blue-500');

                        $status4 = $now->startOfDay()->gt($konfigurasi->tanggal_musrenbang_kota->startOfDay()) ? 'Selesai' : ($now->startOfDay()->eq($konfigurasi->tanggal_musrenbang_kota->startOfDay()) ? 'Hari Ini' : 'Mendatang');
                        $dot4 = $status4 === 'Hari Ini' ? 'bg-emerald-500 animate-pulse' : ($status4 === 'Selesai' ? 'bg-slate-300' : 'bg-blue-500');

                        $slas = [
                            ['label' => 'Verifikasi ' . label_kelurahan(), 'hari' => $konfigurasi->sla_verifikasi_kelurahan],
                            ['label' => 'Terus ke ' . label_wilayah(), 'hari' => $konfigurasi->sla_terus_kecamatan],
                            ['label' => 'Terus ke SKPD', 'hari' => $konfigurasi->sla_terus_skpd],
                            ['label' => 'Tanggapan SKPD', 'hari' => $konfigurasi->sla_tanggapan_skpd],
                            ['label' => 'Verifikasi Bappeda', 'hari' => $konfigurasi->sla_verifikasi_bappeda],
                            ['label' => 'Keputusan Bappeda', 'hari' => $konfigurasi->sla_keputusan_bappeda],
                        ];
                    @endphp

                    <div class="mb-16">
                        <h2 class="text-sm font-bold tracking-[0.2em] text-blue-600 uppercase mb-4">Tahapan & Batas Waktu</h2>
                        <h3 class="text-4xl md:text-5xl font-extrabold tracking-tight text-slate-900">Linimasa Proses Usulan.</h3>
                    </div>

                    <div class="space-y-16">
                        
                        {{-- 1. Pengusulan Warga --}}
                        <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr] gap-6 md:gap-12 relative group">
                            <div class="md:text-right pt-1">
                                <div class="text-2xl font-mono font-bold text-slate-800 tracking-tight">
                                    {{ $konfigurasi->window_mulai->translatedFormat('d M') }} — {{ $konfigurasi->window_akhir->translatedFormat('d M Y') }}
                                </div>
                                <div class="flex md:justify-end items-center gap-2 mt-2">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dot1 }}"></span>
                                    <span class="text-xs font-semibold text-slate-500 tracking-wide uppercase">{{ $status1 }}</span>
                                </div>
                            </div>
                            <div class="relative pb-4 border-b border-slate-200">
                                <h4 class="text-3xl font-bold text-slate-900 mb-3">
                                    Pengusulan Warga
                                </h4>
                                <p class="text-slate-600 text-lg leading-relaxed max-w-2xl">
                                    Warga menyampaikan aspirasi dan permasalahan di lingkungannya melalui portal AYO. AI akan membantu mencocokkan usulan dengan kamus yang berlaku.
                                </p>
                            </div>
                        </div>

                        {{-- 2. Proses Verifikasi (SLA) --}}
                        <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr] gap-6 md:gap-12 relative group">
                            <div class="md:text-right pt-1">
                                <div class="text-2xl font-mono font-bold text-slate-800 tracking-tight">
                                    ± {{ array_sum(array_column($slas, 'hari')) }} Hari
                                </div>
                                <div class="flex md:justify-end items-center gap-2 mt-2">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dot2 }}"></span>
                                    <span class="text-xs font-semibold text-slate-500 tracking-wide uppercase">{{ $status2 }}</span>
                                </div>
                            </div>
                            <div class="relative pb-4 border-b border-slate-200">
                                <h4 class="text-3xl font-bold text-slate-900 mb-3">
                                    Validasi & Verifikasi Berjenjang
                                </h4>
                                <p class="text-slate-600 text-lg leading-relaxed max-w-2xl mb-8">
                                    Usulan diverifikasi oleh {{ label_kelurahan() }}, dibahas di {{ label_wilayah() }}, dan diteruskan ke SKPD terkait dengan batas waktu (SLA) yang disepakati.
                                </p>
                                
                                {{-- SLA Grid Minimalis --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4">
                                    @foreach($slas as $sla)
                                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                            <span class="text-sm text-slate-700">{{ $sla['label'] }}</span>
                                            <span class="text-xs font-mono font-bold text-blue-600">{{ $sla['hari'] }} Hari</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- 3. Cut-off Rekap --}}
                        <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr] gap-6 md:gap-12 relative group">
                            <div class="md:text-right pt-1">
                                <div class="text-2xl font-mono font-bold text-slate-800 tracking-tight">
                                    {{ $konfigurasi->cut_off_rekap->translatedFormat('d M Y') }}
                                </div>
                                <div class="flex md:justify-end items-center gap-2 mt-2">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dot3 }}"></span>
                                    <span class="text-xs font-semibold text-slate-500 tracking-wide uppercase">{{ $status3 }}</span>
                                </div>
                            </div>
                            <div class="relative pb-4 border-b border-slate-200">
                                <h4 class="text-3xl font-bold text-slate-900 mb-3">
                                    Batas Cut-off Rekap
                                </h4>
                                <p class="text-slate-600 text-lg leading-relaxed max-w-2xl">
                                    Batas akhir seluruh usulan divalidasi dan disahkan sebelum dibahas dalam forum tertinggi. Usulan yang belum tuntas tidak dapat dibawa ke tahap berikutnya.
                                </p>
                            </div>
                        </div>

                        {{-- 4. Musrenbang Kota --}}
                        <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr] gap-6 md:gap-12 relative group">
                            <div class="md:text-right pt-1">
                                <div class="text-2xl font-mono font-bold text-slate-800 tracking-tight">
                                    {{ $konfigurasi->tanggal_musrenbang_kota->translatedFormat('d M Y') }}
                                </div>
                                <div class="flex md:justify-end items-center gap-2 mt-2">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dot4 }}"></span>
                                    <span class="text-xs font-semibold text-slate-500 tracking-wide uppercase">{{ $status4 }}</span>
                                </div>
                            </div>
                            <div class="relative pb-4">
                                <h4 class="text-3xl font-bold text-slate-900 mb-3">
                                    Puncak Musrenbang {{ label_wilayah_induk() }}
                                </h4>
                                <p class="text-slate-600 text-lg leading-relaxed max-w-2xl">
                                    Forum pengambilan keputusan akhir. Aspirasi warga yang telah lolos verifikasi akan diperjuangkan menjadi program prioritas daerah.
                                </p>
                            </div>
                        </div>

                    </div>
                @endif
            </div>
        </section>

        {{-- ✅ FOOTER CTA (Kembali Gelap) --}}
        <section class="border-t border-white/10 bg-[#0A0F1E]">
            <div class="max-w-4xl mx-auto py-20 px-4 text-center">
                <h2 class="text-4xl font-extrabold text-white mb-6 tracking-tight">Siap menyuarakan aspirasimu?</h2>
                <p class="text-slate-400 text-lg mb-10 max-w-2xl mx-auto">Jangan biarkan ide pembangunan di sekitarmu hanya menjadi wacana. Sampaikan sekarang dan pantau prosesnya.</p>
                <a href="{{ route('warga.usulan.input') }}" class="inline-flex items-center justify-center gap-2 bg-white text-[#0A0F1E] hover:bg-slate-200 px-10 py-5 rounded-full font-bold text-lg transition-transform hover:-translate-y-1 shadow-[0_0_40px_rgba(255,255,255,0.1)]">
                    <i data-lucide="plus-circle" class="w-5 h-5"></i> Buat Usulan Sekarang
                </a>
            </div>
        </section>
    </main>

</x-layouts.publik>