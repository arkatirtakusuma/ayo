<x-layouts.operator title="Pengaturan Umum — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="umum">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Pengaturan Umum</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Atur nama aplikasi, logo instansi, dan aksara daerah untuk keperluan cetak dokumen (Kop Surat).</p>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-6">{{ session('sukses') }}</x-alert>
    @endif

    <form action="{{ route('setting.umum.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6" 
          x-data="umumManager()">
        @csrf
        
        <div class="grid md:grid-cols-2 gap-6">
            {{-- Card: Identitas Aplikasi --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 md:col-span-2">
                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Nama Aplikasi</label>
                        <input type="text" name="nama_aplikasi" value="{{ old('nama_aplikasi', $pengaturan->nama_aplikasi) }}" required
                            class="w-full h-11 rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        <p class="text-xs text-slate-500 mt-2">Nama ini akan menggantikan tulisan "AYO" di sidebar dan judul halaman.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Tagline Aplikasi</label>
                        <input type="text" name="tagline_aplikasi" value="{{ old('tagline_aplikasi', $pengaturan->tagline_aplikasi ?? 'Aspirasi Yang Otentik') }}" 
                               placeholder="Contoh: Aspirasi Yang Otentik"
                               class="w-full h-11 rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        <p class="text-xs text-slate-500 mt-2">Teks kecil di bawah nama aplikasi pada halaman login.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3 KOLOM SEJAJAR UNTUK LOGO --}}
        <div class="grid md:grid-cols-3 gap-6">
            
            {{-- 1. Logo Aplikasi --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 flex flex-col">
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Logo Aplikasi</label>
                <input type="file" name="logo_aplikasi" accept="image/png, image/jpeg" @change="previewAplikasi($event)" 
                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                
                <input type="hidden" name="hapus_logo_aplikasi" :value="deletedAplikasi ? 1 : 0">

                <div class="mt-4 flex-1">
                    <template x-if="previewUrlAplikasi">
                        <div class="relative inline-block">
                            <img :src="previewUrlAplikasi" class="h-16 object-contain border border-slate-200 rounded-lg p-1 bg-slate-50 dark:bg-black/20">
                            <button type="button" @click="removeAplikasi()" class="absolute -top-2 -right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-1 shadow-md transition">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                    </template>
                    <template x-if="!previewUrlAplikasi">
                        <div class="h-16 flex items-center justify-center border border-dashed border-slate-300 dark:border-slate-700 rounded-lg text-slate-400 text-xs">Belum ada logo</div>
                    </template>
                </div>
            </div>

            {{-- 2. Logo Pemda --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 flex flex-col">
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Logo Pemda (Kop PDF)</label>
                <input type="file" name="logo_pemda" accept="image/png, image/jpeg" @change="previewPemda($event)" 
                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                
                <input type="hidden" name="hapus_logo_pemda" :value="deletedPemda ? 1 : 0">

                <div class="mt-4 flex-1">
                    <template x-if="previewUrlPemda">
                        <div class="relative inline-block">
                            <img :src="previewUrlPemda" class="h-16 object-contain border border-slate-200 rounded-lg p-1 bg-slate-50 dark:bg-black/20">
                            <button type="button" @click="removePemda()" class="absolute -top-2 -right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-1 shadow-md transition">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                    </template>
                    <template x-if="!previewUrlPemda">
                        <div class="h-16 flex items-center justify-center border border-dashed border-slate-300 dark:border-slate-700 rounded-lg text-slate-400 text-xs">Belum ada logo</div>
                    </template>
                </div>
            </div>

            {{-- 3. Aksara Jawa --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 flex flex-col">
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Aksara Jawa</label>
                <input type="file" name="aksara_jawa" accept="image/png, image/jpeg" @change="previewAksara($event)" 
                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                
                <input type="hidden" name="hapus_aksara_jawa" :value="deletedAksara ? 1 : 0">

                <div class="mt-4 flex-1">
                    <template x-if="previewUrlAksara">
                        <div class="relative inline-block w-full">
                            <img :src="previewUrlAksara" class="h-16 w-full object-contain border border-slate-200 rounded-lg p-1 bg-slate-50 dark:bg-black/20">
                            <button type="button" @click="removeAksara()" class="absolute -top-2 -right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-1 shadow-md transition">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                    </template>
                    <template x-if="!previewUrlAksara">
                        <div class="h-16 flex items-center justify-center border border-dashed border-slate-300 dark:border-slate-700 rounded-lg text-slate-400 text-xs">Belum ada gambar</div>
                    </template>
                </div>
            </div>

        </div>

        <div class="flex justify-end mt-6">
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

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('umumManager', () => ({
                // State Logo Aplikasi
                previewUrlAplikasi: '{{ $pengaturan->logo_aplikasi_path ? Storage::url($pengaturan->logo_aplikasi_path) : '' }}',
                deletedAplikasi: false,
                previewAplikasi(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = (ev) => { this.previewUrlAplikasi = ev.target.result; this.deletedAplikasi = false; };
                        reader.readAsDataURL(file);
                    }
                },
                removeAplikasi() { this.previewUrlAplikasi = ''; this.deletedAplikasi = true; this.$el.querySelector('input[name="logo_aplikasi"]').value = ''; },

                // State Logo Pemda
                previewUrlPemda: '{{ $pengaturan->logo_pemda_path ? Storage::url($pengaturan->logo_pemda_path) : '' }}',
                deletedPemda: false,
                previewPemda(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = (ev) => { this.previewUrlPemda = ev.target.result; this.deletedPemda = false; };
                        reader.readAsDataURL(file);
                    }
                },
                removePemda() { this.previewUrlPemda = ''; this.deletedPemda = true; this.$el.querySelector('input[name="logo_pemda"]').value = ''; },

                // State Aksara Jawa
                previewUrlAksara: '{{ $pengaturan->aksara_jawa_path ? Storage::url($pengaturan->aksara_jawa_path) : '' }}',
                deletedAksara: false,
                previewAksara(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = (ev) => { this.previewUrlAksara = ev.target.result; this.deletedAksara = false; };
                        reader.readAsDataURL(file);
                    }
                },
                removeAksara() { this.previewUrlAksara = ''; this.deletedAksara = true; this.$el.querySelector('input[name="aksara_jawa"]').value = ''; }
            }));
        });
    </script>
    @endpush
</x-layouts.operator>