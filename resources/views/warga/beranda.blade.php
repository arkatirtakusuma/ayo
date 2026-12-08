<x-layouts.publik title="Beranda Warga — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">

    {{-- ========== HERO SECTION (Gelap, Full Width, Center) ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-28">
        {{-- Background Pattern & Glow --}}
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-4xl mx-auto px-6 text-center">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[10px] font-bold uppercase tracking-widest text-blue-300 mb-6 backdrop-blur-md">
                <i data-lucide="calendar" class="w-3 h-3"></i> Tahun Siklus {{ tahun_siklus_aktif() }}
            </div>
            <h1 class="text-4xl md:text-6xl font-black tracking-tighter leading-[1.1] mb-6">
                Halo, {{ auth()->user()->name }}!
            </h1>
            <p class="text-base md:text-lg text-slate-400 font-medium leading-relaxed max-w-2xl mx-auto">
                Selamat datang di portal aspirasi warga {{ label_kelurahan() }} <strong class="text-white">{{ auth()->user()->wilayah->nama ?? '-' }}</strong>. Suarakan ide pembangunanmu dan pantau prosesnya hingga masuk ke Musrenbang.
            </p>
        </div>
    </section>

    {{-- ========== AREA KONTEN (Putih Melayang) ========== --}}
    <main class="relative -mt-10 z-10 pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
             {{-- Grid Statistik (3 Kolom Sejajar) --}}
             <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                
                {{-- Kartu 1: Usulan Anda --}}
                <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 flex flex-col h-full">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center shrink-0">
                            <i data-lucide="user" class="w-5 h-5 text-primary-600"></i>
                        </div>
                        <h2 class="text-sm font-black text-slate-900 leading-tight">Ringkasan Usulan Anda</h2>
                    </div>
                    
                    <div class="mb-6">
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Total Usulan</div>
                        <div class="flex items-baseline gap-2">
                            <div class="text-4xl font-black text-slate-900">{{ $stats['total'] }}</div>
                            <div class="text-xs font-semibold text-slate-500">Usulan</div>
                        </div>
                    </div>

                    <div class="mt-auto">
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">Total Anggaran</div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex-1">
                                <div class="text-xl font-black text-slate-900">{{ number_format($stats['estimasi'], 0, ',', '.') }}</div>
                                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mt-1">Usulan</div>
                            </div>
                            
                            <div class="h-10 border-l-2 border-slate-200"></div>
                            
                            <div class="flex-1 text-right">
                                <div class="text-xl font-black text-emerald-600">{{ number_format($stats['final'], 0, ',', '.') }}</div>
                                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mt-1">Disetujui</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kartu 2: Kelurahan --}}
                <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 flex flex-col h-full">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 flex items-center justify-center shrink-0">
                            <i data-lucide="map-pin" class="w-5 h-5 text-amber-500"></i>
                        </div>
                        <h2 class="text-sm font-black text-slate-900 leading-tight">Total di {{ label_kelurahan() }}</h2>
                    </div>
                    
                    <div class="mb-6">
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Usulan Warga</div>
                        <div class="flex items-baseline gap-2">
                            <div class="text-4xl font-black text-slate-900">{{ $statsKelurahan['total'] }}</div>
                            <div class="text-xs font-semibold text-slate-500">Usulan</div>
                        </div>
                    </div>

                    <div class="mt-auto">
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">Total Anggaran</div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex-1">
                                <div class="text-xl font-black text-slate-900">{{ number_format($statsKelurahan['estimasi'], 0, ',', '.') }}</div>
                                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mt-1">Usulan</div>
                            </div>
                            
                            <div class="h-10 border-l-2 border-slate-200"></div>
                            
                            <div class="flex-1 text-right">
                                <div class="text-xl font-black text-amber-600">{{ number_format($statsKelurahan['final'] ?? 0, 0, ',', '.') }}</div>
                                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mt-1">Disetujui</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kartu 3: Kecamatan --}}
                <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 flex flex-col h-full">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center shrink-0">
                            <i data-lucide="building-2" class="w-5 h-5 text-indigo-500"></i>
                        </div>
                        <h2 class="text-sm font-black text-slate-900 leading-tight">Total di {{ label_wilayah() }}</h2>
                    </div>
                    
                    <div class="mb-6">
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Usulan Warga</div>
                        <div class="flex items-baseline gap-2">
                            <div class="text-4xl font-black text-slate-900">{{ $statsKecamatan['total'] }}</div>
                            <div class="text-xs font-semibold text-slate-500">Usulan</div>
                        </div>
                    </div>

                    <div class="mt-auto">
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">Total Anggaran</div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex-1">
                                <div class="text-xl font-black text-slate-900">{{ number_format($statsKecamatan['estimasi'], 0, ',', '.') }}</div>
                                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mt-1">Usulan</div>
                            </div>
                            
                            <div class="h-10 border-l-2 border-slate-200"></div>
                            
                            <div class="flex-1 text-right">
                                <div class="text-xl font-black text-indigo-600">{{ number_format($statsKecamatan['final'] ?? 0, 0, ',', '.') }}</div>
                                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mt-1">Disetujui</div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Tabel Riwayat Usulan (Full Width Card) --}}
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 md:p-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-xl font-black text-slate-900">Riwayat Usulan Terbaru</h2>
                        <p class="text-sm text-slate-500 mt-1">5 usulan terakhir yang Anda sampaikan pada siklus ini.</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('warga.usulan.input') }}" class="inline-flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white px-5 py-2.5 rounded-xl font-bold text-sm shadow-md transition">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i> Buat Usulan
                        </a>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50">
                                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider rounded-tl-lg">Kode</th>
                                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Usulan / Permasalahan</th>
                                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Anggaran Usulan</th>
                                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Anggaran Disetujui</th>
                                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Tanggal</th>
                                <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider rounded-tr-lg">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($usulanList as $u)
                                @php
                                    // Hitung Estimasi Warga (Prioritas dari input langsung, lalu Volume x Harga)
                                    $estimasi = $u->estimasi_harga_warga > 0 
                                        ? $u->estimasi_harga_warga 
                                        : ($u->volume_nilai * (($u->harga_satuan_min_snapshot + $u->harga_satuan_max_snapshot) / 2));
                                    
                                    // Hitung Total Disetujui Operator
                                    $disetujui = ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition group">
                                    <td class="py-4 px-4 align-top whitespace-nowrap">
                                        <a href="{{ route('cek-status.detail', $u->kode_ayo) }}" class="text-[11px] font-mono font-bold text-primary-600 bg-primary-50 border border-primary-100 px-2 py-1 rounded hover:bg-primary-100 transition">
                                            {{ $u->kode_ayo }}
                                        </a>
                                    </td>
                                    <td class="py-4 px-4 align-top">
                                        <div class="text-sm font-bold text-slate-800 line-clamp-1 group-hover:text-primary-600 transition">{{ $u->namaItemTampil() }}</div>
                                        <div class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">{{ $u->permasalahan }}</div>
                                    </td>
                                    <td class="py-4 px-4 align-top text-right whitespace-nowrap">
                                        <div class="text-sm font-bold text-slate-700">
                                            {{ $estimasi > 0 ? 'Rp ' . number_format($estimasi, 0, ',', '.') : '-' }}
                                        </div>
                                    </td>
                                    <td class="py-4 px-4 align-top text-right whitespace-nowrap">
                                        <div class="text-sm font-bold text-emerald-600">
                                            {{ $disetujui > 0 ? 'Rp ' . number_format($disetujui, 0, ',', '.') : '-' }}
                                        </div>
                                    </td>
                                    <td class="py-4 px-4 align-top whitespace-nowrap">
                                        <div class="text-xs font-medium text-slate-600">{{ $u->created_at->translatedFormat('d M Y') }}</div>
                                    </td>
                                    <td class="py-4 px-4 align-top whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold {{ status_warna_warga($u) }}">
                                            {{ status_label_warga($u) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center">
                                        <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                            <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
                                        </div>
                                        <p class="text-base font-bold text-slate-700">Belum ada usulan</p>
                                        <p class="text-sm text-slate-500 mt-1">Anda belum pernah membuat usulan pada siklus ini.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

</x-layouts.publik>