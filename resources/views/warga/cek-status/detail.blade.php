<x-layouts.app title="Detail Usulan — AYO" activeMenu="lacak">
    <div class="max-w-7xl mx-auto space-y-6">
        
        {{-- Header / Back Button --}}
        <div class="mb-6 flex items-center gap-4">
            {{-- FIX: Tombol Back diarahkan ke Beranda Warga --}}
            <a href="{{ route('warga.beranda') }}" class="w-10 h-10 flex items-center justify-center rounded-full bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-white/10 transition text-slate-600 dark:text-slate-400">
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">Detail Usulan</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Pantau perkembangan aspirasi Anda secara berkala.</p>
            </div>
        </div>

        {{-- Alert Sukses / Error --}}
        @if (session('sukses'))
            <div class="mb-6 p-4 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 rounded-xl text-sm text-emerald-800 dark:text-emerald-400 flex items-start gap-3">
                <i data-lucide="check-circle-2" class="w-5 h-5 flex-shrink-0"></i>
                <div>{{ session('sukses') }}</div>
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-xl text-sm text-red-800 dark:text-red-400 flex items-start gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                <div>
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            {{-- ========================================== --}}
            {{-- KOLOM KIRI (Utama - Lebar 2/3)            --}}
            {{-- ========================================== --}}
            <div class="lg:col-span-2 space-y-6">
                
                {{-- 1. Card Info Usulan --}}
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-sm border border-slate-200 dark:border-white/5 p-6 relative overflow-hidden">
                    {{-- Dekorasi Background --}}
                    <div class="absolute top-0 right-0 w-32 h-32 bg-primary-500/5 rounded-full blur-2xl -mr-10 -mt-10 pointer-events-none"></div>

                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-4 relative z-10">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Kode Usulan</p>
                            <p class="text-2xl font-mono font-extrabold text-slate-900 dark:text-white">{{ $usulan->kode_ayo }}</p>
                        </div>
                        
                        {{-- Badge Status --}}
                        @php
                            $statusColor = match(true) {
                                in_array($usulan->status->value, ['USULAN_BARU', 'DIVERIFIKASI']) => 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400 border-blue-200 dark:border-blue-500/30',
                                $usulan->status->value === 'DIKEMBALIKAN_KE_WARGA' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400 border-amber-200 dark:border-amber-500/30',
                                in_array($usulan->status->value, ['SELESAI', 'MASUK_REKAP_KOTA']) => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/30',
                                in_array($usulan->status->value, ['DITOLAK_SKPD', 'DITOLAK_KELURAHAN', 'DITOLAK_KECAMATAN']) => 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400 border-red-200 dark:border-red-500/30',
                                default => 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300 border-slate-200 dark:border-white/10'
                            };
                        @endphp
                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold border {{ $statusColor }}">
                            {{ $usulan->status->label() }}
                        </span>
                    </div>

                    <div class="bg-slate-50 dark:bg-white/5 rounded-xl p-4 mb-5 border border-slate-100 dark:border-white/5">
                        <p class="text-sm text-slate-700 dark:text-slate-300 italic">"{{ $usulan->permasalahan }}"</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="block text-xs text-slate-500 mb-1">Lokasi</span>
                            <span class="font-medium text-slate-900 dark:text-white flex items-center gap-1.5">
                                <i data-lucide="map-pin" class="w-4 h-4 text-slate-400"></i> {{ $usulan->lokasi_pekerjaan_teks ?? '—' }}
                            </span>
                        </div>
                        <div>
                            <span class="block text-xs text-slate-500 mb-1">Wilayah</span>
                            <span class="font-medium text-slate-900 dark:text-white flex items-center gap-1.5">
                                <i data-lucide="building" class="w-4 h-4 text-slate-400"></i> {{ $usulan->wilayah?->nama ?? '—' }}
                            </span>
                        </div>
                        <div>
                            <span class="block text-xs text-slate-500 mb-1">Tanggal Usulan</span>
                            <span class="font-medium text-slate-900 dark:text-white flex items-center gap-1.5">
                                <i data-lucide="calendar" class="w-4 h-4 text-slate-400"></i> {{ $usulan->created_at->format('d M Y, H:i') }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- 2. Card Tanya Progres (Dipindahkan ke Kiri) --}}
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-sm border border-slate-200 dark:border-white/5 p-6">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                        <i data-lucide="message-circle" class="w-4 h-4 text-primary-500"></i> Tanya Progres
                    </h3>

                    {{-- List Pertanyaan --}}
                    @if ($pertanyaan->isNotEmpty())
                        <div class="mb-5 space-y-3">
                            @foreach ($pertanyaan as $p)
                                <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-4 border border-slate-100 dark:border-white/5">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <p class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                            {{ $p->nama_penanya ?? 'Warga' }}
                                        </p>
                                        <p class="text-[10px] text-slate-500">
                                            {{ $p->diajukan_pada->format('d M Y, H:i') }}
                                        </p>
                                    </div>
                                    <p class="text-sm text-slate-800 dark:text-slate-200">{{ $p->pertanyaan }}</p>
                                    
                                    @if ($p->jawaban)
                                        <div class="mt-3 pl-3 border-l-2 border-primary-300 dark:border-primary-500/50 bg-primary-50/50 dark:bg-primary-500/5 py-1.5 pr-2 rounded-r-lg">
                                            <p class="text-[10px] text-primary-600 dark:text-primary-400 mb-1 font-bold">
                                                Petugas ({{ $p->dijawab_pada?->format('d M Y') }})
                                            </p>
                                            <p class="text-sm text-slate-700 dark:text-slate-300">{{ $p->jawaban }}</p>
                                        </div>
                                    @else
                                        <p class="text-xs text-slate-400 mt-2 italic">Menunggu jawaban petugas...</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                     
                    {{-- Form Tanya --}}
                    @auth
                        @if($periodeBuka)
                            <form method="POST" action="{{ route('cek-status.tanya', $usulan->kode_ayo) }}" class="space-y-4 pt-4 border-t border-slate-100 dark:border-white/5">
                                @csrf
                                {{-- ... isi form (textarea, button) yang lama tetap sama ... --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Pertanyaan / Konsultasi <span class="text-red-500">*</span></label>
                                    <textarea name="pertanyaan" rows="4" required minlength="5"
                                              placeholder="Tanyakan apa saja terkait usulan ini..."
                                              class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-white/5 text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">{{ old('pertanyaan') }}</textarea>
                                </div>
                                <div class="flex items-center justify-between">
                                    <p class="text-[10px] text-slate-400">Diskusikan progres usulan Anda secara bebas.</p>
                                    <button type="submit" class="rounded-xl bg-slate-900 dark:bg-primary-600 hover:bg-slate-800 dark:hover:bg-primary-700 text-white font-bold px-6 py-2.5 text-sm transition shadow-sm">
                                        Kirim Pertanyaan
                                    </button>
                                </div>
                            </form>
                        @else
                            {{-- Tampilan jika periode sudah ditutup --}}
                            <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                                <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl p-5 text-center">
                                    <div class="w-12 h-12 rounded-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center mx-auto mb-3">
                                        <i data-lucide="lock" class="w-6 h-6 text-slate-500"></i>
                                    </div>
                                    <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-1">Masa Konsultasi Ditutup</h4>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        Periode perencanaan untuk tahun siklus {{ $usulan->tahun_siklus }} telah berakhir. Anda tidak dapat mengirim pertanyaan baru.
                                    </p>
                                </div>
                            </div>
                        @endif
                    @endauth
                </div>

            </div>

            {{-- ========================================== --}}
            {{-- KOLOM KANAN (Sidebar - Lebar 1/3)         --}}
            {{-- ========================================== --}}
            <div class="space-y-6">
                
                {{-- 1. Card Progres Usulan (Dipindah ke Kanan Atas) --}}
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-sm border border-slate-200 dark:border-white/5 p-6">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-5">Progres Usulan</h3>

                    @php
                        $tahapSekarang = $usulan->status->tahap();
                        $final = $usulan->status->adalahFinal();
                        $tahapan = [
                            1 => 'Diterima Sistem',
                            2 => 'Diverifikasi Kelurahan',
                            3 => 'Diteruskan ke Kecamatan/SKPD',
                            4 => 'Ditanggapi',
                            5 => 'Selesai / Masuk Rekap',
                        ];
                    @endphp

                    <div class="relative border-l-2 border-slate-100 dark:border-white/10 ml-3 space-y-6 pb-2">
                        @foreach ($tahapan as $num => $label)
                            @php
                                $selesai = $tahapSekarang > $num || ($tahapSekarang === $num && $num === 5);
                                $aktif = $tahapSekarang === $num && $num !== 5;
                            @endphp
                            <div class="relative pl-6">
                                <div class="absolute -left-[17px] top-0.5 w-8 h-8 rounded-full border-4 border-white dark:border-[#16171C] flex items-center justify-center
                                    @if ($selesai) bg-emerald-500 text-white
                                    @elseif ($aktif) bg-blue-500 text-white ring-4 ring-blue-100 dark:ring-blue-500/20
                                    @else bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-slate-400 @endif">
                                    
                                    @if ($selesai)
                                        <i data-lucide="check" class="w-4 h-4"></i>
                                    @else
                                        <span class="text-xs font-bold">{{ $num }}</span>
                                    @endif
                                </div>
                                
                                <div>
                                    <p class="text-sm font-bold @if ($selesai || $aktif) text-slate-900 dark:text-white @else text-slate-400 dark:text-slate-600 @endif">
                                        {{ $label }}
                                    </p>
                                    @if ($aktif)
                                        <p class="text-[10px] text-blue-600 dark:text-blue-400 mt-1 font-bold bg-blue-50 dark:bg-blue-500/10 inline-block px-2 py-0.5 rounded-md">
                                            Sedang berlangsung
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($tahapSekarang === 0)
                        <div class="mt-5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 p-4 text-xs text-amber-800 dark:text-amber-400 flex items-start gap-2">
                            <i data-lucide="alert-triangle" class="w-4 h-4 flex-shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Status Khusus:</strong> Usulan ini berada dalam status <em>{{ $usulan->status->label() }}</em>.
                                @if($usulan->status->value === 'DIKEMBALIKAN_KE_WARGA')
                                    Mohon periksa catatan perbaikan pada Riwayat di bawah.
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($sisaWaktu['ada_deadline'] && ! $final)
                        <div class="mt-5 pt-4 border-t border-slate-100 dark:border-white/5 flex items-center justify-between">
                            <span class="text-[11px] text-slate-500">Batas waktu tahap:</span>
                            <span class="text-[10px] font-bold px-2 py-1 rounded bg-slate-100 dark:bg-white/10 {{ $sisaWaktu['lewat'] ? 'text-red-600' : 'text-slate-700 dark:text-slate-300' }}">
                                {{ $sisaWaktu['label'] }}
                            </span>
                        </div>
                    @endif
                </div>

                {{-- 2. Card Riwayat Aktivitas (Dipindah ke Kanan Bawah) --}}
                @if ($riwayat->isNotEmpty())
                    <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-sm border border-slate-200 dark:border-white/5 p-6">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Riwayat Aktivitas</h3>
                        <div class="space-y-4">
                            @foreach ($riwayat as $r)
                                <div class="flex gap-3">
                                    <div class="flex-shrink-0 mt-1">
                                        <div class="w-2.5 h-2.5 rounded-full bg-primary-500 ring-4 ring-primary-50 dark:ring-primary-500/10"></div>
                                    </div>
                                    <div class="flex-1 pb-3 border-b border-slate-100 dark:border-white/5 last:border-0 last:pb-0">
                                        <div class="flex items-start justify-between gap-2 flex-wrap">
                                            <p class="text-xs font-bold text-slate-900 dark:text-white">
                                                {{ \App\Enums\StatusUsulan::from($r->status_baru)->label() }}
                                            </p>
                                            <p class="text-[9px] text-slate-400 font-medium whitespace-nowrap">{{ $r->waktu->format('d/m/y H:i') }}</p>
                                        </div>
                                        
                                        {{-- KOTAK CATATAN --}}
                                        @if ($r->catatan)
                                            <div class="mt-2 text-[11px] bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 text-amber-800 dark:text-amber-300 p-2.5 rounded-lg flex items-start gap-2">
                                                <i data-lucide="message-square" class="w-3.5 h-3.5 mt-0.5 flex-shrink-0"></i>
                                                <div class="leading-relaxed">
                                                    {{ $r->catatan }}
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Actions --}}
                <div class="space-y-2">
                    @if(in_array($usulan->status->value, ['USULAN_BARU', 'DIKEMBALIKAN_KE_WARGA']))
                        {{-- Tombol Edit --}}
                        <a href="{{ route('warga.usulan.edit', $usulan->id) }}" class="block w-full rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 text-center transition shadow-md shadow-primary-600/20">
                            Edit Usulan Ini
                        </a>
                        
                        {{-- Tombol Hapus --}}
                        <form method="POST" action="{{ route('warga.usulan.destroy', $usulan->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus usulan ini secara permanen? Tindakan ini tidak dapat dibatalkan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full rounded-xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-500/20 border border-red-200 dark:border-red-500/30 font-bold py-3 text-center transition">
                                Hapus Usulan
                            </button>
                        </form>
                    @else
                        <a href="{{ route('warga.usulan.input') }}" class="block w-full rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 text-center transition shadow-md shadow-primary-600/20">
                            Buat Usulan Baru
                        </a>
                    @endif
                </div>

            </div>
        </div>
    </div>
</x-layouts.app>