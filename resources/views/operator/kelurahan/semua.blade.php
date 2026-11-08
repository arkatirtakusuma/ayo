<x-layouts.operator title="Semua Usulan — AYO" activeMenu="semua">

    @push('styles')
    <style>
        /* --- STYLING JUDUL KELOMPOK TOM SELECT --- */
        .ts-dropdown .optgroup-header {
            font-size: 0.65rem !important;
            font-weight: 800 !important;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b !important;
            background-color: #f1f5f9 !important;
            padding: 8px 12px !important;
            cursor: default !important;
            border-bottom: 1px solid #e2e8f0;
            margin-top: 4px;
        }
        .dark .ts-dropdown .optgroup-header {
            background-color: rgba(255,255,255,0.05) !important;
            color: #94a3b8 !important;
            border-bottom-color: rgba(255,255,255,0.1);
        }
        .ts-dropdown .optgroup:first-child .optgroup-header { margin-top: 0; }
    </style>
    @endpush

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

    {{-- Filter & Tabel --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden shadow-sm">
        
        {{-- Filter Bar --}}
        <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('operator.kelurahan.semua') }}" class="flex flex-wrap items-center gap-3 w-full">
                <div class="relative flex-1 max-w-sm">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode atau permasalahan..." class="w-full pl-9 pr-4 py-2 text-sm bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-lg focus:outline-none focus:border-primary-500">
                </div>
                
                <div class="w-full md:w-64">
                    <select name="status" onchange="this.form.submit()" data-searchable-select data-allow-empty="true" data-placeholder="Filter Status..." class="w-full">
                        <option value="">Semua Status</option>
                        
                        <optgroup label="Belum Diproses">
                            <option value="USULAN_BARU" {{ $status === 'USULAN_BARU' ? 'selected' : '' }}>Usulan Baru</option>
                            <option value="DIVERIFIKASI" {{ $status === 'DIVERIFIKASI' ? 'selected' : '' }}>Diverifikasi Kelurahan</option>
                        </optgroup>

                        <optgroup label="Diteruskan / Selesai">
                            <option value="DITERUSKAN_KE_KECAMATAN" {{ $status === 'DITERUSKAN_KE_KECAMATAN' ? 'selected' : '' }}>Diteruskan ke Kecamatan</option>
                            <option value="KEWENANGAN_KELURAHAN" {{ $status === 'KEWENANGAN_KELURAHAN' ? 'selected' : '' }}>Kewenangan Kelurahan</option>
                            <option value="DITERUSKAN_KE_SKPD" {{ $status === 'DITERUSKAN_KE_SKPD' ? 'selected' : '' }}>Diteruskan ke SKPD</option>
                            <option value="SELESAI" {{ $status === 'SELESAI' ? 'selected' : '' }}>Selesai</option>
                        </optgroup>

                        <optgroup label="Ditolak / Dikembalikan">
                            <option value="DIKEMBALIKAN_KE_KELURAHAN" {{ $status === 'DIKEMBALIKAN_KE_KELURAHAN' ? 'selected' : '' }}>Dikembalikan ke Kelurahan</option>
                            <option value="DIKEMBALIKAN_KE_WARGA" {{ $status === 'DIKEMBALIKAN_KE_WARGA' ? 'selected' : '' }}>Dikembalikan ke Warga</option>
                            <option value="DITOLAK_KELURAHAN" {{ $status === 'DITOLAK_KELURAHAN' ? 'selected' : '' }}>Ditolak Kelurahan</option>
                            <option value="DITOLAK_KECAMATAN" {{ $status === 'DITOLAK_KECAMATAN' ? 'selected' : '' }}>Ditolak Kecamatan</option>
                        </optgroup>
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
                <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500 border-b border-slate-200 dark:border-white/5">
                    <tr>
                        <th class="px-4 py-3 w-40">Kode & Tanggal</th>
                        <th class="px-4 py-3">Permasalahan & Item Kamus</th>
                        <th class="px-4 py-3 w-48 text-center">Status</th>
                        <th class="px-4 py-3 text-right w-48">Pembiayaan (Rp)</th>
                        <th class="px-4 py-3 text-right w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($usulan as $u)
                        @php
                            $statusColor = match($u->status->value) {
                                'USULAN_BARU', 'DIVERIFIKASI' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400',
                                'DITERUSKAN_KE_KECAMATAN', 'DIKEMBALIKAN_KE_KELURAHAN' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400',
                                'KEWENANGAN_KELURAHAN', 'SELESAI' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400',
                                'DITERUSKAN_KE_SKPD', 'MASUK_REKAP_KOTA' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-400',
                                'DITOLAK_KELURAHAN', 'DITOLAK_KECAMATAN', 'DITOLAK_SKPD' => 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400',
                                'DIKEMBALIKAN_KE_WARGA' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400',
                                default => 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300'
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                            <td class="px-4 py-3 align-top">
                                <div class="font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $u->kode_ayo }}</div>
                                <div class="text-[10px] text-slate-500 mt-1">{{ $u->created_at->translatedFormat('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <div class="line-clamp-2 max-w-lg font-medium text-slate-900 dark:text-white">"{{ $u->permasalahan }}"</div>
                                <div class="mt-1 flex items-center gap-1.5">
                                    <i data-lucide="tag" class="w-3 h-3 text-slate-400"></i>
                                    <span class="text-[10px] font-semibold text-primary-600 dark:text-primary-400">
                                        {{ $u->hasSnapshot() ? $u->nama_item_snapshot : ($u->itemKamus?->nama_item ?? 'Belum ada kamus') }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 align-top text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-bold {{ $statusColor }} uppercase tracking-wide">
                                    {{ str_replace('_', ' ', $u->status->value) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 align-top text-right">
                                @if($u->pembiayaan_kelurahan || $u->pembiayaan_pd || $u->pembiayaan_lain)
                                    <div class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                        Rp {{ number_format(($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0), 0, ',', '.') }}
                                    </div>
                                    <div class="text-[9px] text-slate-500 mt-0.5">Kel: {{ number_format($u->pembiayaan_kelurahan ?? 0) }} | PD: {{ number_format($u->pembiayaan_pd ?? 0) }}</div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Belum diisi</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-top text-right">
                                <a href="{{ route('operator.kelurahan.detail', $u->id) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 dark:bg-primary-500/10 dark:hover:bg-primary-500/20 px-3 py-1.5 rounded-lg transition">
                                    Detail <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center">
                                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 dark:bg-white/5 mb-3">
                                    <i data-lucide="search-x" class="w-6 h-6 text-slate-400"></i>
                                </div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Tidak ada usulan ditemukan</h3>
                                <p class="text-xs text-slate-500 mt-1">Coba ubah kata kunci pencarian atau filter status.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($usulan->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                {{ $usulan->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
</x-layouts.operator>