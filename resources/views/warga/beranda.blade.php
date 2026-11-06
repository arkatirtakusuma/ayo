<x-layouts.publik title="Dashboard Warga — AYO">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        {{-- HERO SECTION --}}
        <div class="bg-gradient-to-r from-primary-600 to-indigo-600 rounded-3xl p-6 sm:p-10 text-white shadow-xl relative overflow-hidden mb-8">
            <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-white/10 blur-2xl"></div>
            
            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex-1">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 backdrop-blur-sm text-[11px] font-bold mb-4">
                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i> Tahun Siklus {{ tahun_siklus_aktif() }}
                    </div>
                    <h1 class="text-2xl sm:text-4xl font-extrabold mb-2">Selamat datang, {{ auth()->user()->name }}!</h1>
                    <p class="text-primary-100 max-w-xl text-sm leading-relaxed">
                        Selamat datang di portal aspirasi warga <span class="font-bold">{{ label_kelurahan() }} {{ auth()->user()->wilayah->nama ?? '' }}. Sampaikan ide pembangunan dan pantau prosesnya hingga masuk ke Musrenbang.
                    </p>
                </div>
                <div class="shrink-0">
                    <a href="{{ route('warga.usulan.input') }}" class="inline-flex items-center justify-center w-full sm:w-auto gap-2 bg-white text-primary-700 hover:bg-slate-50 px-6 py-3 rounded-xl font-bold text-sm shadow-lg transition">
                        <i data-lucide="plus-circle" class="w-5 h-5"></i> Buat Usulan Baru
                    </a>
                </div>
            </div>
        </div>

        {{-- STATISTIK --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-600"><i data-lucide="file-text" class="w-4 h-4"></i></div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Usulan Saya</div>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $stats['total'] ?? 0 }}</div>
            </div>
            
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600"><i data-lucide="wallet" class="w-4 h-4"></i></div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Anggaran Saya</div>
                </div>
                <div class="text-2xl font-extrabold text-slate-900 dark:text-white">Rp {{ number_format($stats['anggaran'] ?? 0, 0, ',', '.') }}</div>
            </div>

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center text-amber-600"><i data-lucide="map-pin" class="w-4 h-4"></i></div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total di {{ label_kelurahan() }}</div>
                </div>
                <div class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ $statsKelurahan['total'] ?? 0 }} Usulan</div>
                <div class="text-[11px] text-emerald-600 font-semibold mt-1">Rp {{ number_format($statsKelurahan['anggaran'] ?? 0, 0, ',', '.') }}</div>
            </div>

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-500/10 flex items-center justify-center text-purple-600"><i data-lucide="building" class="w-4 h-4"></i></div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total di {{ label_wilayah() }}</div>
                </div>
                <div class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ $statsKecamatan['total'] ?? 0 }} Usulan</div>
                <div class="text-[11px] text-amber-600 font-semibold mt-1">Rp {{ number_format($statsKecamatan['anggaran'] ?? 0, 0, ',', '.') }}</div>
            </div>
        </div>

        {{-- RIWAYAT USULAN --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">Riwayat Usulan Anda</h2>
                <a href="{{ route('warga.usulan.input') }}" class="text-sm font-bold text-primary-600 hover:text-primary-700">Buat Baru →</a>
            </div>
            
            <div class="divide-y divide-slate-100 dark:divide-white/5">
                @forelse($usulanList ?? [] as $usulan)
                    <div class="p-4 sm:p-5 hover:bg-slate-50 dark:hover:bg-white/5 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-[10px] font-mono font-bold text-primary-600 bg-primary-50 dark:bg-primary-500/10 px-2 py-0.5 rounded">{{ $usulan->kode_ayo }}</span>
                                <span class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($usulan->created_at)->translatedFormat('d M Y') }}</span>
                            </div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $usulan->nama_item_snapshot }}</h3>
                            <p class="text-xs text-slate-500 mt-1 line-clamp-1">{{ $usulan->permasalahan }}</p>
                        </div>
                        
                        <div class="flex items-center gap-3 shrink-0">
                            @php
                                $statusColor = 'bg-slate-100 text-slate-700';
                                if (in_array($usulan->status->value ?? $usulan->status, ['SELESAI', 'MASUK_REKAP_KOTA'])) $statusColor = 'bg-green-100 text-green-700';
                                if (in_array($usulan->status->value ?? $usulan->status, ['USULAN_BARU', 'DIVERIFIKASI'])) $statusColor = 'bg-blue-100 text-blue-700';
                                if (in_array($usulan->status->value ?? $usulan->status, ['DITOLAK_SKPD', 'DIKEMBALIKAN_KE_WARGA'])) $statusColor = 'bg-red-100 text-red-700';
                            @endphp
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold {{ $statusColor }}">
                                {{ str_replace('_', ' ', $usulan->status->value ?? $usulan->status) }}
                            </span>
                            <a href="{{ route('cek-status.detail', $usulan->kode_ayo) }}" class="p-2 text-slate-400 hover:text-primary-600 transition"><i data-lucide="chevron-right" class="w-5 h-5"></i></a>
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center">
                        <i data-lucide="inbox" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Belum ada usulan</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.publik>