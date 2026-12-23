<x-layouts.operator title="Semua Usulan — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="semua">

    {{-- ✅ TAMBAHKAN BLOK INI UNTUK MENANGKAP PESAN HAPUS --}}
    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">
            {{ session('sukses') }}
        </x-alert>
    @endif
    
    @if (request()->query('sukses') === 'tambah_inisiatif')
        <x-alert type="success" class="mb-4" title="Berhasil!">
            Usulan inisiatif {{ label_kelurahan_lower() }} berhasil disimpan.
        </x-alert>
    @endif

    <div x-data="inisiatifWizard()">

        @push('styles')
        <style>
            .ts-dropdown .optgroup-header {
                font-size: 0.65rem !important; font-weight: 800 !important; text-transform: uppercase;
                letter-spacing: 0.05em; color: #64748b !important; background-color: #f1f5f9 !important;
                padding: 8px 12px !important; cursor: default !important; border-bottom: 1px solid #e2e8f0; margin-top: 4px;
            }
            .dark .ts-dropdown .optgroup-header {
                background-color: rgba(255,255,255,0.05) !important; color: #94a3b8 !important; border-bottom-color: rgba(255,255,255,0.1);
            }
            .ts-dropdown .optgroup:first-child .optgroup-header { margin-top: 0; }
        </style>
        @endpush

        @php
            $konsepAktif = \App\Models\KonsepKelurahan::where('id_wilayah', auth()->user()->id_wilayah)
                ->where('tahun_siklus', tahun_siklus_aktif())
                ->first();
            $bolehCetakForm1 = $konsepAktif && $konsepAktif->status === \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA;
        @endphp

        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Semua Usulan</h1>
                @if (auth()->user()->role === \App\Enums\Role::ADMIN)
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Menampilkan seluruh usulan lintas {{ label_kelurahan_lower() }} (Super Admin view only).</p>
                @else
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar seluruh usulan warga di {{ label_kelurahan() }} {{ auth()->user()->wilayah?->nama }}.</p>
                @endif
            </div>
            <div class="flex gap-2 flex-wrap">
                @if (auth()->user()->role !== \App\Enums\Role::ADMIN)
                    @if ($bolehCetakForm1)
                        <a href="{{ route('operator.kelurahan.cetak-form1') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-slate-500 hover:bg-slate-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                            <i data-lucide="file-text" class="w-4 h-4"></i> Cetak Form 1
                        </a>
                    @else
                        <button type="button" disabled class="inline-flex items-center gap-2 rounded-lg bg-slate-300 dark:bg-white/10 text-slate-500 dark:text-slate-400 px-4 py-2 text-sm font-semibold cursor-not-allowed opacity-70">
                            <i data-lucide="lock" class="w-4 h-4"></i> Cetak Form 1
                        </button>
                    @endif
                    <a href="{{ route('operator.kelurahan.cetak-form2') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-slate-600 hover:bg-slate-800 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                        <i data-lucide="printer" class="w-4 h-4"></i> Cetak Form 2.1
                    </a>
                    <a href="{{ route('operator.kelurahan.cetak-form2-2') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-800 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                        <i data-lucide="printer" class="w-4 h-4"></i> Cetak Form 2.2
                    </a>
                @endif
            </div>
        </div>

        {{-- Statistik (3 Card) --}}
        <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr_2fr] gap-4 mb-4">
            {{-- Card 1: Total Usulan (Lebih Kecil) --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="files" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] text-slate-500 dark:text-slate-400 font-bold mb-0.5 uppercase tracking-wider">Total Usulan</div>
                        <div class="text-xl font-bold text-slate-900 dark:text-white truncate">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>

            {{-- Card 2: Total Estimasi Warga --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="users" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mb-1 uppercase tracking-wider">Total Estimasi Warga</div>
                        <div class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white truncate">
                            <span class="text-sm font-medium">Rp</span> {{ number_format($stats['estimasi_warga'] ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 3: Total Anggaran (Kategori I) --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="wallet" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mb-1 uppercase tracking-wider">Anggaran {{ label_kelurahan() }}</div>
                        <div class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white truncate">
                            <span class="text-sm font-medium">Rp</span> {{ number_format($stats['anggaran'] ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Alert Sisa Pagu (Opsi B: Selalu Muncul dengan 3 Kondisi) --}}
        @php
            $totalPagu = $stats['pagu'] ?? 0;
            $terpakai = $stats['anggaran'] ?? 0;
            $sisaPagu = $totalPagu - $terpakai;
            
            $isNotSet = $totalPagu <= 0;
            $isOver = !$isNotSet && ($sisaPagu < 0);
            
            // Default: Safe (Biru)
            $boxClass = 'bg-blue-50 dark:bg-blue-500/10 border-blue-200 dark:border-blue-500/30';
            $iconClass = 'bg-blue-100 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400';
            $titleClass = 'text-blue-800 dark:text-blue-300';
            $descClass = 'text-blue-700 dark:text-blue-400';
            $icon = 'calculator';
            $title = 'Informasi Sisa Pagu Kelurahan';
            
            if ($isNotSet) {
                // Kondisi: Pagu Belum Diatur (Abu-abu)
                $boxClass = 'bg-slate-50 dark:bg-white/5 border-slate-200 dark:border-white/10';
                $iconClass = 'bg-slate-200 dark:bg-white/10 text-slate-500 dark:text-slate-400';
                $titleClass = 'text-slate-700 dark:text-slate-300';
                $descClass = 'text-slate-600 dark:text-slate-400';
                $icon = 'info';
                $title = 'Informasi Pagu Kelurahan';
            } elseif ($isOver) {
                // Kondisi: Melebihi Pagu (Merah)
                $boxClass = 'bg-red-50 dark:bg-red-500/10 border-red-200 dark:border-red-500/30';
                $iconClass = 'bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400';
                $titleClass = 'text-red-800 dark:text-red-300';
                $descClass = 'text-red-700 dark:text-red-400';
                $icon = 'alert-triangle';
                $title = 'Peringatan: Anggaran Melebihi Pagu';
            }
        @endphp

        <div class="mb-6 {{ $boxClass }} border rounded-xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full {{ $iconClass }} flex items-center justify-center flex-shrink-0">
                    <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
                </div>
                <div>
                    <h4 class="text-sm font-bold {{ $titleClass }}">
                        {{ $title }}
                    </h4>
                    <p class="text-xs {{ $descClass }} mt-0.5">
                        @if($isNotSet)
                            Pagu belum ditetapkan oleh Bappeda untuk tahun ini.
                        @else
                            Pagu: Rp {{ number_format($totalPagu, 0, ',', '.') }} | 
                            Terpakai: Rp {{ number_format($terpakai, 0, ',', '.') }}
                        @endif
                    </p>
                </div>
            </div>
            
            {{-- Sembunyikan Sisa Pagu jika belum diatur --}}
            @if(!$isNotSet)
            <div class="text-left sm:text-right w-full sm:w-auto">
                <div class="text-[10px] font-bold uppercase tracking-wider {{ $descClass }}">Sisa Pagu</div>
                <div class="text-xl font-extrabold {{ $titleClass }}">
                    Rp {{ number_format($sisaPagu, 0, ',', '.') }}
                </div>
            </div>
            @endif
        </div>

        {{-- Filter & Tabel --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden shadow-sm">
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
                                <option value="DIVERIFIKASI" {{ $status === 'DIVERIFIKASI' ? 'selected' : '' }}>Diverifikasi {{ label_kelurahan() }}</option>
                            </optgroup>
                            <optgroup label="Diteruskan / Selesai">
                                <option value="DITERUSKAN_KE_KECAMATAN" {{ $status === 'DITERUSKAN_KE_KECAMATAN' ? 'selected' : '' }}>Diteruskan ke {{ label_wilayah() }}</option>
                                <option value="KEWENANGAN_KELURAHAN" {{ $status === 'KEWENANGAN_KELURAHAN' ? 'selected' : '' }}>Kewenangan {{ label_kelurahan() }}</option>
                                <option value="DITERUSKAN_KE_SKPD" {{ $status === 'DITERUSKAN_KE_SKPD' ? 'selected' : '' }}>Diteruskan ke SKPD</option>
                                <option value="SELESAI" {{ $status === 'SELESAI' ? 'selected' : '' }}>Selesai</option>
                            </optgroup>
                            <optgroup label="Ditolak / Dikembalikan">
                                <option value="DIKEMBALIKAN_KE_KELURAHAN" {{ $status === 'DIKEMBALIKAN_KE_KELURAHAN' ? 'selected' : '' }}>Dikembalikan ke {{ label_kelurahan() }}</option>
                                <option value="DIKEMBALIKAN_KE_WARGA" {{ $status === 'DIKEMBALIKAN_KE_WARGA' ? 'selected' : '' }}>Dikembalikan ke Warga</option>
                                <option value="DITOLAK_KELURAHAN" {{ $status === 'DITOLAK_KELURAHAN' ? 'selected' : '' }}>Ditolak {{ label_kelurahan() }}</option>
                                <option value="DITOLAK_KECAMATAN" {{ $status === 'DITOLAK_KECAMATAN' ? 'selected' : '' }}>Ditolak {{ label_wilayah() }}</option>
                            </optgroup>
                        </select>
                    </div>

                    <div class="w-full md:w-48">
                        <select name="kampung_id" onchange="this.form.submit()" data-searchable-select data-allow-empty="true" data-placeholder="Filter Asal Kampung..." class="w-full">
                            <option value="">Semua Kampung</option>
                            @foreach($kampungs as $kmp)
                                <option value="{{ $kmp->id }}" {{ $kampung_id == $kmp->id ? 'selected' : '' }}>{{ $kmp->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">Filter</button>
                    @if($search || $status)
                        <a href="{{ route('operator.kelurahan.semua') }}" class="text-sm text-slate-500 hover:text-slate-800 dark:hover:text-white px-2">Reset</a>
                    @endif
                    @if (auth()->user()->role !== \App\Enums\Role::ADMIN)
                        <button type="button" @click="openCreateModal()" class="ml-auto inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Usulan
                        </button>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
                    <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500 border-b border-slate-200 dark:border-white/5">
                        <tr>
                            <th class="px-4 py-3 w-40">Kode Usulan</th>
                            <th class="px-4 py-3">Permasalahan/<br>Item Kamus</th>
                            <th class="px-4 py-3 w-48 text-center">Status</th>
                            <th class="px-4 py-3 text-right w-40">Usulan<br>Anggaran</th>
                            <th class="px-4 py-3 text-right w-48">Anggaran<br>Disetujui</th>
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
                                    
                                    {{-- ✅ BADGE ASAL KAMPUNG --}}
                                    @if($u->kampung)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[9px] font-bold bg-teal-100 text-teal-700 border border-teal-200 dark:bg-teal-500/20 dark:text-teal-300 dark:border-teal-500/30">
                                                <i data-lucide="map-pin" class="w-2.5 h-2.5"></i>
                                                {{ $u->kampung->nama }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="line-clamp-2 max-w-lg font-medium text-slate-900 dark:text-white">"{{ $u->permasalahan }}"</div>
                                    <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                        <i data-lucide="tag" class="w-3 h-3 text-slate-400"></i>
                                        <span class="text-[10px] font-semibold text-primary-600 dark:text-primary-400">
                                            {{ $u->hasSnapshot() ? $u->nama_item_snapshot : ($u->itemKamus?->nama_item ?? $u->nama_item_manual ?? 'Belum ada kamus') }}
                                        </span>
                                        {{-- ✅ BADGE POKIR --}}
                                        @if($u->sumber_usulan === \App\Enums\SumberUsulan::POKIR || $u->sumber_usulan?->value === 'POKIR')
                                            <span class="text-[9px] font-bold bg-purple-100 text-purple-700 px-1.5 py-0.5 rounded border border-purple-200">POKIR</span>
                                        @endif

                                        {{-- ✅ BADGE LUAR PAGU --}}
                                        @if($u->is_luar_pagu)
                                            <span class="text-[9px] font-bold bg-orange-100 text-orange-700 px-1.5 py-0.5 rounded border border-orange-200">Luar Pagu</span>
                                        @endif

                                        {{-- ✅ BADGE LUAR KAMUS --}}
                                        @if(is_null($u->id_item_kamus))
                                            <span class="text-[9px] font-bold bg-rose-100 text-rose-700 px-1.5 py-0.5 rounded border border-rose-200">Luar Kamus</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-bold {{ $statusColor }} uppercase tracking-wide">
                                        {{ str_replace('_', ' ', $u->status->value) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 align-top text-right">
                                    @if($u->estimasi_harga_warga > 0)
                                        <div class="text-xs font-bold text-amber-600 dark:text-amber-400">
                                            Rp {{ number_format($u->estimasi_harga_warga, 0, ',', '.') }}
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400 italic">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top text-right">
                                    @if($u->pembiayaan_kelurahan || $u->pembiayaan_pd || $u->pembiayaan_lain)
                                        <div class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                            Rp {{ number_format(($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0), 0, ',', '.') }}
                                        </div>
                                        <div class="text-[9px] text-slate-500 mt-0.5">Kel: {{ number_format($u->pembiayaan_kelurahan ?? 0) }} | PD: {{ number_format($u->pembiayaan_pd ?? 0) }} | Lain: {{ number_format($u->pembiayaan_lain ?? 0) }}</div>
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
                                <td colspan="6" class="px-4 py-12 text-center">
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

        {{-- MODAL WIZARD --}}
        <div x-show="isOpen" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/80 backdrop-blur-sm" style="display: none;">
            <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden border border-slate-200 dark:border-white/10" @click.outside="isOpen = false">
                
                <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex justify-between items-center shrink-0">
                    <div>
                        {{-- ✅ Judul Dinamis --}}
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="form.usulan_id ? 'Edit Usulan' : 'Tambah Usulan'"></h3>
                        <p class="text-xs text-slate-500">Langkah <span x-text="step"></span> dari 4</p>
                    </div>
                    <button type="button" @click="isOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                </div>

                <div class="p-6 overflow-y-auto custom-scrollbar flex-1 relative">
                    
                    {{-- SLIDE 1: DASAR --}}
                    <div x-show="step === 1" x-transition>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium mb-1">Sumber Usulan <span class="text-red-500">*</span></label>
                                <select id="selectSumberInisiatif" class="w-full">
                                    <option value=""></option>
                                    <option value="WARGA">Usulan Warga</option>
                                    <option value="KELURAHAN">Inisiatif {{ label_kelurahan() }}</option>
                                </select>
                            </div>

                            {{-- ✅ TAMBAHKAN DROPDOWN PENCARIAN WARGA --}}
                            <div x-show="form.sumber === 'WARGA'" x-transition style="display: none;">
                                <label class="block text-sm font-medium mb-1">Pilih Warga Pemilik Usulan <span class="text-red-500">*</span></label>
                                <select id="selectWarga" class="w-full" placeholder="Ketik Nama atau NIK warga..."></select>
                            </div>

                            <div class="flex items-center gap-2 mb-3 p-3 bg-purple-50 dark:bg-purple-500/10 border border-purple-200 dark:border-purple-500/30 rounded-lg">
                                <input type="checkbox" id="checkPokir" x-model="form.is_pokir" class="rounded border-purple-300 text-purple-600 focus:ring-purple-500">
                                <label for="checkPokir" class="text-sm font-medium text-purple-800 dark:text-purple-300 cursor-pointer">
                                    Tandai sebagai Usulan Pokir DPRD
                                </label>
                            </div>

                            <div x-show="form.is_pokir" x-transition>
                                <label class="block text-sm font-medium mb-1">Pilih Anggota DPRD <span class="text-red-500">*</span></label>
                                <select id="selectDpr" class="w-full">
                                    <option value=""></option>
                                    @foreach($dprList ?? [] as $dpr)
                                        <option value="{{ $dpr->id }}">{{ $dpr->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="flex items-center gap-2 mb-3 p-3 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-lg">
                                <input type="checkbox" id="checkLuarKamus" x-model="form.is_luar_kamus" class="rounded border-amber-300 text-amber-600 focus:ring-amber-500">
                                <label for="checkLuarKamus" class="text-sm font-medium text-amber-800 dark:text-amber-300 cursor-pointer">
                                    Usulan ini di Luar Kamus (Tidak ada di daftar Kamus)
                                </label>
                            </div>
                            
                            <div x-show="!form.is_luar_kamus">
                                <label class="block text-sm font-medium mb-1">Item Kamus <span class="text-red-500">*</span></label>
                                <select id="selectKamusInisiatif" class="w-full">
                                    <option value=""></option>
                                    @foreach($allItems ?? [] as $item)
                                        <option value="{{ $item->id }}">{{ $item->kode }} - {{ $item->nama_item }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="form.is_luar_kamus" style="display: none;">
                                <label class="block text-sm font-medium mb-1">Nama Usulan / Kegiatan <span class="text-red-500">*</span></label>
                                <input type="text" x-model="form.nama_item_manual" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500" placeholder="Ketik nama usulan manual...">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-1">Uraian / Permasalahan <span class="text-red-500">*</span></label>
                                <textarea x-model="form.permasalahan" rows="3" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Jelaskan kegiatan..."></textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">Manfaat yang Diharapkan <span class="text-red-500">*</span></label>
                                <textarea x-model="form.manfaat" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Jelaskan manfaat dari usulan ini..."></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- SLIDE 2: PETA --}}
                    <div x-show="step === 2" x-transition style="display: none;">
                        <div class="space-y-4">
                            <div>
                                {{-- ✅ DROPDOWN KAMPUNG --}}
                                <div class="mb-6">
                                    <label class="block text-sm font-medium mb-1">
                                        Asal Kampung 
                                        <span x-show="form.sumber === 'WARGA'" class="text-red-500">*</span>
                                        <span x-show="form.sumber !== 'WARGA'" class="text-slate-400 font-normal">(Opsional)</span>
                                    </label>
                                    <select id="selectKampung" :required="form.sumber === 'WARGA'" class="w-full">
                                        <option value="">— Pilih Kampung —</option>
                                        @foreach($kampungList ?? [] as $kam)
                                            <option value="{{ $kam->id }}">{{ $kam->nama }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-[10px] text-slate-500 mt-1">Pilih kampung agar batas wilayah (garis hijau) pada peta muncul dengan benar.</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium mb-1">Lokasi Detail / Patokan <span class="text-red-500">*</span></label>
                                    <input type="text" x-model="form.lokasi_teks" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500 mb-3" placeholder="Contoh: Depan Balai RW 05">
                                </div>
                                    
                                <div class="flex items-center justify-between mb-2">
                                    <label class="block text-sm font-medium">Klik pada Peta <span class="text-red-500">*</span></label>
                                    <span id="coord-status" class="text-xs font-mono font-semibold px-2.5 py-1 rounded-md bg-slate-100 text-slate-500 border border-slate-200 dark:bg-white/5 dark:text-slate-400 dark:border-white/10">
                                        Koordinat: Belum dipilih
                                    </span>
                                </div>
                                <div class="border border-slate-300 dark:border-white/10 rounded-lg overflow-hidden h-[300px]">
                                    <iframe src="{{ route('operator.kelurahan.usulan.map-form', [
                                        'geo_kel' => $urlGeoKelurahan ?? '',
                                        'geo_kec' => $urlGeoKecamatan ?? '',
                                        'geo_kam' => $urlGeoKampung ?? '',
                                        'f_kel'   => auth()->user()->wilayah->nama ?? '',
                                        'f_kec'   => auth()->user()->wilayah->induk->nama ?? '',
                                        'f_kam'   => ''
                                    ]) }}" width="100%" height="100%" style="border:0;"></iframe>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- SLIDE 3: VOLUME & SASARAN --}}
                    <div x-show="step === 3" x-transition style="display: none;">
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1">Volume <span class="text-red-500">*</span></label>
                                    <input type="number" x-model="form.volume_nilai" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Satuan <span class="text-red-500">*</span></label>
                                    <input type="text" x-model="form.volume_satuan" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500" placeholder="m2, unit, orang">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1">Uraian Penerima Manfaat <span class="text-red-500">*</span></label>
                                <textarea x-model="form.uraian_sasaran" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-2">Sasaran Khusus (Opsional)</label>
                                <div class="flex gap-4">
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_m" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Miskin</label>
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_d" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Difabel</label>
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_a" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Anak</label>
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_p" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Perempuan</label>
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.sasaran_l" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Lansia</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- SLIDE 4: PEMBIAYAAN & OVERRIDE --}}
                    <div x-show="step === 4" x-transition style="display: none;">
                        <div class="space-y-4">
                            
                            <div x-show="form.is_luar_kamus" class="p-3 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-lg flex items-start gap-2">
                                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="text-xs text-amber-800 dark:text-amber-300"><strong>Mode Luar Kamus:</strong> Pembiayaan otomatis dialihkan ke kolom <strong>Lain-lain</strong>.</p>
                                </div>
                            </div>

                            {{-- 3A. INPUT AGGARAN JIKA USULAN INSIATIF KELURAHAN --}}
                            <div class="grid grid-cols-1 gap-4" x-show="form.sumber !== 'WARGA' || form.kewenangan_terkini">
                                <div
                                    x-show="form.sumber === 'WARGA' && form.kewenangan_terkini"
                                    class="p-3 mb-3 bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 rounded-lg"
                                    style="display: none;">
                                    <p class="text-sm font-semibold text-indigo-800 dark:text-indigo-300">
                                        Anggaran Berdasarkan Keputusan Kewenangan:
                                        <span x-text="form.kewenangan_terkini"></span>
                                    </p>
                                    <p class="text-xs text-indigo-700 dark:text-indigo-300 mt-1">
                                        Isi rincian pembiayaan sesuai kewenangan yang telah diputuskan.
                                        Estimasi awal warga tetap dipertahankan secara terpisah.
                                    </p>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium mb-1" :class="form.is_luar_kamus ? 'text-slate-400' : ''">Pembiayaan {{ label_kelurahan() }} (Rp)</label>
                                    {{--
                                    <input type="number" x-model="form.pembiayaan_kelurahan" :disabled="form.is_luar_kamus" :class="form.is_luar_kamus ? 'bg-slate-100 dark:bg-white/5 cursor-not-allowed opacity-60' : ''" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                    --}}
                                    <input type="text" inputmode="numeric"
                                        :value="formatRupiah(form.pembiayaan_kelurahan)"
                                        @input="form.pembiayaan_kelurahan = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                        :disabled="form.is_luar_kamus"
                                        :class="form.is_luar_kamus ? 'bg-slate-100 dark:bg-white/5 cursor-not-allowed opacity-60' : ''"
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1" :class="form.is_luar_kamus ? 'text-slate-400' : ''">Pembiayaan PD (Rp)</label>
                                    {{--
                                    <input type="number" x-model="form.pembiayaan_pd" :disabled="form.is_luar_kamus" :class="form.is_luar_kamus ? 'bg-slate-100 dark:bg-white/5 cursor-not-allowed opacity-60' : ''" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                    --}}
                                    <input type="text" inputmode="numeric"
                                        :value="formatRupiah(form.pembiayaan_pd)"
                                        @input="form.pembiayaan_pd = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                        :disabled="form.is_luar_kamus"
                                        :class="form.is_luar_kamus ? 'bg-slate-100 dark:bg-white/5 cursor-not-allowed opacity-60' : ''"
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Pembiayaan Lain-lain (Rp)</label>
                                    {{--
                                    <input type="number" x-model="form.pembiayaan_lain" class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                    --}}
                                    <input type="text" inputmode="numeric"
                                        :value="formatRupiah(form.pembiayaan_lain)"
                                        @input="form.pembiayaan_lain = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-primary-500">
                                </div>
                            </div>

                            {{-- ESTIMASI BIAYA USULAN KHUSUS WARGA --}}
                            <div class="grid grid-cols-1 gap-4 mt-3"
                                x-show="form.sumber === 'WARGA'"
                                style="display: none;">

                                <div class="p-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-lg">
                                    <label class="block text-sm font-medium mb-1 text-blue-800 dark:text-blue-300">
                                        Estimasi Biaya Usulan Warga (Rp)
                                    </label>

                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        :value="formatRupiah(form.estimasi_harga_warga)"
                                        @input="form.estimasi_harga_warga = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                        class="w-full rounded-lg border border-blue-300 dark:border-blue-500/50 bg-white dark:bg-[#0F1014] text-blue-900 dark:text-white text-sm px-3 py-2 focus:outline-none focus:border-blue-500"
                                        placeholder="Contoh: 150.000.000"
                                    >

                                    <p class="text-xs text-blue-600 dark:text-blue-300 mt-1">
                                        Diisi untuk usulan yang berasal dari warga.
                                        Untuk inisiatif operator, estimasi awal dihitung otomatis
                                        dari nilai pembiayaan saat usulan dibuat.
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 p-3 bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 rounded-lg mt-3">
                                <input type="checkbox" id="checkLuarPagu" x-model="form.is_luar_pagu" class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                                <label for="checkLuarPagu" class="text-sm font-medium text-indigo-800 dark:text-indigo-300 cursor-pointer">Masukkan ke Luar Pagu Musrenbang (Form 2.2)</label>
                            </div>

                            <div class="p-3 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 rounded-lg flex items-start gap-2">
                                <i data-lucide="info" class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="text-xs text-blue-800 dark:text-blue-300"><strong>Kewenangan Otomatis:</strong> Sistem akan merutekan usulan ini berdasarkan Kriteria Kamus atau Sumber Pembiayaan.</p>
                                    <button type="button" @click="form.showOverride = !form.showOverride" class="text-xs font-bold text-primary-600 hover:text-primary-800 underline mt-1">Ragu dengan rekomendasi sistem? Ubah Manual</button>
                                </div>
                            </div>

                            <div x-show="form.showOverride" x-transition class="p-4 bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-lg space-y-3 mt-3">
                                <h4 class="text-xs font-bold uppercase text-slate-500">Override Keputusan Manual</h4>
                                <div>
                                    <label class="block text-xs font-medium mb-1">Pilih Kewenangan</label>
                                    <select id="selectKewenanganOverride" class="w-full">
                                        <option value="">-- Gunakan Sistem Otomatis --</option>
                                        <option value="KELURAHAN">{{ label_kelurahan() }}</option>
                                        <option value="KECAMATAN">{{ label_wilayah() }}</option>
                                        <option value="SKPD">SKPD (Perangkat Daerah)</option>
                                        <option value="KOTA">{{ label_wilayah_induk() }} (Rekap Kota)</option>
                                    </select>
                                </div>
                                
                                <div x-show="form.kewenangan_override === 'SKPD'" x-transition>
                                    <label class="block text-xs font-medium mb-1">Pilih SKPD Tujuan <span class="text-red-500">*</span></label>
                                    <select id="selectSkpdOverride" class="w-full">
                                        <option value=""></option>
                                        @foreach($allSkpd ?? [] as $skpd)
                                            <option value="{{ $skpd->id }}">{{ $skpd->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex justify-between shrink-0 bg-slate-50 dark:bg-white/[0.02]">
                    <button type="button" @click="prevStep()" x-show="step > 1" class="px-4 py-2 text-sm font-medium border border-slate-300 dark:border-white/10 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5">Kembali</button>
                    <div x-show="step === 1"></div>
                    
                    <button type="button" @click="nextStep()" x-show="step < 4" class="px-6 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm font-semibold">Lanjut</button>
                    <button type="button" @click="submitForm()" x-show="step === 4" class="px-6 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">Simpan Usulan</button>
                </div>
            </div>
        </div>
    </div>

    {{-- SCRIPT MODE EDIT: Inject Data --}}
    @if(request()->has('edit'))
        @php
            $editUsulan = \App\Models\Usulan::find(request()->edit);
            if ($editUsulan) {
                // Ambil WKT prioritas: pekerjaan, lalu pelapor
                $editUsulan->wkt = \Illuminate\Support\Facades\DB::table('usulan')
                    ->where('id', $editUsulan->id)
                    ->select(\Illuminate\Support\Facades\DB::raw('ST_AsText(COALESCE(lokasi_pekerjaan, lokasi_pelapor)) as wkt'))
                    ->value('wkt');
                
                // Konversi Enum ke String agar bisa dibaca JS
                $editUsulan->sumber_usulan = $editUsulan->sumber_usulan?->value ?? 'WARGA';

                $keputusanTerkini = $editUsulan->keputusanKewenangan()
                    ->orderByDesc('diputuskan_pada')
                    ->first();

                $editUsulan->kewenangan_terkini = $keputusanTerkini?->kewenangan?->value;
            }
        @endphp
        @if($editUsulan)
            <script>
                window.EDIT_USULAN_DATA = @json($editUsulan);
            </script>
        @endif
    @endif

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('inisiatifWizard', () => ({
                isOpen: false,
                step: 1,
                form: {},

                formatRupiah(val) {
                    if (!val || val === 0) return '';
                    return parseInt(val).toLocaleString('id-ID');
                },
                
                init() {
                    // 1. Setup Default Form
                    this.resetForm();

                    // 2. Listener Peta
                    window.addEventListener('message', (event) => {
                        if (event.data.type === 'SET_COORDINATE') {
                            this.form.lokasi_pelapor = `POINT(${event.data.lng} ${event.data.lat})`;
                            const statusEl = document.getElementById('coord-status');
                            if (statusEl) {
                                statusEl.innerText = `Koordinat: ${event.data.lat.toFixed(5)}, ${event.data.lng.toFixed(5)}`;
                                statusEl.classList.remove('bg-slate-100', 'text-slate-500', 'border-slate-200');
                                statusEl.classList.add('bg-emerald-100', 'text-emerald-700', 'border-emerald-200');
                            }
                        }
                    });

                    this.$watch('form.id_kampung', (newVal) => {
                        const iframe = document.querySelector('iframe[src*="map-form"]');
                        if (!iframe) return;
                        const url = new URL(iframe.src);
                        let selectedText = '';
                        if (newVal) {
                            const selectEl = document.getElementById('selectKampung');
                            if (selectEl) {
                                const option = selectEl.querySelector(`option[value="${newVal}"]`);
                                if (option) selectedText = option.text;
                            }
                        }
                        selectedText = selectedText.replace(/^Kampung\s+/i, '').trim();
                        url.searchParams.set('f_kam', selectedText);
                        url.searchParams.set('t', Date.now());
                        iframe.src = url.toString();
                    });

                    // 3. Watcher Luar Kamus
                    this.$watch('form.is_luar_kamus', (val) => {
                        if (val) {
                            this.form.pembiayaan_kelurahan = 0;
                            this.form.pembiayaan_pd = 0;
                        }
                    });

                    // 4. Tom Select Init
                    this.$watch('isOpen', (value) => {
                        if (value) {
                            this.$nextTick(() => {
                                this.initTomSelect();
                            });
                        }
                    });

                    // 5. Cek Mode Edit
                    if (window.EDIT_USULAN_DATA) {
                        this.openEditModal(window.EDIT_USULAN_DATA);
                    }

                    // ✅ 6. BERSIHKAN URL SAAT MODAL DITUTUP
                    this.$watch('isOpen', (value) => {
                        if (value === false) {
                            // Jika URL punya ?edit=xx, hapus tanpa reload
                            if (window.location.search.includes('edit=')) {
                                const url = new URL(window.location);
                                url.searchParams.delete('edit');
                                window.history.replaceState({}, document.title, url);
                            }
                            // Hapus data dari window agar tidak terpanggil lagi
                            window.EDIT_USULAN_DATA = null;
                        }
                    });
                },

                resetForm() {
                    this.form = {
                        usulan_id: null,
                        sumber: 'KELURAHAN',
                        nama_dprd: '',
                        is_luar_kamus: false,
                        nama_item_manual: '',
                        id_item_kamus: '',
                        permasalahan: '',
                        manfaat: '',
                        lokasi_teks: '',
                        lokasi_pelapor: '',
                        volume_nilai: '',
                        volume_satuan: '',
                        uraian_sasaran: '',
                        sasaran_m: false, sasaran_d: false, sasaran_a: false, sasaran_p: false, sasaran_l: false,
                        pembiayaan_kelurahan: 0,
                        pembiayaan_pd: 0,
                        pembiayaan_lain: 0,
                        is_luar_pagu: false,
                        kewenangan_override: '',
                        id_skpd_override: '',
                        showOverride: false,
                        is_pokir: false,
                        id_dpr: '',
                        id_kampung: '',
                        id_warga: '',
                        estimasi_harga_warga: 0,
                        kewenangan_terkini: '',
                    };
                },

                openCreateModal() {
                    this.resetForm();
                    this.step = 1;
                    this.isOpen = true;
                    
                    // Reset Tom Select
                    this.$nextTick(() => {
                        this.initTomSelect();
                        document.getElementById('selectDpr')?.tomselect?.clear(); // <-- Tambahan ini
                        if(document.getElementById('selectSumberInisiatif')?.tomselect) {
                            document.getElementById('selectSumberInisiatif').tomselect.setValue('KELURAHAN', true);
                        }
                        if(document.getElementById('selectKamusInisiatif')?.tomselect) {
                            document.getElementById('selectKamusInisiatif').tomselect.clear();
                        }
                    });
                },

                openEditModal(data) {
                    this.resetForm();
                    this.step = 1;
                    this.form.usulan_id = data.id;
                    this.form.sumber = data.sumber_usulan || 'WARGA';
                    this.form.kewenangan_terkini = data.kewenangan_terkini || ''; 
                    this.form.is_luar_kamus = data.id_item_kamus ? false : true;
                    this.form.nama_item_manual = data.nama_item_manual || '';
                    this.form.id_item_kamus = data.id_item_kamus ? String(data.id_item_kamus) : '';
                    this.form.permasalahan = data.permasalahan;
                    this.form.lokasi_teks = data.lokasi_pekerjaan_teks || '';
                    this.form.lokasi_pelapor = data.wkt || '';
                    this.form.volume_nilai = data.volume_nilai;
                    this.form.volume_satuan = data.volume_satuan;
                    this.form.uraian_sasaran = data.uraian_kelompok_sasaran;
                    this.form.sasaran_m = data.sasaran_miskin == 1;
                    this.form.sasaran_d = data.sasaran_difabel == 1;
                    this.form.sasaran_a = data.sasaran_anak == 1;
                    this.form.sasaran_p = data.sasaran_perempuan == 1;
                    this.form.sasaran_l = data.sasaran_lansia == 1;
                    this.form.estimasi_harga_warga = data.estimasi_harga_warga || 0;
                    this.form.pembiayaan_kelurahan = data.pembiayaan_kelurahan || 0;
                    this.form.pembiayaan_pd = data.pembiayaan_pd || 0;
                    this.form.pembiayaan_lain = data.pembiayaan_lain || 0;
                    this.form.is_luar_pagu = data.is_luar_pagu == 1;
                    this.form.nama_dprd = data.contact_person || '';
                    this.form.is_pokir = data.is_pokir == 1;
                    this.form.id_dpr = data.id_dpr ? String(data.id_dpr) : '';

                    this.isOpen = true;
                    
                    this.$nextTick(() => {
                        this.initTomSelect();

                        const tsDpr = document.getElementById('selectDpr')?.tomselect;
                        if(tsDpr) {
                            if (this.form.id_dpr) tsDpr.setValue(this.form.id_dpr, true);
                            else tsDpr.clear();
                        }
                        
                        // 1. Set Sumber Usulan & Kunci Dropdown
                        const tsSumber = document.getElementById('selectSumberInisiatif')?.tomselect;
                        if(tsSumber) {
                            tsSumber.setValue(this.form.sumber, true);
                            if (this.form.sumber === 'WARGA') {
                                tsSumber.disable();
                            } else {
                                tsSumber.enable();
                            }
                        }

                        // 2. Set Item Kamus
                        const tsKamus = document.getElementById('selectKamusInisiatif')?.tomselect;
                        if(tsKamus) {
                            if (this.form.id_item_kamus) {
                                tsKamus.setValue(this.form.id_item_kamus, true);
                            } else {
                                tsKamus.clear();
                            }
                        }
                        
                        // 3. Set Teks Koordinat & Gambar Marker di Peta
                        setTimeout(() => {
                            const statusEl = document.getElementById('coord-status');
                            if (statusEl && data.wkt) {
                                const match = data.wkt.match(/POINT\(([^ ]+) ([^)]+)\)/);
                                if (match) {
                                    const lng = parseFloat(match[1]);
                                    const lat = parseFloat(match[2]);
                                    
                                    // Update text status
                                    statusEl.innerText = `Koordinat: ${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                                    statusEl.classList.remove('bg-slate-100', 'text-slate-500', 'border-slate-200');
                                    statusEl.classList.add('bg-emerald-100', 'text-emerald-700', 'border-emerald-200');

                                    // Kirim perintah ke Iframe Peta untuk menggambar pin
                                    const iframe = document.querySelector('iframe[src*="map-form"]');
                                    if (iframe && iframe.contentWindow) {
                                        iframe.contentWindow.postMessage({ type: 'set_coordinate', lat: lat, lng: lng }, '*');
                                    }
                                }
                            }
                        }, 600);
                    });
                },

                initTomSelect() {
                    const configs = {
                        'selectSumberInisiatif': { placeholder: 'Pilih sumber usulan...', allowEmptyOption: false, onChange: (val) => { this.form.sumber = val; } },
                        'selectKamusInisiatif': { placeholder: 'Cari item kamus...', allowEmptyOption: false, maxOptions: null, onChange: (val) => { this.form.id_item_kamus = val; } },
                        'selectKewenanganOverride': { placeholder: 'Pilih kewenangan...', allowEmptyOption: true, onChange: (val) => { this.form.kewenangan_override = val; } },
                        'selectSkpdOverride': { placeholder: 'Cari SKPD...', allowEmptyOption: true, onChange: (val) => { this.form.id_skpd_override = val; } },
                        'selectDpr': { placeholder: 'Cari Anggota DPRD...', allowEmptyOption: false, onChange: (val) => { this.form.id_dpr = val; } },
                        'selectKampung': { placeholder: 'Pilih Kampung...', allowEmptyOption: false, onChange: (val) => { this.form.id_kampung = val; } },
                        'selectWarga': { 
                            placeholder: 'Cari Nama atau NIK Warga...', 
                            allowEmptyOption: false, 
                            valueField: 'id',
                            labelField: 'name',
                            searchField: ['name', 'nik'],
                            load: function(query, callback) {
                                if (query.length < 3) return callback();
                                fetch(`{{ route('operator.kelurahan.cari-warga') }}?q=${encodeURIComponent(query)}`)
                                    .then(response => response.json())
                                    .then(json => { callback(json); })
                                    .catch(()=>{ callback(); });
                            },
                            render: {
                                option: function(item, escape) {
                                    return `<div class="py-2 px-3">
                                        <div class="font-bold">${escape(item.name)}</div>
                                        <div class="text-xs text-slate-500">NIK: ${escape(item.nik || '-')}</div>
                                    </div>`;
                                }
                            },
                            onChange: (val) => { 
                                this.form.id_warga = val; 
                                
                                // ✅ AUTO-FILL KAMPUNG
                                if (val) {
                                    const selectedData = document.getElementById('selectWarga').tomselect.options[val];
                                    if (selectedData && selectedData.id_kampung) {
                                        this.form.id_kampung = String(selectedData.id_kampung);
                                        
                                        // Set TomSelect Kampung & Disable
                                        const tsKampung = document.getElementById('selectKampung')?.tomselect;
                                        if (tsKampung) {
                                            tsKampung.setValue(this.form.id_kampung, true);
                                            tsKampung.disable();
                                        }
                                    }
                                } else {
                                    // Jika warga di-clear, enable kembali kampung
                                    const tsKampung = document.getElementById('selectKampung')?.tomselect;
                                    if (tsKampung) {
                                        tsKampung.clear();
                                        tsKampung.enable();
                                    }
                                }
                            }
                        },
                    };

                    Object.keys(configs).forEach(id => {
                        const el = document.getElementById(id);
                        if (el && !el.tomselect) {
                            new TomSelect(el, configs[id]);
                        }
                    });
                },

                nextStep() {
                    if (this.step === 1) {
                        if (this.form.sumber === 'WARGA' && !this.form.id_warga) {
                            return alert('Pilih akun warga terlebih dahulu.');
                        }
                        if (this.form.is_luar_kamus) {
                            if (!this.form.nama_item_manual || !this.form.permasalahan) return alert('Lengkapi Nama Usulan Manual dan Permasalahan.');
                        } else {
                            if (!this.form.id_item_kamus || !this.form.permasalahan) return alert('Lengkapi Item Kamus dan Permasalahan.');
                        }
                        if (this.form.is_pokir && !this.form.id_dpr) return alert('Pilih Anggota DPRD untuk usulan Pokir.');
                    }
                    if (this.step === 2) {
                        if (!this.form.lokasi_pelapor || !this.form.lokasi_teks) return alert('Tentukan titik di peta dan isi lokasi detail.');
                        if (this.form.sumber === 'WARGA' && !this.form.id_kampung) return alert('Pilih Asal Kampung untuk usulan warga.');
                    }
                    if (this.step === 3) {
                        if (!this.form.volume_nilai || !this.form.uraian_sasaran) return alert('Lengkapi Volume dan Uraian Sasaran.');
                    }
                    this.step++;
                
                },

                prevStep() {
                    this.step--;
                },

                async submitForm() {
                    if (this.form.is_luar_kamus) {
                        if (!this.form.pembiayaan_lain || Number(this.form.pembiayaan_lain) <= 0) {
                            return alert('Untuk usulan di Luar Kamus, Anda wajib mengisi Pembiayaan Lain-lain (> 0).');
                        }
                    }

                    try {
                        const isEdit = !!this.form.usulan_id;
                        const url = isEdit 
                            ? '{{ route("operator.kelurahan.usulan.update-inisiatif") }}' 
                            : '{{ route("operator.kelurahan.usulan.simpan-inisiatif") }}';

                        const payload = {
                            usulan_id: this.form.usulan_id || null,
                            sumber_usulan: this.form.sumber,
                            nama_dprd: this.form.nama_dprd,
                            is_luar_kamus: this.form.is_luar_kamus ? 1 : 0,
                            nama_item_manual: this.form.is_luar_kamus ? this.form.nama_item_manual : null,
                            id_item_kamus: this.form.is_luar_kamus ? null : this.form.id_item_kamus,
                            permasalahan: this.form.permasalahan,
                            manfaat: this.form.manfaat,
                            lokasi_pekerjaan_teks: this.form.lokasi_teks,
                            lokasi_pelapor: this.form.lokasi_pelapor,
                            volume_nilai: this.form.volume_nilai,
                            volume_satuan: this.form.volume_satuan,
                            uraian_kelompok_sasaran: this.form.uraian_sasaran,
                            sasaran_miskin: this.form.sasaran_m ? 1 : 0,
                            sasaran_difabel: this.form.sasaran_d ? 1 : 0,
                            sasaran_anak: this.form.sasaran_a ? 1 : 0,
                            sasaran_perempuan: this.form.sasaran_p ? 1 : 0,
                            sasaran_lansia: this.form.sasaran_l ? 1 : 0,
                            pembiayaan_kelurahan: this.form.is_luar_kamus ? 0 : this.form.pembiayaan_kelurahan,
                            pembiayaan_pd: this.form.is_luar_kamus ? 0 : this.form.pembiayaan_pd,
                            pembiayaan_lain: this.form.pembiayaan_lain,
                            is_luar_pagu: this.form.is_luar_pagu ? 1 : 0,
                            kewenangan_override: this.form.kewenangan_override,
                            id_skpd_override: this.form.id_skpd_override,
                            is_pokir: this.form.is_pokir ? 1 : 0,
                            id_dpr: this.form.is_pokir ? this.form.id_dpr : null,
                            id_kampung: this.form.id_kampung,
                            id_warga: this.form.sumber === 'WARGA' ? this.form.id_warga : null,
                            estimasi_harga_warga: this.form.estimasi_harga_warga,
                        };

                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(payload)
                        });
                        
                        const data = await res.json();
                        
                        if (res.ok && data.success) {
                            window.location.href = data.redirect_url + '?sukses=tambah_inisiatif';
                        } else {
                            if (data.errors) {
                                const errorMessages = Object.values(data.errors).flat().join('\n');
                                alert('Validasi gagal:\n' + errorMessages);
                            } else {
                                alert('Gagal: ' + (data.message || 'Unknown error'));
                            }
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Terjadi kesalahan koneksi atau server.');
                    }
                }
            }));
        });
    </script>
    @endpush

</x-layouts.operator>