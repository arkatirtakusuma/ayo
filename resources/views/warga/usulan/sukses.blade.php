<x-layouts.publik title="Usulan Berhasil Terkirim — AYO">
    {{-- Menggunakan w-full dan px yang responsif --}}
    <div class="w-full px-4 sm:px-8 lg:px-12 py-12 sm:py-20">
        
        {{-- Card menggunakan w-full agar memenuhi layar, dengan max-w-5xl agar di layar sangat besar tetap nyaman dibaca --}}
        <div class="w-full max-w-5xl mx-auto bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl p-8 sm:p-12 lg:p-16 text-center shadow-xl">
            
            {{-- Icon --}}
            <div class="w-24 h-24 bg-green-100 dark:bg-green-500/20 text-green-600 dark:text-green-400 rounded-full flex items-center justify-center mx-auto mb-8 shadow-inner">
                <i data-lucide="check-circle" class="w-12 h-12"></i>
            </div>
            
            {{-- Judul & Deskripsi --}}
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 dark:text-white mb-4 tracking-tight">Usulan Berhasil Terkirim!</h1>
            <p class="text-lg sm:text-lg text-slate-500 dark:text-slate-400 mb-10 max-w-2xl mx-auto leading-relaxed">
                Terima kasih atas partisipasi Anda. Usulan Anda akan segera diverifikasi oleh Operator {{ label_kelurahan() }}.
            </p>

            {{-- Box Kode AYO --}}
            <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-2xl p-8 sm:p-12 mb-10 max-w-3xl mx-auto">
                <div class="text-xs sm:text-sm font-bold text-slate-500 uppercase tracking-widest mb-3">Kode AYO Anda</div>
                <div class="text-2xl sm:text-3xl lg:text-4xl font-mono font-extrabold text-primary-600 dark:text-primary-400 tracking-widest select-all drop-shadow-sm">
                    {{ $kode ?? $usulan->kode_ayo }}
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-4">Simpan kode ini untuk melacak progres usulan Anda.</p>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex flex-col sm:flex-row justify-center gap-4 max-w-2xl mx-auto">
                <a href="{{ route('cek-status.detail', $kode ?? $usulan->kode_ayo) }}" class="w-full sm:w-auto flex-1 bg-primary-600 hover:bg-primary-700 text-white font-bold text-base py-4 px-8 rounded-xl shadow-lg shadow-primary-600/30 transition transform hover:-translate-y-0.5">
                    Lacak Usulan Saya
                </a>
                <a href="{{ route('warga.beranda') }}" class="w-full sm:w-auto flex-1 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 font-bold text-base py-4 px-8 rounded-xl transition">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</x-layouts.publik>