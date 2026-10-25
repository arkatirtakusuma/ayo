<x-layouts.operator title="Detail Usulan — AYO" active-menu="antrean">
    <div class="mb-6">
        <a href="{{ route('operator.kelurahan.antrean') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 mb-3">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Antrean
        </a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
            {{ $usulan->kode_ayo }}
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Detail usulan · {{ $usulan->created_at->format('d M Y, H:i') }}</p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 mb-4">
        <h2 class="text-sm font-semibold text-slate-900 dark:text-white mb-3">Permasalahan</h2>
        <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">{{ $usulan->permasalahan }}</p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 mb-4">
        <h2 class="text-sm font-semibold text-slate-900 dark:text-white mb-3">Informasi</h2>
        <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-slate-500 dark:text-slate-400 text-xs mb-1">Status</dt>
                <dd class="text-slate-900 dark:text-white">{{ $usulan->status->label() }}</dd>
            </div>
            <div>
                <dt class="text-slate-500 dark:text-slate-400 text-xs mb-1">Lokasi Pekerjaan</dt>
                <dd class="text-slate-900 dark:text-white">{{ $usulan->lokasi_pekerjaan_teks ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-slate-500 dark:text-slate-400 text-xs mb-1">Wilayah</dt>
                <dd class="text-slate-900 dark:text-white">{{ $usulan->wilayah?->nama ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-slate-500 dark:text-slate-400 text-xs mb-1">Pelapor</dt>
                <dd class="text-slate-900 dark:text-white">{{ $usulan->warga?->name ?? 'Anonim' }}</dd>
            </div>
        </dl>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 text-center">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            Verifikasi & putuskan kewenangan akan diimplementasi di iterasi berikutnya.
        </p>
    </div>
</x-layouts.operator>