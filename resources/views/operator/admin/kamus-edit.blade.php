<x-layouts.operator title="Edit Kamus — AYO" active-menu="kamus">
    <div class="mb-6">
        <a href="{{ route('operator.bappeda.kamus.index') }}" class="text-sm text-primary-600 hover:underline mb-2 inline-block">&larr; Kembali</a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Edit Item Kamus</h1>
        <p class="text-sm text-slate-500">Kode: {{ $item->kode_ayo }}</p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 max-w-3xl">
        <form method="POST" action="{{ route('operator.bappeda.kamus.update', $item->id) }}" class="space-y-4">
            @csrf @method('PUT')
            
            <div>
                <label class="block text-xs font-medium mb-1">Nama Item</label>
                <input type="text" name="nama_item" value="{{ $item->nama_item }}" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Kategori</label>
                <select name="id_kategori_item" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" {{ $item->id_kategori_item == $kat->id ? 'selected' : '' }}>{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Definisi Operasional</label>
                <textarea name="definisi_operasional" rows="3" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">{{ $item->definisi_operasional }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Syarat & Ketentuan</label>
                <textarea name="syarat_ketentuan" rows="3" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">{{ $item->syarat_ketentuan }}</textarea>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium mb-1">Harga Min</label>
                    <input type="number" name="harga_satuan_min" value="{{ $item->harga_satuan_min }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Harga Max</label>
                    <input type="number" name="harga_satuan_max" value="{{ $item->harga_satuan_max }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium mb-1">Satuan</label>
                    <input type="text" name="satuan" value="{{ $item->satuan }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Kewenangan</label>
                    <select name="kewenangan" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        <option value="">Belum diatur</option>
                        <option value="KELURAHAN" {{ $item->kriteria->first()?->kewenangan_hasil?->value == 'KELURAHAN' ? 'selected' : '' }}>Kelurahan</option>
                        <option value="KECAMATAN" {{ $item->kriteria->first()?->kewenangan_hasil?->value == 'KECAMATAN' ? 'selected' : '' }}>Kecamatan</option>
                        <option value="SKPD" {{ $item->kriteria->first()?->kewenangan_hasil?->value == 'SKPD' ? 'selected' : '' }}>SKPD</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end pt-4">
                <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-layouts.operator>