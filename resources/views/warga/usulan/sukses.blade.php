<x-layouts.publik title="Usulan Berhasil Terkirim — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">

    {{-- ========== HERO SECTION ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-7xl mx-auto px-6 text-center">
            <h1 class="text-3xl md:text-5xl font-black tracking-tighter leading-[1.1] mb-4 text-emerald-400">Usulan Terkirim!</h1>
            <p class="text-base text-slate-400 font-medium">Terima kasih atas partisipasi Anda membangun daerah.</p>
        </div>
    </section>

    {{-- ========== AREA KONTEN ========== --}}
    <main class="relative -mt-10 z-10 pb-24">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-8 md:p-12 text-center">
                
                <div class="w-24 h-24 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-8 shadow-inner border-4 border-white">
                    <i data-lucide="check-circle" class="w-12 h-12"></i>
                </div>
                
                <h2 class="text-2xl font-black text-slate-900 mb-3">Usulan Berhasil Disimpan</h2>
                <p class="text-base text-slate-500 mb-8 max-w-lg mx-auto">
                    Usulan Anda akan segera diverifikasi oleh Operator {{ label_kelurahan() }}.
                </p>

                {{-- Box Kode AYO --}}
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-6 md:p-8 mb-10 w-full max-w-2xl mx-auto overflow-x-auto">
                    <div class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-3">Kode AYO Anda</div>
                    
                    {{-- Tambahkan whitespace-nowrap dan text-[...] responsif --}}
                    <div class="text-xl sm:text-2xl md:text-3xl lg:text-4xl font-mono font-black text-primary-600 tracking-wider sm:tracking-widest whitespace-nowrap select-all drop-shadow-sm text-center">
                        {{ $kode ?? $usulan->kode_ayo }}
                    </div>
                    
                    <p class="text-xs text-slate-500 mt-4">Simpan kode ini untuk melacak progres usulan Anda.</p>
                </div>

                <div class="flex flex-col sm:flex-row justify-center gap-3 max-w-md mx-auto">
                    <a href="{{ route('cek-status.detail', $kode ?? $usulan->kode_ayo) }}" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm py-3.5 px-6 rounded-xl shadow-lg shadow-primary-600/30 transition flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Lacak Usulan
                    </a>
                    <a href="{{ route('warga.beranda') }}" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm py-3.5 px-6 rounded-xl transition flex items-center justify-center gap-2">
                        <i data-lucide="home" class="w-4 h-4"></i> Ke Beranda
                    </a>
                </div>

            </div>
        </div>
    </main>
</x-layouts.publik>