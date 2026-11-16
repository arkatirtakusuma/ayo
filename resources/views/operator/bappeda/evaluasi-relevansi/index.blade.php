<x-layouts.operator title="Kualitas Perencanaan — Bappeda" active-menu="evaluasi-relevansi">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Kualitas Perencanaan Wilayah</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Mengukur relevansi usulan warga (Form 2) terhadap Konsep/Tema (Form 1) di setiap kelurahan untuk Tahun {{ $tahunAktif }}.
        </p>
    </div>

    @if (session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl p-5 shadow-sm">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                </div>
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Usulan Dievaluasi</div>
            </div>
            <div class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $totalEvaluasi }}</div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl p-5 shadow-sm">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                    <i data-lucide="target" class="w-4 h-4"></i>
                </div>
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Skor Rata-Rata Global</div>
            </div>
            <div id="global-avg-card" class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $globalAvg }}%</div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl p-5 shadow-sm">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-500/10 flex items-center justify-center text-purple-600 dark:text-purple-400">
                    <i data-lucide="book-open" class="w-4 h-4"></i>
                </div>
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total {{ label_kelurahan() }}</div>
            </div>
            <div class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $konseps->count() }}</div>
        </div>
    </div>

    {{-- Info Box --}}
    <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-xl p-4 mb-6 flex items-start gap-3">
        <i data-lucide="info" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
        <div class="text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
            <strong>Catatan:</strong> Fitur ini melakukan analisis AI secara on-demand. Anda bisa menekan tombol <em>Analisis</em> berulang kali untuk memperbarui hasil jika ada perubahan data usulan atau konsep.
            <br><strong>Skor:</strong> <span class="text-emerald-700 dark:text-emerald-400 font-bold">≥80% Sangat Relevan</span>, <span class="text-amber-700 dark:text-amber-400 font-bold">50-79% Cukup</span>, <span class="text-red-700 dark:text-red-400 font-bold">&lt;50% Kurang</span>.
        </div>
    </div>

    {{-- Tabel --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase w-16">No</th>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase">{{ label_kelurahan() }}</th>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase">{{ label_wilayah() }}</th>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase text-center">Usulan</th>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase text-center">Dievaluasi</th>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase text-center">Skor Rata-Rata</th>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase text-right w-64">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($konseps as $index => $k)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition" id="row-{{ $k->id }}">
                            <td class="px-4 py-4 text-sm font-bold text-slate-500">{{ $index + 1 }}</td>
                            <td class="px-4 py-4">
                                <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $k->wilayah->nama ?? '-' }}</div>
                                
                                {{-- TANGGAL TERAKHIR DIPERBARUI --}}
                                <div class="mt-1 space-y-0.5">
                                    <div class="text-[10px] text-slate-500">
                                        Relevansi:<br><span id="last-relevansi-{{ $k->id }}" class="font-semibold text-slate-700 dark:text-slate-300">
                                            {{ $k->last_relevansi_at ? \Carbon\Carbon::parse($k->last_relevansi_at)->translatedFormat('d M Y, H:i') : 'Belum pernah' }}
                                        </span>
                                    </div>
                                    <div class="text-[10px] text-slate-500">
                                        Sinkronisasi:<br><span id="last-sinkronisasi-{{ $k->id }}" class="font-semibold text-slate-700 dark:text-slate-300">
                                            {{ $k->last_sinkronisasi_at ? \Carbon\Carbon::parse($k->last_sinkronisasi_at)->translatedFormat('d M Y, H:i') : 'Belum pernah' }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs text-slate-600 dark:text-slate-400">
                                {{ $k->wilayah->induk->nama ?? '-' }}
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="text-sm font-bold text-slate-700 dark:text-slate-300">{{ $k->total_usulan }}</span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span id="eval-count-{{ $k->id }}" class="text-sm font-bold {{ $k->sudah_dievaluasi > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                    {{ $k->sudah_dievaluasi }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span id="avg-skor-{{ $k->id }}" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold
                                    @if($k->avg_skor >= 80) bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400
                                    @elseif($k->avg_skor >= 50) bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400
                                    @elseif($k->avg_skor > 0) bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400
                                    @else bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400
                                    @endif">
                                    {{ $k->avg_skor > 0 ? $k->avg_skor . '%' : '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    {{-- TOMBOL RELEVANSI (Dinamis) --}}
                                    <button type="button" 
                                            id="btn-{{ $k->id }}"
                                            onclick="analisisKelurahan({{ $k->id }}, this)"
                                            data-has-eval="{{ $k->sudah_dievaluasi > 0 ? '1' : '0' }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 text-xs font-semibold transition shadow-sm disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap">
                                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                        <span class="btn-text">{{ $k->sudah_dievaluasi > 0 ? 'Analisis Ulang' : 'Analisis Relevansi' }}</span>
                                    </button>

                                    {{-- TOMBOL SINKRONISASI (Dinamis) --}}
                                    <button type="button" 
                                            id="btn-sync-{{ $k->id }}"
                                            onclick="sinkronisasiAi({{ $k->id }}, this)"
                                            data-has-sync="{{ $k->last_sinkronisasi_at ? '1' : '0' }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white px-3 py-1.5 text-xs font-semibold transition shadow-sm disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap">
                                        <i data-lucide="cpu" class="w-3.5 h-3.5"></i>
                                        <span class="btn-text">{{ $k->last_sinkronisasi_at ? 'Sinkronisasi Ulang' : 'Sinkronisasi AI' }}</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                                Belum ada Konsep {{ label_kelurahan() }} untuk tahun {{ $tahunAktif }}. Pastikan Form 1 sudah diisi oleh Operator Kelurahan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @push('scripts')
    <script>
        async function analisisKelurahan(konsepId, btn) {
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i><span>Memproses...</span>';
            if (window.lucide) lucide.createIcons();

            try {
                const res = await fetch(`/operator/bappeda/evaluasi-relevansi/${konsepId}/analisis`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await res.json();

                if (data.success) {
                    // 1. Update badge jumlah evaluasi
                    const evalCountEl = document.getElementById(`eval-count-${konsepId}`);
                    if (evalCountEl) {
                        evalCountEl.innerText = data.berhasil;
                        evalCountEl.classList.add('text-emerald-600', 'dark:text-emerald-400');
                        evalCountEl.classList.remove('text-slate-400');
                    }

                    // 2. Update badge skor
                    const skorEl = document.getElementById(`avg-skor-${konsepId}`);
                    if (skorEl) {
                        skorEl.innerText = data.avg_skor + '%';
                        skorEl.className = 'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold';
                        if (data.avg_skor >= 80) skorEl.classList.add('bg-emerald-100', 'text-emerald-700', 'dark:bg-emerald-500/20', 'dark:text-emerald-400');
                        else if (data.avg_skor >= 50) skorEl.classList.add('bg-amber-100', 'text-amber-700', 'dark:bg-amber-500/20', 'dark:text-amber-400');
                        else if (data.avg_skor > 0) skorEl.classList.add('bg-red-100', 'text-red-700', 'dark:bg-red-500/20', 'dark:text-red-400');
                        else skorEl.classList.add('bg-slate-100', 'text-slate-500', 'dark:bg-white/10', 'dark:text-slate-400');
                    }

                    // 3. Update tanggal Relevansi
                    const lastRelevansiEl = document.getElementById(`last-relevansi-${konsepId}`);
                    if (lastRelevansiEl && data.last_relevansi_at) {
                        lastRelevansiEl.innerText = data.last_relevansi_at;
                    }

                    // 4. Ubah tombol jadi "Analisis Ulang"
                    btn.setAttribute('data-has-eval', '1');
                    btn.innerHTML = '<i data-lucide="sparkles" class="w-3.5 h-3.5"></i><span class="btn-text">Analisis Ulang</span>';

                    // 5. Update Global Average
                    if (data.global_avg !== undefined) {
                        document.getElementById('global-avg-card').innerText = data.global_avg + '%';
                    }

                    // 6. TAMPILKAN ALERT SUKSES
                    alert(data.message);

                } else {
                    alert('Gagal: ' + data.message);
                }
            } catch (err) {
                console.error(err);
                alert('Terjadi kesalahan koneksi.');
            } finally {
                btn.disabled = false;
                if (window.lucide) lucide.createIcons();
            }
        }

        async function sinkronisasiAi(konsepId, btn) {
            if (!confirm('Proses ini akan memetakan Sasaran RPJMD dan menilai kualitas kampung. Lanjutkan?')) return;

            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i><span>Memproses...</span>';
            if (window.lucide) lucide.createIcons();

            try {
                const res = await fetch(`/operator/bappeda/evaluasi-relevansi/${konsepId}/sinkronisasi-ai`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await res.json();

                if (data.success) {
                    alert(data.message);

                    // Update tanggal Sinkronisasi
                    if (data.last_sinkronisasi_at) {
                        document.getElementById(`last-sinkronisasi-${konsepId}`).innerText = data.last_sinkronisasi_at;
                    }

                    // Ubah tombol jadi "Sinkronisasi Ulang"
                    btn.setAttribute('data-has-sync', '1');
                    btn.innerHTML = '<i data-lucide="cpu" class="w-3.5 h-3.5"></i><span class="btn-text">Sinkronisasi Ulang</span>';
                } else {
                    alert('Gagal: ' + data.message);
                }
            } catch (err) {
                console.error(err);
                // Jika timeout, beri tahu user tapi jangan stuck
                alert('Proses memakan waktu lama atau koneksi terputus. Silakan refresh halaman untuk melihat hasil terbaru.');
            } finally {
                // APAPUN YANG TERJADI, KEMBALIKAN TOMBOL KE SEMULA
                btn.disabled = false;
                if (btn.innerHTML.includes('Memproses')) {
                    btn.innerHTML = originalHtml; // Kembalikan ke teks awal jika gagal
                }
                if (window.lucide) lucide.createIcons();
            }
        }
    </script>
    @endpush
</x-layouts.operator>