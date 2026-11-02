<x-layouts.app title="Kamus Belum Dibuka — AYO">

    <div class="min-h-[70vh] flex items-center justify-center px-4">
        <div class="max-w-md w-full text-center">
            <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center">
                <i data-lucide="calendar-clock" class="w-10 h-10 text-amber-600 dark:text-amber-400"></i>
            </div>

            <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-2">
                Kamus Usulan Belum Dibuka
            </h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mb-6">
                {{ $pesan }}
            </p>

            <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4 mb-6 text-left">
                <p class="text-xs text-blue-800 dark:text-blue-300 flex items-start gap-2">
                    <i data-lucide="info" class="w-4 h-4 flex-shrink-0 mt-0.5"></i>
                    <span>
                        Setiap tahun siklus perencanaan punya periode input sendiri. Tahun <strong>{{ $tahun }}</strong>
                        belum dibuka oleh operator. Silakan cek kembali nanti atau hubungi
                        {{ strtolower(label_wilayah()) }} setempat.
                    </span>
                </p>
            </div>

            <div class="flex gap-2 justify-center flex-wrap">
                <a href="{{ route('warga.beranda') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold transition">
                    <i data-lucide="home" class="w-4 h-4"></i> Kembali ke Beranda
                </a>
                <a href="{{ route('warga.cek-status.form') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 text-sm font-semibold transition">
                    <i data-lucide="search" class="w-4 h-4"></i> Lacak Usulan Lama
                </a>
            </div>
        </div>
    </div>

</x-layouts.app>