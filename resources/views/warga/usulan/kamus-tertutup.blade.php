<x-layouts.publik title="Kamus Belum Dibuka — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">

    {{-- ========== HERO SECTION ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-7xl mx-auto px-6 text-center">
            <h1 class="text-3xl md:text-4xl font-black tracking-tighter leading-[1.1] mb-4">Informasi Kamus</h1>
            <p class="text-base text-slate-400 font-medium">Status ketersediaan kamus usulan tahun ini.</p>
        </div>
    </section>

    {{-- ========== AREA KONTEN ========== --}}
    <main class="relative -mt-10 z-10 pb-24">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-8 md:p-12 text-center">
                
                <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-amber-50 flex items-center justify-center border border-amber-100">
                    <i data-lucide="calendar-clock" class="w-10 h-10 text-amber-500"></i>
                </div>

                <h2 class="text-2xl font-black text-slate-900 mb-3">Kamus Usulan Belum Dibuka</h2>
                <p class="text-base text-slate-600 mb-8 max-w-lg mx-auto">
                    {{ $pesan }}
                </p>

                <div class="bg-blue-50 border border-blue-100 rounded-2xl p-5 mb-8 text-left max-w-xl mx-auto">
                    <p class="text-sm text-blue-800 flex items-start gap-3">
                        <i data-lucide="info" class="w-5 h-5 flex-shrink-0 mt-0.5 text-blue-600"></i>
                        <span class="leading-relaxed">
                            Setiap tahun siklus perencanaan punya periode input sendiri. Tahun <strong>{{ $tahun }}</strong>
                            belum dibuka oleh operator. Silakan cek kembali nanti atau hubungi
                            {{ strtolower(label_wilayah()) }} setempat.
                        </span>
                    </p>
                </div>

                <div class="flex gap-3 justify-center flex-wrap">
                    <a href="{{ route('warga.beranda') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold shadow-lg shadow-primary-600/20 transition">
                        <i data-lucide="home" class="w-4 h-4"></i> Kembali ke Beranda
                    </a>
                    <a href="{{ route('cek-status.form') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold transition">
                        <i data-lucide="search" class="w-4 h-4"></i> Lacak Usulan Lama
                    </a>
                </div>

            </div>
        </div>
    </main>
</x-layouts.publik>