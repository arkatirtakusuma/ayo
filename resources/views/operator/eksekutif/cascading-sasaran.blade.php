<x-layouts.operator title="Detail Sasaran — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="eksekutif-cascading">
    <div class="max-w-5xl mx-auto space-y-6 pb-12">
        
        {{-- Header --}}
        <div class="mb-6">
            <a href="{{ route('eksekutif.cascading-alignment') }}" class="inline-flex items-center gap-2 text-sm font-bold text-slate-500 hover:text-indigo-600 transition mb-4">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Ringkasan
            </a>
            <div class="text-[11px] font-bold text-indigo-600 uppercase tracking-widest mb-1">Sasaran RPJMD</div>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white leading-tight">{{ $sasaran->nama }}</h1>
        </div>

        {{-- INFO BOX: PENJELASAN HALAMAN --}}
        <div class="bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 rounded-2xl p-5 flex items-start gap-4">
            <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center flex-shrink-0 text-indigo-600 dark:text-indigo-400">
                <i data-lucide="help-circle" class="w-5 h-5"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-indigo-900 dark:text-indigo-200 mb-1">Apa yang Diukur di Halaman Ini?</h3>
                <p class="text-xs text-indigo-800/80 dark:text-indigo-300/80 leading-relaxed">
                    Halaman ini menunjukkan seberapa besar dukungan wilayah terhadap <strong>Sasaran RPJMD</strong> ini. Terdapat dua bentuk dukungan yang dihitung oleh sistem AI:
                </p>
                <ul class="list-disc list-inside mt-2 text-xs text-indigo-800/80 dark:text-indigo-300/80 space-y-1">
                    <li><strong>Dukungan Konsep (Form 1):</strong> Berapa banyak Kelurahan yang tema perencanaannya sejalan dengan Sasaran ini.</li>
                    <li><strong>Dukungan Warga (Form 2):</strong> Total <strong>{{ $totalUsulanSasaran }} usulan warga</strong> yang secara spesifik membahas isu dalam Sasaran ini.</li>
                </ul>
            </div>
        </div>

        {{-- Info Tujuan & Misi --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl p-5">
                <h3 class="text-sm font-bold text-slate-700 dark:text-slate-300 mb-3 flex items-center gap-2">
                    <i data-lucide="compass" class="w-4 h-4 text-indigo-500"></i> Mendukung Tujuan:
                </h3>
                <ol class="list-decimal list-inside space-y-1 text-sm text-slate-600 dark:text-slate-400">
                    @forelse($sasaran->parents as $tujuan)
                        <li>{{ $tujuan->nama }}</li>
                    @empty
                        <li class="italic list-none text-slate-400">Belum ada Tujuan terhubung.</li>
                    @endforelse
                </ol>
            </div>
            <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl p-5">
                <h3 class="text-sm font-bold text-slate-700 dark:text-slate-300 mb-3 flex items-center gap-2">
                    <i data-lucide="flag" class="w-4 h-4 text-rose-500"></i> Mendukung Misi:
                </h3>
                <ol class="list-decimal list-inside space-y-1 text-sm text-slate-600 dark:text-slate-400">
                    @php
                        $misis = collect();
                        foreach($sasaran->parents as $tujuan) {
                            foreach($tujuan->parents as $misi) { $misis->push($misi); }
                        }
                    @endphp
                    @forelse($misis->unique('id') as $misi)
                        <li>{{ $misi->nama }}</li>
                    @empty
                        <li class="italic list-none text-slate-400">Belum ada Misi terhubung.</li>
                    @endforelse
                </ol>
            </div>
        </div>

        {{-- Tabel Kelurahan (DENGAN RINGKASAN & PAGINATION) --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm overflow-hidden mt-6">
            
            {{-- HEADER TABEL --}}
            <div class="p-4 border-b border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-200">Sebaran Dukungan {{ label_kelurahan() }}</h2>
                
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-200">
                        <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
                        {{ $totalKelurahanSasaran }} Kelurahan
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">
                        <i data-lucide="message-square" class="w-3.5 h-3.5"></i>
                        {{ $totalUsulanSasaran }} Usulan Warga
                    </span>
                </div>
            </div>

            @if($kelurahans->isEmpty())
                <div class="p-8 text-center">
                    <div class="w-16 h-16 bg-amber-50 dark:bg-amber-500/10 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i data-lucide="alert-circle" class="w-8 h-8 text-amber-500"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-1">Belum Ada Konsep Kelurahan</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">Tema Utama {{ label_kelurahan() }} belum dipetakan ke Sasaran ini. Silakan minta Operator Bappeda menjalankan fitur <strong>Sinkronisasi AI</strong> di menu Kualitas Perencanaan.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                            <tr>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center w-16">Rank</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase">{{ label_kelurahan() }}</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center">Skor AI</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center">{{ label_kampung() }}</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center">Usulan Warga</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center w-32">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach($kelurahans as $index => $kel)
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <td class="px-5 py-4 text-center">
                                        {{-- Nomor urut berdasarkan halaman --}}
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full font-black text-[11px] {{ $index == 0 && $kelurahans->currentPage() == 1 ? 'bg-amber-100 text-amber-700 border border-amber-300' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $kelurahans->firstItem() + $index }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $kel->wilayah->nama ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-500">Kec. {{ $kel->wilayah->induk->nama ?? '-' }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 text-xs font-bold border border-indigo-200">
                                            {{ $kel->ai_skor_sasaran }}%
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center text-sm font-bold text-slate-700">
                                        {{ $kel->kampung_count }}
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">
                                            {{ $kel->total_usulan_sasaran }} Usulan
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <a href="{{ route('eksekutif.cascading-kelurahan', $kel->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition">
                                            Lihat {{ label_kampung() }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- PAGINATION LINKS --}}
                <div class="p-4 border-t border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                    {{ $kelurahans->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.operator>