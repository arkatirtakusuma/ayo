<x-layouts.operator title="Pengaturan Siklus — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="setting">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Pengaturan Siklus Musrenbang TA <strong>{{ $tahunAktif }}</strong></h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Konfigurasi parameter untuk Tahun Siklus <strong>{{ $tahunAktif }}</strong>. Perubahan akan langsung diterapkan ke sistem.
        </p>
    </div>

    <form method="POST" action="{{ route('operator.bappeda.setting.update') }}" class="space-y-6">
        @csrf
        
        <div class="grid lg:grid-cols-2 gap-6">
            {{-- 1. Kop Surat & Pejabat --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 lg:col-span-2">
                <h2 class="text-sm font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400 mb-4 flex items-center gap-2">
                    <i data-lucide="file-text" class="w-4 h-4"></i> Kop Surat & Pejabat Penandatangan
                </h2>
                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama OPD (Bappeda)</label>
                        <input type="text" name="nama_opd" value="{{ old('nama_opd', $konfigurasi->nama_opd) }}" placeholder="Contoh: Badan Perencanaan Pembangunan Daerah" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tempat Penandatanganan</label>
                        <input type="text" name="tempat_ttd" value="{{ old('tempat_ttd', $konfigurasi->tempat_ttd ?? 'Yogyakarta') }}" placeholder="Contoh: Yogyakarta" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Alamat OPD & Kontak</label>
                        <textarea name="alamat_opd" rows="3" placeholder="Jalan Kenari 56, Yogyakarta...&#10;Telepon (0274) ...; Faximile (0274) ...&#10;Laman ...; Pos-el ..." class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">{{ old('alamat_opd', $konfigurasi->alamat_opd) }}</textarea>
                    </div>
                    <div class="md:col-span-2 border-t border-slate-100 dark:border-white/5 my-2"></div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Pejabat</label>
                        <input type="text" name="nama_pejabat" value="{{ old('nama_pejabat', $konfigurasi->nama_pejabat) }}" placeholder="Isikan nama pejabat penanda tangan..." class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">NIP Pejabat</label>
                        <input type="text" name="nip_pejabat" value="{{ old('nip_pejabat', $konfigurasi->nip_pejabat) }}" placeholder="Isikan NIP pejabat penanda tangan..." class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                </div>
            </div>
            
            {{-- 2. Jadwal Siklus --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h2 class="text-sm font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400 mb-4 flex items-center gap-2">
                    <i data-lucide="calendar" class="w-4 h-4"></i> Jadwal Siklus
                </h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mulai Input Warga</label>
                        <input type="date" name="window_mulai" value="{{ old('window_mulai', $konfigurasi->window_mulai->format('Y-m-d')) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Akhir Input Warga</label>
                        <input type="date" name="window_akhir" value="{{ old('window_akhir', $konfigurasi->window_akhir->format('Y-m-d')) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Cut-off Rekap {{ label_wilayah_induk() }}</label>
                        <input type="date" name="cut_off_rekap" value="{{ old('cut_off_rekap', $konfigurasi->cut_off_rekap->format('Y-m-d')) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tanggal Musrenbang {{ label_wilayah_induk() }}</label>
                        <input type="date" name="tanggal_musrenbang_kota" value="{{ old('tanggal_musrenbang_kota', $konfigurasi->tanggal_musrenbang_kota->format('Y-m-d')) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                </div>
            </div>

            {{-- 2. SLA (Batas Waktu) --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h2 class="text-sm font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400 mb-4 flex items-center gap-2">
                    <i data-lucide="clock" class="w-4 h-4"></i> SLA / Batas Waktu (Hari)
                </h2>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Verifikasi {{ label_kelurahan() }}</label>
                        <input type="number" name="sla_verifikasi_kelurahan" value="{{ old('sla_verifikasi_kelurahan', $konfigurasi->sla_verifikasi_kelurahan) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Terus ke {{ label_wilayah() }}</label>
                        <input type="number" name="sla_terus_kecamatan" value="{{ old('sla_terus_kecamatan', $konfigurasi->sla_terus_kecamatan) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Terus ke SKPD</label>
                        <input type="number" name="sla_terus_skpd" value="{{ old('sla_terus_skpd', $konfigurasi->sla_terus_skpd) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tanggapan SKPD</label>
                        <input type="number" name="sla_tanggapan_skpd" value="{{ old('sla_tanggapan_skpd', $konfigurasi->sla_tanggapan_skpd) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Verifikasi Bappeda</label>
                        <input type="number" name="sla_verifikasi_bappeda" value="{{ old('sla_verifikasi_bappeda', $konfigurasi->sla_verifikasi_bappeda) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Keputusan Bappeda</label>
                        <input type="number" name="sla_keputusan_bappeda" value="{{ old('sla_keputusan_bappeda', $konfigurasi->sla_keputusan_bappeda) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                </div>
            </div>

            {{-- 3. Perbaikan & Perpanjangan --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 lg:col-span-2">
                <h2 class="text-sm font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400 mb-4 flex items-center gap-2">
                    <i data-lucide="settings-2" class="w-4 h-4"></i> Batas Perbaikan & Perpanjangan
                </h2>
                <div class="grid md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Durasi Perpanjangan (Hari)</label>
                        <input type="number" name="durasi_perpanjangan" value="{{ old('durasi_perpanjangan', $konfigurasi->durasi_perpanjangan) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Maks. Perpanjangan (Kali)</label>
                        <input type="number" name="maks_perpanjangan" value="{{ old('maks_perpanjangan', $konfigurasi->maks_perpanjangan) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Durasi Perbaikan Bukti (Hari)</label>
                        <input type="number" name="durasi_perbaikan_bukti" value="{{ old('durasi_perbaikan_bukti', $konfigurasi->durasi_perbaikan_bukti) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Maks. Perbaikan Bukti (Kali)</label>
                        <input type="number" name="maks_perbaikan_bukti" value="{{ old('maks_perbaikan_bukti', $konfigurasi->maks_perbaikan_bukti) }}" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                </div>
            </div>

        </div>

        <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-white/5">
            <button type="submit" class="rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-8 py-2.5 transition shadow-sm">
                Simpan Pengaturan
            </button>
        </div>
    </form>

</x-layouts.operator>