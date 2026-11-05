<x-layouts.publik title="Detail Usulan — AYO">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        
        <!-- Tombol Kembali & Judul -->
        <div class="mb-6">
            <a href="{{ route('cek-status.form') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary-600 dark:text-slate-400 dark:hover:text-primary-400 transition mb-4">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Lacak Status
            </a>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">Detail Usulan</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">Pantau perkembangan aspirasi Anda secara berkala.</p>
        </div>

        <!-- Grid Layout: Kiri (Konten) & Kanan (Timeline) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- KOLOM KIRI (2/3) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Kartu Utama Usulan -->
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                    
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Kode Usulan</div>
                            <div class="text-xl sm:text-2xl font-mono font-extrabold text-slate-900 dark:text-white">{{ $usulan->kode_ayo }}</div>
                        </div>
                        <div>
                            @php
                                $statusColor = 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300';
                                if (in_array($usulan->status->value ?? $usulan->status, ['SELESAI', 'MASUK_REKAP_KOTA'])) $statusColor = 'bg-green-100 text-green-800 dark:bg-green-500/20 dark:text-green-400';
                                if (in_array($usulan->status->value ?? $usulan->status, ['USULAN_BARU', 'DIVERIFIKASI'])) $statusColor = 'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-400';
                                if (in_array($usulan->status->value ?? $usulan->status, ['DITOLAK_SKPD', 'DIKEMBALIKAN_KE_WARGA'])) $statusColor = 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400';
                            @endphp
                            <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-bold {{ $statusColor }}">
                                {{ str_replace('_', ' ', $usulan->status->value ?? $usulan->status) }}
                            </span>
                        </div>
                    </div>

                    <!-- Kotak Permasalahan -->
                    <div class="bg-slate-50 dark:bg-white/5 border border-slate-100 dark:border-white/5 rounded-xl p-5 mb-6">
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">Usulan / Permasalahan:</div>
                        <p class="text-sm text-slate-800 dark:text-slate-200 italic leading-relaxed">
                            "{{ $usulan->permasalahan }}"
                        </p>
                    </div>

                    <!-- Info Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mb-1 flex items-center gap-1.5">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> Wilayah
                            </div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $usulan->wilayah->nama ?? '-' }}, {{ $usulan->wilayah->induk->nama ?? '-' }}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mb-1 flex items-center gap-1.5">
                                <i data-lucide="calendar" class="w-3.5 h-3.5"></i> Tanggal Usulan
                            </div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-white">
                                {{ \Carbon\Carbon::parse($usulan->created_at)->translatedFormat('d F Y, H:i') }} WIB
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kartu Tanya Progres (Konsultasi) -->
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                        <i data-lucide="message-circle" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i> Tanya Progres
                    </h3>
                    
                    <!-- Form Tanya (Jika Periode Buka) -->
                    @if($periodeBuka ?? true)
                        <form action="{{ route('cek-status.tanya', $usulan->kode_ayo) }}" method="POST" class="mb-6">
                            @csrf
                            <textarea name="pertanyaan" rows="3" required placeholder="Tuliskan pertanyaan Anda terkait usulan ini..."
                                      class="w-full rounded-xl border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm p-3 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none mb-3"></textarea>
                            <button type="submit" class="bg-slate-900 hover:bg-black dark:bg-primary-600 dark:hover:bg-primary-700 text-white px-5 py-2 rounded-lg text-sm font-semibold transition">
                                Kirim Pertanyaan
                            </button>
                        </form>
                    @else
                        <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-xl p-4 mb-6">
                            <p class="text-xs text-amber-700 dark:text-amber-400">Periode konsultasi untuk usulan ini sudah ditutup.</p>
                        </div>
                    @endif

                    <!-- List Pertanyaan -->
                    <div class="space-y-4">
                        @forelse($usulan->pertanyaanProgres ?? [] as $tanya)
                            <div class="border-l-2 border-primary-500 pl-4">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $tanya->nama_penanya ?? 'Warga' }}</span>
                                    <span class="text-[10px] text-slate-500">{{ \Carbon\Carbon::parse($tanya->diajukan_pada)->diffForHumans() }}</span>
                                </div>
                                <p class="text-sm text-slate-600 dark:text-slate-400 mb-2">{{ $tanya->pertanyaan }}</p>
                                
                                @if($tanya->jawaban)
                                    <div class="bg-slate-50 dark:bg-white/5 rounded-lg p-3 mt-2">
                                        <div class="text-[10px] font-bold text-primary-600 dark:text-primary-400 mb-1">Balasan Operator:</div>
                                        <p class="text-sm text-slate-700 dark:text-slate-300">{{ $tanya->jawaban }}</p>
                                    </div>
                                @else
                                    <span class="text-[10px] text-slate-400 italic">Menunggu jawaban...</span>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-slate-500 text-center py-4">Belum ada pertanyaan.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN (1/3) -->
            <div class="space-y-6">
                <!-- Kartu Progress Timeline -->
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm sticky top-24">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-6">Progres Usulan</h3>
                    
                    <div class="relative border-l border-slate-200 dark:border-white/10 ml-3 space-y-8 pb-4">
                        
                        <!-- Step 1: Diterima -->
                        <div class="relative pl-6">
                            <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full bg-primary-600 border-4 border-white dark:border-[#16171C] flex items-center justify-center text-white text-xs font-bold">1</div>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white">Diterima Sistem</h4>
                            <p class="text-xs text-slate-500 mt-1">Usulan berhasil masuk ke sistem.</p>
                        </div>

                        <!-- Step 2: Verifikasi Kelurahan -->
                        <div class="relative pl-6">
                            @php $step2 = in_array($usulan->status->value ?? $usulan->status, ['DIVERIFIKASI', 'DITERUSKAN_KE_KECAMATAN', 'DITERUSKAN_KE_SKPD', 'DITINDAKLANJUTI', 'DITANGGAPI_BELUM_TINDAK', 'SELESAI', 'MASUK_REKAP_KOTA']); @endphp
                            <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full {{ $step2 ? 'bg-primary-600 text-white border-primary-600' : 'bg-slate-100 dark:bg-white/5 text-slate-400 border-slate-200 dark:border-white/10' }} border-4 border-white dark:border-[#16171C] flex items-center justify-center text-xs font-bold">2</div>
                            <h4 class="text-sm font-bold {{ $step2 ? 'text-slate-900 dark:text-white' : 'text-slate-400' }}">Diverifikasi {{ label_kelurahan() }}</h4>
                        </div>

                        <!-- Step 3: Diteruskan -->
                        <div class="relative pl-6">
                            @php $step3 = in_array($usulan->status->value ?? $usulan->status, ['DITERUSKAN_KE_SKPD', 'DITINDAKLANJUTI', 'DITANGGAPI_BELUM_TINDAK', 'SELESAI', 'MASUK_REKAP_KOTA']); @endphp
                            <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full {{ $step3 ? 'bg-primary-600 text-white border-primary-600' : 'bg-slate-100 dark:bg-white/5 text-slate-400 border-slate-200 dark:border-white/10' }} border-4 border-white dark:border-[#16171C] flex items-center justify-center text-xs font-bold">3</div>
                            <h4 class="text-sm font-bold {{ $step3 ? 'text-slate-900 dark:text-white' : 'text-slate-400' }}">Diteruskan ke {{ label_wilayah() }}/SKPD</h4>
                        </div>

                        <!-- Step 4: Ditanggapi -->
                        <div class="relative pl-6">
                            @php $step4 = in_array($usulan->status->value ?? $usulan->status, ['DITINDAKLANJUTI', 'DITANGGAPI_BELUM_TINDAK', 'SELESAI', 'MASUK_REKAP_KOTA']); @endphp
                            <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full {{ $step4 ? 'bg-primary-600 text-white border-primary-600' : 'bg-slate-100 dark:bg-white/5 text-slate-400 border-slate-200 dark:border-white/10' }} border-4 border-white dark:border-[#16171C] flex items-center justify-center text-xs font-bold">4</div>
                            <h4 class="text-sm font-bold {{ $step4 ? 'text-slate-900 dark:text-white' : 'text-slate-400' }}>Ditanggapi</h4>
                        </div>

                        <!-- Step 5: Selesai -->
                        <div class="relative pl-6">
                            @php $step5 = in_array($usulan->status->value ?? $usulan->status, ['SELESAI', 'MASUK_REKAP_KOTA']); @endphp
                            <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full {{ $step5 ? 'bg-green-500 text-white border-green-500' : 'bg-slate-100 dark:bg-white/5 text-slate-400 border-slate-200 dark:border-white/10' }} border-4 border-white dark:border-[#16171C] flex items-center justify-center text-xs font-bold">5</div>
                            <h4 class="text-sm font-bold {{ $step5 ? 'text-green-600 dark:text-green-400' : 'text-slate-400' }}">Selesai / Masuk Rekap</h4>
                        </div>

                    </div>

                    <!-- Tombol Edit (Hanya muncul jika status masih baru/dikembalikan dan user adalah pemilik) -->
                    @auth
                        @if(in_array($usulan->status->value ?? $usulan->status, ['USULAN_BARU', 'DIKEMBALIKAN_KE_WARGA']) && auth()->id() === $usulan->id_warga)
                            <div class="mt-8 pt-6 border-t border-slate-200 dark:border-white/10">
                                <a href="{{ route('warga.usulan.edit', $usulan->id) }}" class="w-full flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 rounded-xl transition shadow-sm">
                                    <i data-lucide="edit-3" class="w-4 h-4"></i> Edit Usulan Ini
                                </a>
                            </div>
                        @endif
                    @endauth
                </div>
            </div>

        </div>
    </div>
</x-layouts.publik>