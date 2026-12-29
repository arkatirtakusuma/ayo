<x-layouts.operator title="Dashboard Bappeda — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="dashboard-bappeda">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Dashboard Monitoring Bappeda</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Pergerakan usulan Musrenbang pada Tahun Anggaran <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.
        </p>
    </div>

    {{-- ========== CHART BAR KATEGORI ========== --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm mb-8">
        <h2 class="text-lg font-bold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
            <i data-lucide="bar-chart-2" class="w-5 h-5 text-primary-500"></i> Perbandingan Anggaran per Kategori
        </h2>
        <div class="relative h-72 w-full">
            <canvas id="chartKategori"></canvas>
        </div>
    </div>

    {{-- ========== TABEL KATEGORI ANGGARAN ========== --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden mb-8">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="layers" class="w-5 h-5 text-primary-500"></i>
                Ringkasan Anggaran Musrenbang
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">Kategori</th>
                        <th class="text-right px-6 py-3 font-semibold">Jumlah Usulan</th>
                        <th class="text-right px-6 py-3 font-semibold">Usulan Pendanaan (Rp)</th>
                        <th class="text-right px-6 py-3 font-semibold">Pagu Disetujui (Rp)</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    {{-- Kategori I --}}
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                        <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">I. Pagu {{ label_kelurahan() }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kategoriAnggaran['I']['jumlah']) }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kategoriAnggaran['I']['estimasi'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($kategoriAnggaran['I']['disetujui'], 0, ',', '.') }}</td>
                        <td class="px-6 md:px-8 py-3 text-right"><a href="{{ route('dashboard.kategori-anggaran-global', 'I') }}" class="text-xs font-semibold bg-primary-600 text-white px-3 py-1.5 rounded-lg">Detail</a></td>
                    </tr>
                    {{-- Kategori II.a --}}
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                        <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">II.a. Kewenangan {{ label_wilayah() }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kategoriAnggaran['IIa']['jumlah']) }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kategoriAnggaran['IIa']['estimasi'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($kategoriAnggaran['IIa']['disetujui'], 0, ',', '.') }}</td>
                        <td class="px-6 md:px-8 py-3 text-right"><a href="{{ route('dashboard.kategori-anggaran-global', 'IIa') }}" class="text-xs font-semibold bg-primary-600 text-white px-3 py-1.5 rounded-lg">Detail</a></td>
                    </tr>
                    {{-- Kategori II.b --}}
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                        <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">II.b. Kewenangan SKPD</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kategoriAnggaran['IIb']['jumlah']) }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kategoriAnggaran['IIb']['estimasi'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($kategoriAnggaran['IIb']['disetujui'], 0, ',', '.') }}</td>
                        <td class="px-6 md:px-8 py-3 text-right"><a href="{{ route('dashboard.kategori-anggaran-global', 'IIb') }}" class="text-xs font-semibold bg-primary-600 text-white px-3 py-1.5 rounded-lg">Detail</a></td>
                    </tr>
                    {{-- Kategori III --}}
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                        <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">III. Luar Pagu Musrenbang</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kategoriAnggaran['III']['jumlah']) }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kategoriAnggaran['III']['estimasi'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($kategoriAnggaran['III']['disetujui'], 0, ',', '.') }}</td>
                        <td class="px-6 md:px-8 py-3 text-right"><a href="{{ route('dashboard.kategori-anggaran-global', 'III') }}" class="text-xs font-semibold bg-primary-600 text-white px-3 py-1.5 rounded-lg">Detail</a></td>
                    </tr>
                    {{-- Kategori IV --}}
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                        <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">IV. Luar Kamus</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kategoriAnggaran['IV']['jumlah']) }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kategoriAnggaran['IV']['estimasi'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($kategoriAnggaran['IV']['disetujui'], 0, ',', '.') }}</td>
                        <td class="px-6 md:px-8 py-3 text-right"><a href="{{ route('dashboard.kategori-anggaran-global', 'IV') }}" class="text-xs font-semibold bg-primary-600 text-white px-3 py-1.5 rounded-lg">Detail</a></td>
                    </tr>
                    {{-- Kategori V --}}
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                        <td class="px-6 md:px-8 py-3 font-semibold text-slate-900 dark:text-white">V. Rekap {{ label_wilayah_induk() }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kategoriAnggaran['V']['jumlah']) }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kategoriAnggaran['V']['estimasi'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($kategoriAnggaran['V']['disetujui'], 0, ',', '.') }}</td>
                        <td class="px-6 md:px-8 py-3 text-right"><a href="{{ route('dashboard.kategori-anggaran-global', 'V') }}" class="text-xs font-semibold bg-primary-600 text-white px-3 py-1.5 rounded-lg">Detail</a></td>
                    </tr>
                    {{-- Kategori 0 --}}
                    <tr class="bg-slate-50 dark:bg-white/[0.02]">
                        <td class="px-6 md:px-8 py-3 font-semibold text-slate-500 italic">0. Belum Diputuskan</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kategoriAnggaran['0']['jumlah']) }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kategoriAnggaran['0']['estimasi'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3 text-right font-mono text-slate-400">-</td>
                        <td class="px-6 md:px-8 py-3 text-right"><a href="{{ route('dashboard.kategori-anggaran-global', '0') }}" class="text-xs font-semibold bg-slate-500 text-white px-3 py-1.5 rounded-lg">Detail</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ========== TABEL PERGERAKAN PER KECAMATAN ========== --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="map" class="w-5 h-5 text-orange-500"></i> Pergerakan per {{ label_wilayah() }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $perKecamatan->total() }} {{ label_wilayah_lower() }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">{{ label_wilayah() }}</th>
                        <th class="text-right px-6 py-3 font-semibold">Total Usulan</th>
                        <th class="text-right px-6 py-3 font-semibold">Estimasi Anggaran (Rp)</th>
                        <th class="text-right px-6 py-3 font-semibold">Alokasi Anggaran(Rp)</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($perKecamatan as $kec)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                            <td class="px-6 md:px-8 py-3"><a href="{{ route('dashboard.kecamatan', $kec->id) }}" class="font-semibold text-slate-900 dark:text-white hover:text-primary-600">{{ $kec->nama }}</a></td>
                            <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($kec->total_usulan) }}</td>
                            <td class="px-6 py-3 text-right font-mono text-slate-500">{{ number_format($kec->total_anggaran_usulan ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($kec->total_anggaran_disetujui ?? 0, 0, ',', '.') }}</td>
                            <td class="px-6 md:px-8 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('dashboard.kecamatan', $kec->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 transition"><i data-lucide="eye" class="w-3.5 h-3.5"></i> Detail</a>
                                    <a href="{{ route('dashboard.print.form3', $kec->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition"><i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 3</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">Belum ada data kecamatan untuk tahun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($perKecamatan->hasPages())<div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">{{ $perKecamatan->links() }}</div>@endif
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // ✅ CHART KATEGORI
                const canvasKat = document.getElementById('chartKategori');
                if (canvasKat && typeof Chart !== 'undefined') {
                    new Chart(canvasKat.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: ['I. Pagu {{ label_kelurahan() }}', 'II.a. Kew. {{ label_wilayah() }}', 'II.b. Kew. SKPD', 'III. Luar Pagu', 'IV. Luar Kamus', 'V. Rekap Kota', '0. Belum Diputuskan'],
                            datasets: [
                                {
                                    label: 'Estimasi Anggaran (Rp)',
                                    data: [
                                        {{ $kategoriAnggaran['I']['estimasi'] }}, {{ $kategoriAnggaran['IIa']['estimasi'] }}, {{ $kategoriAnggaran['IIb']['estimasi'] }}, 
                                        {{ $kategoriAnggaran['III']['estimasi'] }}, {{ $kategoriAnggaran['IV']['estimasi'] }}, {{ $kategoriAnggaran['V']['estimasi'] }}, {{ $kategoriAnggaran['0']['estimasi'] }}
                                    ],
                                    backgroundColor: '#10B981',
                                    borderRadius: 4
                                },
                                {
                                    label: 'Pagu Disetujui (Rp)',
                                    data: [
                                        {{ $kategoriAnggaran['I']['disetujui'] }}, {{ $kategoriAnggaran['IIa']['disetujui'] }}, {{ $kategoriAnggaran['IIb']['disetujui'] }}, 
                                        {{ $kategoriAnggaran['III']['disetujui'] }}, {{ $kategoriAnggaran['IV']['disetujui'] }}, {{ $kategoriAnggaran['V']['disetujui'] }}, {{ $kategoriAnggaran['0']['disetujui'] }}
                                    ],
                                    backgroundColor: '#3B82F6',
                                    borderRadius: 4
                                }
                            ]
                        },
                        options: {
                            responsive: true, maintainAspectRatio: false,
                            plugins: { legend: { position: 'top' } },
                            scales: { y: { beginAtZero: true, ticks: { callback: function(value) { return 'Rp ' + (value/1000000).toFixed(0) + 'Jt'; } } } }
                        }
                    });
                }
                if (window.lucide) lucide.createIcons();
            });
        </script>
    @endpush
</x-layouts.operator>