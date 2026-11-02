<x-layouts.operator title="Semua Usulan — AYO" active-menu="semua">

    @php
        // Cek status konsep aktif untuk menentukan apakah Form 1 boleh dicetak
        $konsepAktif = \App\Models\KonsepKelurahan::where('id_wilayah', auth()->user()->id_wilayah)
            ->where('tahun_siklus', tahun_siklus_aktif())
            ->first();
            
        $bolehCetakForm1 = $konsepAktif && $konsepAktif->status === \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA;
    @endphp

    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Semua Usulan</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar seluruh usulan warga di {{ label_kelurahan() }} {{ auth()->user()->wilayah?->nama }}.</p>
        </div>
        <div class="flex gap-2">
            {{-- Tombol Form 1: Terkunci sampai diverifikasi final Bappeda --}}
            @if ($bolehCetakForm1)
                <a href="{{ route('operator.kelurahan.cetak-form1') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-slate-500 hover:bg-slate-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                    <i data-lucide="file-text" class="w-4 h-4"></i> Cetak Form 1
                </a>
            @else
                <button type="button" disabled 
                        title="Form 1 hanya bisa dicetak setelah Konsep disetujui final oleh Bappeda."
                        class="inline-flex items-center gap-2 rounded-lg bg-slate-300 dark:bg-white/10 text-slate-500 dark:text-slate-400 px-4 py-2 text-sm font-semibold cursor-not-allowed opacity-70">
                    <i data-lucide="lock" class="w-4 h-4"></i> Cetak Form 1
                </button>
            @endif

            {{-- Tombol Form 2 --}}
            <a href="{{ route('operator.kelurahan.cetak-form2') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-slate-600 hover:bg-slate-800 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                <i data-lucide="printer" class="w-4 h-4"></i> Cetak Form 2
            </a>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="files" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($stats['total'], 0, ',', '.') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Usulan Masuk</div>
            </div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="wallet" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">Rp {{ number_format($stats['anggaran'], 0, ',', '.') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Anggaran (Form 2)</div>
            </div>
        </div>
    </div>

    {{-- Filter --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('operator.kelurahan.semua') }}" class="flex flex-wrap items-center gap-3 w-full">
                <div class="relative flex-1 max-w-sm">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode atau permasalahan..." class="w-full pl-9 pr-4 py-2 text-sm bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-lg focus:outline-none focus:border-primary-500">
                </div>
                <div class="w-48">
                    <select name="status" onchange="this.form.submit()" data-searchable-select data-allow-empty="true" data-placeholder="Semua Status" class="w-full">
                        <option value="">Semua Status</option>
                        @foreach(\App\Enums\StatusUsulan::cases() as $st)
                            <option value="{{ $st->value }}" {{ $status === $st->value ? 'selected' : '' }}>{{ str_replace('_', ' ', $st->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">Filter</button>
                @if($search || $status)
                    <a href="{{ route('operator.kelurahan.semua') }}" class="text-sm text-slate-500 hover:text-slate-800 dark:hover:text-white px-2">Reset</a>
                @endif
            </form>
        </div>

        {{-- Tabel --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
                <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode Usulan</th>
                        <th class="px-4 py-3">Permasalahan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Pembiayaan (Rp)</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($usulan as $u)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 font-mono text-xs font-bold text-slate-900 dark:text-white">
                                {{ $u->kode_ayo }}
                                <div class="text-[10px] text-slate-400 font-normal mt-0.5">{{ $u->created_at->format('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="line-clamp-1 max-w-xs font-medium text-slate-900 dark:text-white">{{ $u->permasalahan }}</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">{{ $u->hasSnapshot() ? $u->nama_item_snapshot : ($u->itemKamus?->nama_item ?? 'Belum ada kamus') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-white/10">
                                    {{ str_replace('_', ' ', $u->status->value) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if($u->pembiayaan_kelurahan || $u->pembiayaan_pd || $u->pembiayaan_lain)
                                    <div class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                        Rp {{ number_format(($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0), 0, ',', '.') }}
                                    </div>
                                    <div class="text-[9px] text-slate-500">Kel: {{ number_format($u->pembiayaan_kelurahan ?? 0) }} | PD: {{ number_format($u->pembiayaan_pd ?? 0) }}</div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Belum diisi</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('operator.kelurahan.detail', $u->id) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 dark:bg-primary-500/10 dark:hover:bg-primary-500/20 px-3 py-1.5 rounded-lg transition">
                                    Detail <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Data usulan tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($usulan->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-white/5">{{ $usulan->links() }}</div>
        @endif
    </div>
</x-layouts.operator>