<x-layouts.operator title="Dashboard Bappeda — AYO" activeMenu="dashboard-bappeda">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Dashboard Monitoring Bappeda</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Pergerakan usulan Musrenbang pada Tahun Anggaran
            <strong class="text-slate-700 dark:text-slate-300">{{ $tahunAktif }}</strong>.
        </p>
    </div>

    {{-- ========== KPI CARDS ========== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        {{-- Card Total Usulan (Proporsi 1/5) --}}
        <div class="lg:col-span-1 md:col-span-1 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-lg relative overflow-hidden group">
            <div class="absolute -right-6 -top-6 w-24 h-24 bg-white/10 rounded-full blur-xl group-hover:scale-150 transition-transform"></div>
            <div class="relative z-10 flex flex-col justify-between h-full">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-blue-100 uppercase tracking-widest mb-1">Total Usulan</p>
                        <h3 class="text-3xl font-extrabold leading-tight">{{ number_format($totalUsulan) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-white/20 backdrop-blur flex items-center justify-center flex-shrink-0">
                        <i data-lucide="files" class="w-5 h-5 text-white"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card Anggaran Diusulkan (Proporsi 2/5 + Warna Amber) --}}
        <div class="lg:col-span-2 md:col-span-1 bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-5 text-white shadow-lg relative overflow-hidden group">
            <div class="absolute -right-6 -top-6 w-24 h-24 bg-white/10 rounded-full blur-xl group-hover:scale-150 transition-transform"></div>
            <div class="relative z-10 flex flex-col justify-between h-full">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-amber-100 uppercase tracking-widest mb-1">Anggaran Diusulkan</p>
                        <h3 class="text-2xl sm:text-3xl font-extrabold whitespace-nowrap overflow-hidden text-ellipsis mt-1">
                            <span class="text-lg font-medium">Rp</span> {{ number_format($totalAnggaranUsulan, 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-white/20 backdrop-blur flex items-center justify-center flex-shrink-0">
                        <i data-lucide="calculator" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card Anggaran Disetujui (Proporsi 2/5 + Warna Emerald) --}}
        <div class="lg:col-span-2 md:col-span-2 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl p-5 text-white shadow-lg relative overflow-hidden group">
            <div class="absolute -right-6 -top-6 w-24 h-24 bg-white/10 rounded-full blur-xl group-hover:scale-150 transition-transform"></div>
            <div class="relative z-10 flex flex-col justify-between h-full">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-emerald-100 uppercase tracking-widest mb-1">Anggaran Disetujui</p>
                        <h3 class="text-2xl sm:text-3xl font-extrabold whitespace-nowrap overflow-hidden text-ellipsis mt-1">
                            <span class="text-lg font-medium">Rp</span> {{ number_format($totalAnggaranDisetujui, 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-white/20 backdrop-blur flex items-center justify-center flex-shrink-0">
                        <i data-lucide="wallet" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ========== BAR CHART STATUS — SKEMA A: ALUR 5 FASE WARNA ========== --}}
    @php
        $statusOrder = [
            // FASE 1 — MAJU (biru muda → ungu)
            'USULAN_BARU'               => ['label' => 'Usulan Baru',               'color' => '#dbeafe', 'text' => 'dark'],
            'DIVERIFIKASI'              => ['label' => 'Diverifikasi',              'color' => '#93c5fd', 'text' => 'dark'],
            'DITERUSKAN_KE_KECAMATAN'   => ['label' => 'Diteruskan ke ' . label_wilayah(), 'color' => '#60a5fa', 'text' => 'white'],
            'KEWENANGAN_KELURAHAN'      => ['label' => 'Kewenangan ' . label_kelurahan(),      'color' => '#3b82f6', 'text' => 'white'],
            'KEWENANGAN_KECAMATAN'      => ['label' => 'Kewenangan ' . label_wilayah(),      'color' => '#2563eb', 'text' => 'white'],
            'DITERUSKAN_KE_SKPD'        => ['label' => 'Diteruskan ke SKPD',        'color' => '#4f46e5', 'text' => 'white'],
            'DITINDAKLANJUTI'           => ['label' => 'Ditindaklanjuti',           'color' => '#7c3aed', 'text' => 'white'],
            'DITANGGAPI_BELUM_TINDAK'   => ['label' => 'Ditanggapi Belum Tindak',   'color' => '#8b5cf6', 'text' => 'white'],
            'MASUK_REKAP_KOTA'          => ['label' => 'Masuk Rekap ' . label_wilayah_induk(),          'color' => '#a78bfa', 'text' => 'white'],
            // FASE 2 — HASIL POSITIF (hijau)
            'SELESAI'                   => ['label' => 'Selesai',                   'color' => '#16a34a', 'text' => 'white'],
            // FASE 3 — DIKEMBALIKAN (amber → oranye)
            'DIKEMBALIKAN_KE_KELURAHAN' => ['label' => 'Dikembalikan ke ' . label_kelurahan(), 'color' => '#fde68a', 'text' => 'dark'],
            'DIKEMBALIKAN_KE_KECAMATAN' => ['label' => 'Dikembalikan ke ' . label_wilayah(), 'color' => '#fbbf24', 'text' => 'dark'],
            'DIKEMBALIKAN_KE_WARGA'     => ['label' => 'Dikembalikan ke Warga',     'color' => '#f59e0b', 'text' => 'dark'],
            // FASE 4 — DITOLAK (merah muda → merah tua)
            'DITOLAK_KELURAHAN'         => ['label' => 'Ditolak ' . label_kelurahan(),         'color' => '#fca5a5', 'text' => 'dark'],
            'DITOLAK_KECAMATAN'         => ['label' => 'Ditolak ' . label_wilayah(),         'color' => '#ef4444', 'text' => 'white'],
            'DITOLAK_SKPD'              => ['label' => 'Ditolak SKPD',              'color' => '#dc2626', 'text' => 'white'],
            'LEWAT_SLA'                 => ['label' => 'Lewat SLA',                 'color' => '#991b1b', 'text' => 'white'],
            // FASE 5 — LAIN-LAIN
            'BUKTI_PERLU_PERBAIKAN'     => ['label' => 'Bukti Perlu Perbaikan',     'color' => '#d97706', 'text' => 'white'],
            'DIARSIPKAN'                => ['label' => 'Diarsipkan',                'color' => '#64748b', 'text' => 'white'],
        ];

        $statusOrdered = collect($statusOrder)
            ->map(function ($meta, $key) use ($statusCounts, $anggaranByStatus) {
                return (object) [
                    'status'         => $key,
                    'label'          => $meta['label'],
                    'color'          => $meta['color'],
                    'text'           => $meta['text'],
                    'count'          => (int)   ($statusCounts[$key]     ?? 0),
                    'total_anggaran' => (float) ($anggaranByStatus[$key] ?? 0),
                ];
            })
            ->values();
    @endphp

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm mb-8">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
            <div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <i data-lucide="bar-chart-2" class="w-5 h-5 text-primary-500"></i>
                    Statistik Status Usulan
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Distribusi jumlah usulan berdasarkan status pada Tahun Anggaran {{ $tahunAktif }}.
                </p>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 flex-shrink-0">
                Total {{ number_format($totalUsulan) }} usulan
            </p>
        </div>

        {{-- Chart --}}
        <div class="relative h-72 w-full mb-6">
            <canvas id="chartStatusUsulan"></canvas>
        </div>

        {{-- Legend Pills --}}
        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2.5">
                @foreach($statusOrdered as $index => $item)
                    <div class="flex items-start gap-2.5 text-xs p-2.5 rounded-lg border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5">
                        <span class="font-mono font-bold flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-md shadow-sm
                                     {{ $item->text === 'dark' ? 'text-slate-800' : 'text-white' }}"
                              style="background-color: {{ $item->color }};">
                            {{ $index + 1 }}
                        </span>
                        <span class="text-slate-700 dark:text-slate-300 leading-relaxed line-clamp-2" title="{{ $item->label }}">
                            {{ $item->label }}
                            <span class="text-slate-400 dark:text-slate-500">({{ $item->count }})</span>
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ========== TABEL Pergerakan per Kecamatan ========== --}}
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 md:px-8 py-5 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="map" class="w-5 h-5 text-orange-500"></i>
                Pergerakan per {{ label_wilayah() }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $perKecamatan->total() }} {{ label_wilayah_lower() }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="text-left px-6 md:px-8 py-3 font-semibold">{{ label_wilayah() }}</th>
                        <th class="text-right px-6 py-3 font-semibold">Usulan</th>
                        {{-- ✅ KOLOM BARU --}}
                        <th class="text-right px-6 py-3 font-semibold">Diusulkan (Rp)</th>
                        <th class="text-right px-6 py-3 font-semibold">Disetujui (Rp)</th>
                        <th class="text-right px-6 md:px-8 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($perKecamatan as $kec)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                            <td class="px-6 md:px-8 py-3">
                                <a href="{{ route('dashboard.kecamatan', $kec->id) }}"
                                   class="font-semibold text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400 transition">
                                    {{ $kec->nama }}
                                </a>
                            </td>
                            <td class="px-6 py-3 text-right font-mono text-slate-700 dark:text-slate-300">
                                {{ number_format($kec->total_usulan) }}
                            </td>
                            {{-- ✅ DATA BARU --}}
                            <td class="px-6 py-3 text-right font-mono text-slate-500 whitespace-nowrap">
                                {{ number_format($kec->total_anggaran_usulan ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                                {{ number_format($kec->total_anggaran_disetujui ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="px-6 md:px-8 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('dashboard.kecamatan', $kec->id) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 transition">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i> Detail
                                    </a>
                                    <a href="{{ route('dashboard.print.form3', $kec->id) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white transition">
                                        <i data-lucide="printer" class="w-3.5 h-3.5"></i> Form 3
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                                Belum ada data kecamatan untuk tahun ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($perKecamatan->hasPages())
            <div class="px-6 md:px-8 py-4 border-t border-slate-200 dark:border-white/10">
                {{ $perKecamatan->links() }}
            </div>
        @endif
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const statusData   = @json($statusOrdered);
                const labels       = statusData.map((_, i) => i + 1);
                const dataTotal    = statusData.map(s => s.count);
                const dataAnggaran = statusData.map(s => s.total_anggaran);
                const statusNames  = statusData.map(s => s.label);
                const barColors    = statusData.map(s => s.color);

                const formatRupiah = (angka) => new Intl.NumberFormat('id-ID', {
                    style: 'currency', currency: 'IDR', minimumFractionDigits: 0
                }).format(angka || 0);

                const canvas = document.getElementById('chartStatusUsulan');
                if (!canvas || typeof Chart === 'undefined') return;

                new Chart(canvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Jumlah Usulan',
                            data: dataTotal,
                            backgroundColor: barColors,
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: function (ctx) {
                                        return 'Status Usulan ' + ctx[0].label;
                                    },
                                    label: function (ctx) {
                                        const idx = ctx.dataIndex;
                                        return [
                                            statusNames[idx],
                                            'Jumlah Usulan: ' + dataTotal[idx] + ' usulan',
                                            'Total Anggaran: ' + formatRupiah(dataAnggaran[idx])
                                        ];
                                    }
                                },
                                backgroundColor: 'rgba(15, 23, 42, 0.9)',
                                titleFont: { size: 13, family: 'Plus Jakarta Sans' },
                                bodyFont:  { size: 12, family: 'Plus Jakarta Sans' },
                                padding: 12,
                                cornerRadius: 8,
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { stepSize: 1, precision: 0, color: '#94A3B8' },
                                grid:  { color: 'rgba(226, 232, 240, 0.5)' }
                            },
                            x: {
                                ticks: {
                                    color: '#64748B',
                                    font: { weight: 'bold' }
                                },
                                grid: { display: false }
                            }
                        }
                    }
                });

                if (window.lucide) lucide.createIcons();
            });
        </script>
    @endpush
</x-layouts.operator>