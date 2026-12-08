<x-layouts.operator title="Edit SKPD — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="skpd">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Edit SKPD</h1>
        <p class="text-sm text-slate-500">Ubah data untuk {{ $skpd->nama }}</p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 max-w-xl">
        <form method="POST" action="{{ route('operator.bappeda.skpd.update', $skpd->id) }}" class="space-y-4">
            @csrf
            @method('PUT')
            
            <div>
                <label class="block text-xs font-medium mb-1">Singkatan</label>
                <input type="text" name="singkatan" value="{{ $skpd->singkatan }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">Nama Lengkap SKPD</label>
                <input type="text" name="nama" value="{{ $skpd->nama }}" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
            </div>

            <div class="flex gap-2 justify-end mt-6">
                <a href="{{ route('operator.bappeda.skpd.index') }}" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg transition">Batal</a>
                <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-layouts.operator>