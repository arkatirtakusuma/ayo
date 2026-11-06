<x-layouts.publik title="Konfirmasi Usulan — AYO">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Konfirmasi Detail Usulan</h1>
            <p class="text-sm text-slate-500">Lengkapi data kuantitas dan kontak agar usulan dapat diverifikasi.</p>
        </div>

        <form action="{{ route('warga.usulan.simpan') }}" method="POST" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
            @csrf
            
            <!-- Ringkasan Usulan -->
            <div class="bg-slate-50 dark:bg-white/5 rounded-xl p-4 border border-slate-100 dark:border-white/5 mb-6">
                <div class="text-xs text-slate-500 mb-1">Item Kamus Terpilih:</div>
                <div class="text-sm font-bold text-primary-600 dark:text-primary-400">{{ session('usulan_baru.nama_item') ?? 'Item Kamus' }}</div>
                <div class="text-xs text-slate-500 mt-2 line-clamp-2 italic">"{{ session('usulan_baru.permasalahan') ?? 'Permasalahan...' }}"</div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Volume / Kuantitas <span class="text-red-500">*</span></label>
                    <div class="flex gap-2">
                        <input type="number" name="volume_nilai" required placeholder="Contoh: 100" class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                        <input type="text" name="volume_satuan" required placeholder="Satuan (m2, meter)" class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Kontak Person <span class="text-red-500">*</span></label>
                    <input type="text" name="contact_person" value="{{ auth()->user()->name }}" required class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Nomor HP Aktif <span class="text-red-500">*</span></label>
                    <input type="text" name="contact_hp" value="{{ auth()->user()->no_hp }}" required class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Lokasi Detail (Teks)</label>
                    <input type="text" name="lokasi_pekerjaan_teks" placeholder="Contoh: Depan Masjid RT 05" class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-4 py-2.5">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 dark:border-white/10 flex justify-between items-center">
                <a href="{{ route('warga.usulan.input') }}" class="text-sm font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300">← Kembali</a>
                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 px-8 rounded-xl shadow-md transition">
                    Simpan & Kirim Usulan
                </button>
            </div>
        </form>
    </div>
</x-layouts.publik>