<x-layouts.operator title="Semua Usulan SKPD — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="semua">
    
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

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Semua Usulan Masuk</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar seluruh usulan yang diteruskan ke SKPD Anda.</p>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="files" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($stats['total'], 0, ',', '.') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Total Usulan Diterima</div>
            </div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center flex-shrink-0">
                <i data-lucide="clock" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($stats['menunggu'], 0, ',', '.') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Menunggu Tanggapan</div>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden shadow-sm">
        
        {{-- Filter Bar --}}
        <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('operator.skpd.semua') }}" class="flex flex-wrap items-center gap-3 w-full">
                <div class="relative flex-1 max-w-sm">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode atau permasalahan..." class="w-full pl-9 pr-4 py-2 text-sm bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-lg focus:outline-none focus:border-primary-500">
                </div>
                
                <div class="w-full md:w-64">
                    {{-- ✅ Tambahkan data-searchable-select --}}
                    <select name="status" onchange="this.form.submit()" data-searchable-select data-allow-empty="true" data-placeholder="Filter Status..." class="w-full">
                        <option value="">Semua Status</option>
                        
                        <optgroup label="Antrean">
                            <option value="MENUNGGU" {{ $status == 'MENUNGGU' ? 'selected' : '' }}>Menunggu</option>
                            <option value="LEWAT_SLA" {{ $status == 'LEWAT_SLA' ? 'selected' : '' }}>Lewat SLA</option>
                        </optgroup>

                        <optgroup label="Selesai">
                            <option value="DITINDAKLANJUTI" {{ $status == 'DITINDAKLANJUTI' ? 'selected' : '' }}>Ditindaklanjuti</option>
                            <option value="DITANGGAPI" {{ $status == 'DITANGGAPI' ? 'selected' : '' }}>Ditanggapi</option>
                        </optgroup>

                        <optgroup label="Ditolak / Dikembalikan">
                            <option value="DITOLAK" {{ $status == 'DITOLAK' ? 'selected' : '' }}>Ditolak</option>
                            <option value="DIKEMBALIKAN" {{ $status == 'DIKEMBALIKAN' ? 'selected' : '' }}>Dikembalikan ke {{ label_wilayah() }}</option>
                        </optgroup>
                    </select>
                </div>
                
                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">Filter</button>
                @if($search || $status)
                    <a href="{{ route('operator.skpd.semua') }}" class="text-sm text-slate-500 hover:text-slate-800 dark:hover:text-white px-2">Reset</a>
                @endif
            </form>
        </div>

        {{-- Tabel --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
                <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 w-40">Kode & Tanggal</th>
                        <th class="px-4 py-3">Permasalahan</th>
                        <th class="px-4 py-3 w-48 text-center">Status Tanggapan</th>
                        <th class="px-4 py-3 text-right w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($penerusan as $p)
                        @php
                            // ✅ Beri warna pada badge status
                            $statusColor = match($p->status_tanggapan->value) {
                                'MENUNGGU' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400',
                                'LEWAT_SLA' => 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400',
                                'DITINDAKLANJUTI' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400',
                                'DITANGGAPI' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-400',
                                'DITOLAK' => 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400',
                                'DIKEMBALIKAN' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400',
                                default => 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300'
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                            <td class="px-4 py-3 align-top">
                                <div class="font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $p->usulan->kode_ayo }}</div>
                                <div class="text-[10px] text-slate-500 mt-1">Diteruskan: {{ $p->tanggal_terus->translatedFormat('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <div class="line-clamp-2 max-w-lg font-medium text-slate-900 dark:text-white">"{{ $p->usulan->permasalahan }}"</div>
                            </td>
                            <td class="px-4 py-3 align-top text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-bold {{ $statusColor }} uppercase tracking-wide">
                                    {{ str_replace('_', ' ', $p->status_tanggapan->value) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 align-top text-right">
                                <a href="{{ route('operator.skpd.detail', $p->id) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 dark:bg-primary-500/10 dark:hover:bg-primary-500/20 px-3 py-1.5 rounded-lg transition">
                                    Detail <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-12 text-center">
                                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 dark:bg-white/5 mb-3">
                                    <i data-lucide="inbox" class="w-6 h-6 text-slate-400"></i>
                                </div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Belum ada usulan</h3>
                                <p class="text-xs text-slate-500 mt-1">Tidak ada usulan yang sesuai dengan filter Anda.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($penerusan->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                {{ $penerusan->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
</x-layouts.operator>