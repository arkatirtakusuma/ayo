<x-layouts.operator title="Semua Usulan — AYO" active-menu="semua">
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('operator.kelurahan.cetak-form1') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
            <i data-lucide="file-text" class="w-4 h-4"></i> Cetak Form 1
        </a>
        <a href="{{ route('operator.kelurahan.cetak-form2') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
            <i data-lucide="printer" class="w-4 h-4"></i> Cetak Form 2
        </a>
    </div>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Semua Usulan</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Riwayat lengkap usulan di kelurahan Anda.</p>
    </div>
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center">
        <p class="text-slate-500 dark:text-slate-400">Fitur ini sedang dikembangkan.</p>
    </div>
</x-layouts.operator>