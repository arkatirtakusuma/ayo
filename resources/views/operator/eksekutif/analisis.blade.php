<x-layouts.operator title="Analisis AI — AYO" activeMenu="eksekutif-analisis">
    <div class="max-w-7xl mx-auto space-y-6">
        
        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-600 flex items-center justify-center text-white shadow-lg shadow-purple-600/30">
                    <i data-lucide="brain-circuit" class="w-5 h-5"></i>
                </div>
                Analisis AI Perencanaan
            </h1>
            <div class="flex items-center gap-3 mt-2 ml-1">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Evaluasi kualitas perencanaan dan penerjemahan aspirasi warga pada Tahun {{ $tahunAktif }}
                </p>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 dark:bg-white/5 text-[10px] font-bold text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-white/10">
                    <i data-lucide="clock" class="w-3 h-3"></i>
                    Terakhir Diperbarui: {{ $terakhirDiperbarui ? $terakhirDiperbarui->diffForHumans() : 'Belum Ada' }}
                </span>
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- SECTION 1: KUALITAS PERENCANAAN (Leaderboard)           --}}
        {{-- ======================================================== --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <div class="flex items-start justify-between mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="trophy" class="w-5 h-5 text-amber-500"></i>
                        Peringkat Kualitas Perencanaan (Form 1)
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Mengukur relevansi teks usulan warga terhadap Konsep/Tema Kelurahan menggunakan AI Semantic Search.</p>
                </div>
            </div>

            @if($totalDievaluasi > 0)
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                    <div class="bg-slate-50 dark:bg-white/5 rounded-xl p-4 text-center border border-slate-200 dark:border-white/10">
                        <div class="text-[10px] font-bold text-slate-500 uppercase mb-2">Skor AI Rata-Rata</div>
                        <div class="text-4xl font-extrabold {{ $avgSkor >= 80 ? 'text-emerald-600' : ($avgSkor >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $avgSkor }}%</div>
                    </div>
                    <div class="bg-emerald-50 dark:bg-emerald-500/10 rounded-xl p-4 border border-emerald-200 dark:border-emerald-500/20 text-center">
                        <div class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase mb-2">Sangat Relevan</div>
                        <div class="text-3xl font-extrabold text-emerald-700 dark:text-emerald-300">{{ $persenSangat }}%</div>
                    </div>
                    <div class="bg-amber-50 dark:bg-amber-500/10 rounded-xl p-4 border border-amber-200 dark:border-amber-500/20 text-center">
                        <div class="text-[10px] font-bold text-amber-700 dark:text-amber-400 uppercase mb-2">Cukup Relevan</div>
                        <div class="text-3xl font-extrabold text-amber-700 dark:text-amber-300">{{ $persenCukup }}%</div>
                    </div>
                    <div class="bg-red-50 dark:bg-red-500/10 rounded-xl p-4 border border-red-200 dark:border-red-500/20 text-center">
                        <div class="text-[10px] font-bold text-red-700 dark:text-red-400 uppercase mb-2">Kurang Relevan</div>
                        <div class="text-3xl font-extrabold text-red-700 dark:text-red-300">{{ $persenKurang }}%</div>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                            <tr>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase w-16 text-center">Rank</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase">Kelurahan</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">Skor Akhir</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">AI (50%)</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">Teks (25%)</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">Kampung (25%)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach($kualitas as $index => $kel)
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-black text-xs
                                            {{ $index == 0 ? 'bg-amber-100 text-amber-700 border border-amber-300' : '' }}
                                            {{ $index == 1 ? 'bg-slate-200 text-slate-700' : '' }}
                                            {{ $index == 2 ? 'bg-orange-100 text-orange-700' : '' }}
                                            {{ $index > 2 ? 'text-slate-500' : '' }}">
                                            {{ $index + 1 }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $kel->kelurahan }}</div>
                                        <div class="text-[10px] text-slate-500">{{ $kel->kecamatan }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="text-base font-black {{ $kel->skor_akhir >= 80 ? 'text-emerald-600' : ($kel->skor_akhir >= 60 ? 'text-amber-600' : 'text-red-600') }}">{{ $kel->skor_akhir }}%</span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-block px-2 py-1 rounded bg-indigo-50 text-indigo-700 text-xs font-bold border border-indigo-200">{{ $kel->skor_relevansi }}%</span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-block px-2 py-1 rounded bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">{{ $kel->skor_teks }}%</span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-block px-2 py-1 rounded bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200">{{ $kel->jml_kampung }} Kampung</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 bg-slate-50 dark:bg-white/[0.02] border border-slate-200 dark:border-white/10 rounded-xl p-5">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="help-circle" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-3">Bagaimana Angka Ini Dihitung?</h3>
                            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed mb-3">
                                Skor Akhir adalah nilai gabungan dari 3 komponen. Anggap saja seperti nilai rapor siswa yang diambil dari beberapa mata pelajaran:
                            </p>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div class="bg-white dark:bg-[#16171C] border border-indigo-200 dark:border-indigo-500/30 rounded-lg p-3">
                                    <div class="flex items-center gap-2 mb-1.5">
                                        <i data-lucide="sparkles" class="w-4 h-4 text-indigo-600"></i>
                                        <span class="text-xs font-bold text-indigo-700 dark:text-indigo-400">Relevansi AI (Bobot 50%)</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed">
                                        Mengukur seberapa nyambung isi <strong>Form 1 (Konsep Kelurahan)</strong> dengan <strong>Form 2 (Usulan Warga)</strong>. Jika warga usul "drainase" dan Form 1 membahas "drainase", skornya tinggi.
                                    </p>
                                </div>
                                <div class="bg-white dark:bg-[#16171C] border border-blue-200 dark:border-blue-500/30 rounded-lg p-3">
                                    <div class="flex items-center gap-2 mb-1.5">
                                        <i data-lucide="file-text" class="w-4 h-4 text-blue-600"></i>
                                        <span class="text-xs font-bold text-blue-700 dark:text-blue-400">Kelengkapan Teks (Bobot 25%)</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed">
                                        Cek apakah <strong>Tema Utama</strong> dan <strong>Lokasi Prioritas</strong> di Form 1 sudah diisi dengan lengkap. Kosong = 0%, lengkap = 100%.
                                    </p>
                                </div>
                                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-lg p-3">
                                    <div class="flex items-center gap-2 mb-1.5">
                                        <i data-lucide="home" class="w-4 h-4 text-slate-600"></i>
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Partisipasi Kampung (Bobot 25%)</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed">
                                        Semakin banyak kampung yang mengisi konsep (ideal: 5 kampung), semakin tinggi skornya. Menunjukkan kelurahan aktif menggerakkan warganya.
                                    </p>
                                </div>
                            </div>
                            <div class="mt-4 pt-3 border-t border-slate-200 dark:border-white/10 flex items-start gap-2">
                                <i data-lucide="info" class="w-3.5 h-3.5 text-amber-500 flex-shrink-0 mt-0.5"></i>
                                <p class="text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed">
                                    <strong>Contoh:</strong> Kelurahan A punya Skor AI 90%, Teks 100%, dan 3 Kampung (60%). Maka Skor Akhir = (90 × 0.5) + (100 × 0.25) + (60 × 0.25) = <strong class="text-emerald-600">85%</strong>.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-12 text-center bg-slate-50 dark:bg-white/[0.02] rounded-xl border border-dashed border-slate-200 dark:border-white/10">
                    <div class="w-16 h-16 bg-slate-100 dark:bg-white/5 text-slate-400 rounded-full flex items-center justify-center mb-4">
                        <i data-lucide="sparkles" class="w-8 h-8"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Belum Ada Analisis</h3>
                    <p class="text-sm text-slate-500 mt-1 max-w-md">Data relevansi Form 1 vs Form 2 belum tersedia. Minta Koordinator Bappeda untuk menjalankan analisis di menu <strong>Kualitas Perencanaan</strong> terlebih dahulu.</p>
                </div>
            @endif
        </div>

        {{-- ======================================================== --}}
        {{-- SECTION 2: PENERJEMAHAN ASPIRASI KE SASARAN            --}}
        {{-- ======================================================== --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <div class="flex items-start justify-between mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="compass" class="w-5 h-5 text-indigo-500"></i>
                        Penerjemahan Aspirasi Warga ke Sasaran RPJMD
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">
                        AI mencocokkan teks usulan dengan Definisi Operasional & Keywords Sasaran. Total {{ number_format($totalUsulanAll) }} usulan warga.
                    </p>
                </div>
            </div>

            <div class="space-y-4">
                @foreach($sasaranStats as $sasaran)
                    <div class="p-4 rounded-xl border border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                        <div class="flex items-start justify-between gap-4 mb-2">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <i data-lucide="target" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider mb-1">Sasaran</div>
                                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200 leading-snug">{{ $sasaran->nama }}</div>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-xl font-extrabold text-blue-600 dark:text-blue-400">{{ $sasaran->persen_ai }}%</div>
                                <div class="text-[10px] text-slate-500">{{ $sasaran->total_usulan_ai }} usulan</div>
                            </div>
                        </div>
                        <div class="w-full bg-slate-200 dark:bg-white/10 h-2 rounded-full overflow-hidden mt-1">
                            <div class="h-full bg-gradient-to-r from-blue-400 to-blue-600 rounded-full" style="width: {{ min(100, $sasaran->persen_ai) }}%"></div>
                        </div>
                    </div>
                @endforeach

                {{-- Card Khusus: Belum Terpetakan --}}
                @if($usulanBelumTerpetakan > 0)
                    <div class="p-4 rounded-xl border border-dashed border-amber-300 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/5 mt-6">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider mb-1">Belum Terpetakan</div>
                                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200 leading-snug">
                                        Usulan yang belum memiliki kecocokan teks dengan Sasaran manapun.
                                    </div>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-xl font-extrabold text-amber-600 dark:text-amber-400">{{ $persenBelumTerpetakan }}%</div>
                                <div class="text-[10px] text-slate-500">{{ $usulanBelumTerpetakan }} usulan</div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- SECTION 3: KUALITAS KONSEP KAMPUNG                      --}}
        {{-- ======================================================== --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <div class="flex items-start justify-between mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="home" class="w-5 h-5 text-rose-500"></i>
                        Analisis Kualitas Konsep Kampung
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">
                        AI menilai seberapa detail isian kampung dan seberapa nyambung dengan tema kelurahan.
                    </p>
                </div>
            </div>

            @if($kualitasKampung->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="bg-slate-50 dark:bg-white/5 rounded-xl p-4 border border-slate-200 dark:border-white/10 text-center">
                        <div class="text-[10px] font-bold text-slate-500 uppercase mb-1">Rata-Rata Kualitas Isian</div>
                        <div class="text-4xl font-extrabold {{ $rataKualitasKampung >= 70 ? 'text-emerald-600' : ($rataKualitasKampung >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $rataKualitasKampung }}%</div>
                    </div>
                    <div class="bg-rose-50 dark:bg-rose-500/10 rounded-xl p-4 border border-rose-200 dark:border-rose-500/20 text-center">
                        <div class="text-[10px] font-bold text-rose-700 dark:text-rose-400 uppercase mb-1">Perlu Perbaikan (Skor < 60)</div>
                        <div class="text-4xl font-extrabold text-rose-700 dark:text-rose-300">{{ $kampungAsalAsalan }}</div>
                        <div class="text-[10px] text-rose-600 dark:text-rose-400 mt-1">Kampung terindikasi isian asal-asalan</div>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10 max-h-[400px]">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10 sticky top-0">
                            <tr>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase">Kampung / Kelurahan</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">Kualitas</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">Keselarasan</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase">Catatan AI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach($kualitasKampung as $kampung)
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <td class="px-4 py-3">
                                        <div class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $kampung->kampung }}</div>
                                        <div class="text-[10px] text-slate-500">Kel. {{ $kampung->kelurahan }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-block px-2 py-1 rounded text-xs font-bold {{ $kampung->skor_kualitas >= 70 ? 'bg-emerald-100 text-emerald-700' : ($kampung->skor_kualitas >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                            {{ $kampung->skor_kualitas }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-block px-2 py-1 rounded text-xs font-bold {{ $kampung->skor_keselarasan >= 70 ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $kampung->skor_keselarasan }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-xs text-slate-600 dark:text-slate-400 italic">"{{ $kampung->catatan }}"</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-8 text-center bg-slate-50 dark:bg-white/[0.02] rounded-xl border border-dashed border-slate-200 dark:border-white/10">
                    <p class="text-sm text-slate-500">Belum ada data kampung yang dianalisis. Minta Admin menjalankan command analisis terlebih dahulu.</p>
                </div>
            @endif
        </div>

    </div>
</x-layouts.operator>