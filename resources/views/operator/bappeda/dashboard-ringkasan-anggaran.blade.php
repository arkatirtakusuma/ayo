<x-layouts.operator title="Ringkasan Anggaran — AYO" activeMenu="dashboard-bappeda">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Ringkasan Anggaran Musrenbang</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Distribusi alokasi anggaran usulan warga berdasarkan kewenangan pelaksana pada Tahun Anggaran <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.
        </p>
    </div>

    {{-- KPI CARDS (Clean Style) --}}
    <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr_2fr] gap-4 mb-8">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="files" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[10px] text-slate-500 dark:text-slate-400 font-bold mb-0.5 uppercase tracking-wider">TOTAL USULAN</div>
                    <div class="text-xl font-bold text-slate-900 dark:text-white truncate">{{ number_format($globalStats['totalUsulan']) }}</div>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="users" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mb-1 uppercase tracking-wider">TOTAL ESTIMASI WARGA</div>
                    <div class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white truncate">
                        <span class="text-sm font-medium">Rp</span> {{ number_format($globalStats['totalEstimasi'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-5 flex flex-col justify-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="wallet" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mb-1 uppercase tracking-wider">TOTAL ANGGARAN (FORM)</div>
                    <div class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white truncate">
                        <span class="text-sm font-medium">Rp</span> {{ number_format($globalStats['totalPagu'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CHART BAR KATEGORI --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm mb-8">
        <h2 class="text-lg font-bold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
            <i data-lucide="bar-chart-2" class="w-5 h-5 text-primary-500"></i> Perbandingan Anggaran per Kategori
        </h2>
        <div class="relative h-72 w-full">
            <canvas id="chartKategori"></canvas>
        </div>
    </div>

    {{-- TABEL KATEGORI ANGGARAN --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden mb-8">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="layers" class="w-5 h-5 text-primary-500"></i> Ringkasan Anggaran Musrenbang
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">Kategori</th>
                        <th class="text-right px-6 py-3 font-semibold">Jumlah Usulan</th>
                        <th class="text-right px-6 py-3 font-semibold">Estimasi Warga (Rp)</th>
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

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const canvasKat = document.getElementById('chartKategori');
                if (canvasKat && typeof Chart !== 'undefined') {
                    new Chart(canvasKat.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: ['I. Pagu {{ label_kelurahan() }}', 'II.a. Kew. {{ label_wilayah() }}', 'II.b. Kew. SKPD', 'III. Luar Pagu', 'IV. Luar Kamus', 'V. Rekap Kota', '0. Belum Diputuskan'],
                            datasets: [
                                {
                                    label: 'Estimasi Warga (Rp)',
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