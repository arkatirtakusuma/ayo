<x-layouts.publik title="Usulan Berhasil Terkirim — AYO">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl p-8 sm:p-12 text-center shadow-xl">
            <div class="w-20 h-20 bg-green-100 dark:bg-green-500/20 text-green-600 dark:text-green-400 rounded-full flex items-center justify-center mx-auto mb-6">
                <i data-lucide="check-circle" class="w-10 h-10"></i>
            </div>
            
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white mb-2">Usulan Berhasil Terkirim!</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mb-8 max-w-md mx-auto">
                Terima kasih atas partisipasi Anda. Usulan Anda akan segera diverifikasi oleh Operator {{ label_kelurahan() }}.
            </p>

            <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-2xl p-6 mb-8">
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Kode AYO Anda</div>
                <div class="text-3xl font-mono font-extrabold text-primary-600 dark:text-primary-400 tracking-widest select-all">
                    {{ $kode ?? $usulan->kode_ayo }}
                </div>
                <p class="text-[10px] text-slate-500 mt-2">Simpan kode ini untuk melacak progres usulan Anda.</p>
            </div>

            <div class="flex flex-col sm:flex-row justify-center gap-3">
                <a href="{{ route('cek-status.detail', $kode ?? $usulan->kode_ayo) }}" class="w-full sm:w-auto bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 px-6 rounded-xl shadow-md transition">
                    Lacak Usulan Saya
                </a>
                <a href="{{ route('warga.beranda') }}" class="w-full sm:w-auto bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 font-bold py-3 px-6 rounded-xl transition">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</x-layouts.publik>