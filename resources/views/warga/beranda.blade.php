<x-layouts.app title="Beranda Warga — AYO">
    <div class="max-w-4xl mx-auto px-4 py-8">
        
        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-900">Halo, {{ $user->name }}! 👋</h1>
            <p class="text-sm text-slate-500 mt-1">Selamat datang di portal aspirasi warga {{ label_kelurahan() }} {{ $user->wilayah?->nama }}.</p>
        </div>

        @if(session('sukses'))
            <x-alert type="success" class="mb-6">{{ session('sukses') }}</x-alert>
        @endif

        {{-- Action Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
            <a href="{{ route('warga.usulan.input') }}" class="group bg-primary-600 hover:bg-primary-700 rounded-2xl p-6 text-white transition shadow-lg shadow-primary-600/20">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                    </div>
                    <i data-lucide="arrow-right" class="w-5 h-5 opacity-50 group-hover:opacity-100 group-hover:translate-x-1 transition"></i>
                </div>
                <h2 class="text-lg font-bold mb-1">Buat Usulan Baru</h2>
                <p class="text-sm text-primary-100">Suarakan kebutuhan di lingkungan Anda. AI kami akan membantu.</p>
            </a>

            <a href="{{ route('cek-status.form') }}" class="group bg-white border border-slate-200 hover:border-primary-300 rounded-2xl p-6 transition shadow-sm hover:shadow-md">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-10 h-10 rounded-full bg-slate-100 group-hover:bg-primary-50 flex items-center justify-center text-slate-600 group-hover:text-primary-600 transition">
                        <i data-lucide="search" class="w-5 h-5"></i>
                    </div>
                    <i data-lucide="arrow-right" class="w-5 h-5 text-slate-300 group-hover:text-primary-500 group-hover:translate-x-1 transition"></i>
                </div>
                <h2 class="text-lg font-bold text-slate-900 mb-1">Lacak Usulan</h2>
                <p class="text-sm text-slate-500">Pantau progres usulan Anda menggunakan Kode AYO.</p>
            </a>
        </div>

        {{-- Statistik Singkat --}}
        <div class="grid grid-cols-3 gap-4 mb-8">
            <div class="bg-slate-50 rounded-xl p-4 text-center border border-slate-100">
                <div class="text-2xl font-bold text-slate-900">{{ $stats['total'] }}</div>
                <div class="text-xs text-slate-500 mt-1">Total Usulan</div>
            </div>
            <div class="bg-amber-50 rounded-xl p-4 text-center border border-amber-100">
                <div class="text-2xl font-bold text-amber-600">{{ $stats['proses'] }}</div>
                <div class="text-xs text-amber-700 mt-1">Sedang Diproses</div>
            </div>
            <div class="bg-emerald-50 rounded-xl p-4 text-center border border-emerald-100">
                <div class="text-2xl font-bold text-emerald-600">{{ $stats['selesai'] }}</div>
                <div class="text-xs text-emerald-700 mt-1">Selesai</div>
            </div>
        </div>

        {{-- Riwayat Usulan --}}
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Usulan Terakhir Anda</h3>
        </div>

        <div class="space-y-3">
            @forelse($usulans as $u)
                <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="font-mono text-xs font-bold text-primary-600 bg-primary-50 px-2 py-0.5 rounded">{{ $u->kode_ayo }}</span>
                            <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                {{ str_replace('_', ' ', $u->status->value) }}
                            </span>
                        </div>
                        <h4 class="text-sm font-semibold text-slate-900 line-clamp-1">{{ $u->permasalahan }}</h4>
                        <p class="text-xs text-slate-500 mt-1">{{ $u->lokasi_pekerjaan_teks }}</p>
                    </div>
                    <a href="{{ route('cek-status.detail', $u->kode_ayo) }}" class="shrink-0 text-sm font-semibold text-primary-600 hover:text-primary-700 bg-primary-50 hover:bg-primary-100 px-4 py-2 rounded-lg transition text-center">
                        Lihat Detail
                    </a>
                </div>
            @empty
                <div class="text-center py-12 bg-slate-50 rounded-2xl border border-slate-200 border-dashed">
                    <div class="w-12 h-12 rounded-full bg-slate-200 flex items-center justify-center mx-auto mb-3">
                        <i data-lucide="inbox" class="w-6 h-6 text-slate-400"></i>
                    </div>
                    <h3 class="text-sm font-semibold text-slate-900">Belum ada usulan</h3>
                    <p class="text-xs text-slate-500 mt-1">Anda belum pernah membuat usulan.</p>
                </div>
            @endforelse
        </div>

    </div>
</x-layouts.app>