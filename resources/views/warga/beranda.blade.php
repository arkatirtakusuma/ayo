<x-layouts.app title="Beranda Warga — AYO">
    <div class="max-w-6xl mx-auto">
        
        {{-- Header --}}
        <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Halo, {{ explode(' ', $user->name)[0] }}! 👋</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">Selamat datang di portal aspirasi warga {{ label_kelurahan() }} {{ $user->wilayah?->nama }}.</p>
            </div>
        </div>

        {{-- Card Statistik Usulan & Anggaran (Form 2) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            {{-- Usulan Saya --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center">
                        <i data-lucide="user-check" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                    </div>
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Usulan Saya</div>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $stats['usulan_warga'] }}</div>
                <div class="text-xs text-slate-500 mt-1">Total usulan yang Anda buat</div>
            </div>

            {{-- Usulan Kelurahan --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center">
                        <i data-lucide="building" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ label_kelurahan() }} (Form 2)</div>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ number_format($stats['usulan_kelurahan'], 0, ',', '.') }}</div>
                <div class="text-xs text-emerald-600 font-medium mt-1">Rp {{ number_format($stats['anggaran_kelurahan'], 0, ',', '.') }}</div>
            </div>

            {{-- Usulan Kecamatan --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center">
                        <i data-lucide="landmark" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                    </div>
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ label_wilayah() }} (Form 2)</div>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ number_format($stats['usulan_kecamatan'], 0, ',', '.') }}</div>
                <div class="text-xs text-amber-600 font-medium mt-1">Rp {{ number_format($stats['anggaran_kecamatan'], 0, ',', '.') }}</div>
            </div>

            {{-- Action Card --}}
            <a href="{{ route('warga.usulan.input') }}" class="group relative overflow-hidden bg-primary-600 hover:bg-primary-700 rounded-2xl p-5 text-white transition shadow-lg shadow-primary-600/20 flex flex-col justify-center items-center text-center">
                <div class="w-12 h-12 rounded-full bg-white/20 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform">
                    <i data-lucide="plus" class="w-6 h-6"></i>
                </div>
                <h2 class="text-sm font-bold">Buat Usulan Baru</h2>
            </a>
        </div>

        {{-- Riwayat Usulan --}}
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white">Usulan Terakhir Anda</h3>
            <a href="{{ route('cek-status.form') }}" class="text-sm font-medium text-primary-600 hover:underline">Lacak Usulan Lain</a>
        </div>

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl overflow-hidden shadow-sm">
            <div class="divide-y divide-slate-100 dark:divide-white/5">
                @forelse($usulans as $u)
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                <span class="font-mono text-xs font-bold text-primary-700 bg-primary-50 dark:bg-primary-500/10 px-2 py-0.5 rounded">{{ $u->kode_ayo }}</span>
                                <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300">
                                    {{ str_replace('_', ' ', $u->status->value) }}
                                </span>
                                <span class="text-xs text-slate-400">{{ $u->created_at->diffForHumans() }}</span>
                            </div>
                            <h4 class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $u->permasalahan }}</h4>
                            <div class="flex items-center gap-3 mt-1 text-xs text-slate-500 dark:text-slate-400">
                                <span class="flex items-center gap-1"><i data-lucide="map-pin" class="w-3 h-3"></i> {{ $u->lokasi_pekerjaan_teks }}</span>
                                @if($u->volume_teks)
                                    <span class="flex items-center gap-1"><i data-lucide="layers" class="w-3 h-3"></i> {{ $u->volume_teks }}</span>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('cek-status.detail', $u->kode_ayo) }}" class="shrink-0 text-sm font-semibold text-slate-700 dark:text-slate-300 hover:text-primary-600 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 hover:border-primary-300 dark:hover:border-primary-500/30 px-4 py-2 rounded-lg transition text-center shadow-sm">
                            Detail
                        </a>
                    </div>
                @empty
                    <div class="text-center py-16">
                        <div class="w-16 h-16 rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Belum ada usulan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Anda belum pernah membuat usulan. Klik "Buat Usulan Baru" di atas.</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</x-layouts.app>