<x-layouts.operator title="Detail Kamus — AYO" active-menu="kamus">
    <div class="mb-6">
        <a href="{{ route('operator.bappeda.kamus.index') }}" class="text-sm text-primary-600 hover:underline mb-2 inline-block">&larr; Kembali ke Kamus</a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ $item->nama_item }}</h1>
        <p class="text-sm text-slate-500">Kode: {{ $item->kode_ayo }}</p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 space-y-4">
        <div>
            <h3 class="text-xs font-bold uppercase text-slate-500">Kategori</h3>
            <p class="text-sm text-slate-900 dark:text-white">{{ $item->kategori?->nama_kategori }}</p>
        </div>
        <div>
            <h3 class="text-xs font-bold uppercase text-slate-500">Definisi Operasional</h3>
            <p class="text-sm text-slate-900 dark:text-white">{{ $item->definisi_operasional ?? '-' }}</p>
        </div>
        <div>
            <h3 class="text-xs font-bold uppercase text-slate-500">Syarat & Ketentuan</h3>
            <p class="text-sm text-slate-900 dark:text-white">{{ $item->syarat_ketentuan ?? '-' }}</p>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <h3 class="text-xs font-bold uppercase text-slate-500">Harga Satuan</h3>
                <p class="text-sm text-slate-900 dark:text-white">Rp {{ number_format($item->harga_satuan_min, 0, ',', '.') }} - {{ number_format($item->harga_satuan_max, 0, ',', '.') }} / {{ $item->satuan }}</p>
            </div>
            <div>
                <h3 class="text-xs font-bold uppercase text-slate-500">Kewenangan</h3>
                <p class="text-sm text-slate-900 dark:text-white">{{ $item->kriteria->first()?->kewenangan_hasil?->value ?? '-' }}</p>
            </div>
        </div>
    </div>
</x-layouts.operator>