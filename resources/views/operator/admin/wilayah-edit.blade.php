<x-layouts.operator title="Edit Wilayah — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="wilayah">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Edit Wilayah</h1>
        <p class="text-sm text-slate-500">Ubah data untuk {{ $wilayah->nama }}</p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 max-w-xl">
        <form method="POST" action="{{ route('operator.bappeda.wilayah.update', $wilayah->id) }}" class="space-y-4">
            @csrf
            @method('PUT')
            
            <div>
                <label class="block text-xs font-medium mb-1">Level</label>
                <input type="text" value="{{ $wilayah->level }}" disabled class="w-full rounded-lg border-slate-200 bg-slate-100 dark:bg-white/5 text-sm px-3 py-2 cursor-not-allowed">
            </div>

            @if($wilayah->level === 'KELURAHAN')
            <div>
                <label class="block text-xs font-medium mb-1">Induk {{ label_wilayah() }}</label>
                <select name="id_induk" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2" data-searchable-select>
                    @foreach($kecamatan as $kec)
                        <option value="{{ $kec->id }}" {{ $wilayah->id_induk == $kec->id ? 'selected' : '' }}>{{ $kec->nama }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div>
                <label class="block text-xs font-medium mb-1">Nama Wilayah</label>
                <input type="text" name="nama" value="{{ $wilayah->nama }}" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
            </div>

            <div class="flex gap-2 justify-end mt-6">
                <a href="{{ route('operator.bappeda.wilayah.index') }}" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg transition">Batal</a>
                <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-layouts.operator>