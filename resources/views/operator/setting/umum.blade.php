<x-layouts.operator title="Pengaturan Umum — AYO" activeMenu="umum">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Pengaturan Umum</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Atur nama aplikasi, logo instansi, dan aksara daerah untuk keperluan cetak dokumen (Kop Surat).</p>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-6">{{ session('sukses') }}</x-alert>
    @endif

    <form action="{{ route('setting.umum.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        
        <div class="grid md:grid-cols-2 gap-6">
            {{-- Nama Aplikasi --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 md:col-span-2">
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Nama Aplikasi</label>
                <input type="text" name="nama_aplikasi" value="{{ old('nama_aplikasi', $pengaturan->nama_aplikasi) }}" required
                       class="w-full md:w-1/2 rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                <p class="text-xs text-slate-500 mt-1">Nama ini akan menggantikan tulisan "AYO" di sidebar dan judul halaman.</p>
            </div>

            {{-- Upload Logo Aplikasi --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Logo Aplikasi</label>
                <input type="file" name="logo_aplikasi" accept="image/png, image/jpeg" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                @if($pengaturan->logo_aplikasi_path)
                    <div class="mt-3 p-2 border border-slate-200 rounded-lg inline-block bg-slate-50">
                        <img src="{{ Storage::url($pengaturan->logo_aplikasi_path) }}" class="h-12 object-contain">
                    </div>
                @endif
            </div>

            {{-- Upload Logo Pemda --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Logo Pemda (Untuk Kop PDF)</label>
                <input type="file" name="logo_pemda" accept="image/png, image/jpeg" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                @if($pengaturan->logo_pemda_path)
                    <div class="mt-3 p-2 border border-slate-200 rounded-lg inline-block bg-slate-50">
                        <img src="{{ Storage::url($pengaturan->logo_pemda_path) }}" class="h-16 object-contain">
                    </div>
                @endif
            </div>

            {{-- Upload Aksara Jawa --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 md:col-span-2">
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Gambar Aksara Jawa / Daerah (Opsional)</label>
                <input type="file" name="aksara_jawa" accept="image/png, image/jpeg" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                <p class="text-xs text-slate-500 mt-1">Digunakan untuk melengkapi Kop Surat PDF (khusus wilayah DIY).</p>
                @if($pengaturan->aksara_jawa_path)
                    <div class="mt-3 p-2 border border-slate-200 rounded-lg inline-block bg-slate-50">
                        <img src="{{ Storage::url($pengaturan->aksara_jawa_path) }}" class="h-12 object-contain">
                    </div>
                @endif
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-bold py-2.5 px-8 rounded-xl shadow-lg shadow-primary-600/30 transition">
                Simpan Pengaturan
            </button>
        </div>
    </form>

    {{-- PANEL PEMELIHARAAN SISTEM --}}
    <div class="mt-8 pt-8 border-t border-slate-200 dark:border-white/10">
        <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-6 flex flex-col items-center text-center">
            <h3 class="text-sm font-bold text-amber-800 dark:text-amber-300 mb-2 flex items-center justify-center gap-2">
                <i data-lucide="wrench" class="w-4 h-4"></i> Alat Bantu Pemeliharaan
            </h3>
            <p class="text-xs text-amber-700 dark:text-amber-400 mb-4 max-w-2xl mx-auto">
                Terkadang proses import data atau input manual dapat menyebabkan kategori usulan tidak sinkron dengan kamus usulan. Gunakan tombol di bawah ini untuk menyapu dan memperbaiki seluruh data secara otomatis.
            </p>
            <form action="{{ route('setting.umum.sync-kategori') }}" method="POST" onsubmit="return confirm('Jalankan proses sinkronisasi? Proses ini mungkin memakan waktu beberapa detik.');">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-lg shadow-amber-600/30 transition">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i> Sinkronisasi Kategori Usulan
                </button>
            </form>
        </div>
    </div>
</x-layouts.operator>