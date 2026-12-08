<x-layouts.operator title="Perbandingan Periode — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="eksekutif-perbandingan">
    <div class="max-w-7xl mx-auto">

        {{-- Header --}}
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Perbandingan Tren Periode</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Analisis pergeseran dukungan warga terhadap Visi Daerah antar periode RPJMD.
                </p>
            </div>
            <a href="{{ route('eksekutif.ringkasan') }}"
               class="text-sm text-primary-600 dark:text-primary-400 hover:underline whitespace-nowrap">
                ← Kembali ke Ringkasan
            </a>
        </div>

        @if ($isEmpty ?? false)
            {{-- Empty state: < 2 periode --}}
            <div class="text-center py-16 bg-white dark:bg-[#16171C] rounded-2xl border border-slate-200 dark:border-white/10">
                <i data-lucide="bar-chart-3" class="w-14 h-14 mx-auto text-slate-300 dark:text-slate-600 mb-4"></i>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-1">Data Belum Cukup</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Butuh minimal <strong>2 periode RPJMD</strong> untuk membandingkan tren.
                    Saat ini tersedia {{ $periodes->count() }} periode.
                </p>
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-2">
                    Tambahkan Visi/Misi periode baru di menu <strong>Visi &amp; Misi</strong> terlebih dahulu.
                </p>
            </div>
        @else
            @php
                $dataLama = $data[$periodeLama->tahun_mulai];
                $dataBaru = $data[$periodeBaru->tahun_mulai];
            @endphp

            {{-- Insight AI --}}
            <div class="mb-6 bg-gradient-to-r from-indigo-500 to-purple-600 rounded-2xl p-6 text-white shadow-lg">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-9 h-9 rounded-full bg-white/20 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="sparkles" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="font-bold">Insight AI untuk Kepala Daerah</h2>
                        <p class="text-[11px] text-indigo-100/80">Dihasilkan Google Gemini — verifikasi dengan data resmi.</p>
                    </div>
                </div>
                @if ($insightAi)
                    <p class="text-sm leading-relaxed text-indigo-50 whitespace-pre-line">{{ $insightAi }}</p>
                @else
                    <p class="text-sm leading-relaxed text-indigo-100/90 italic">
                        Insight AI belum tersedia saat ini (API key kosong, kuota habis, atau layanan gangguan).
                        Data perbandingan di bawah tetap valid.
                    </p>
                @endif
            </div>

            {{-- Ringkasan + Chart --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">

                {{-- Ringkasan Total Usulan --}}
                <div class="bg-white dark:bg-[#16171C] p-6 rounded-2xl border border-slate-200 dark:border-white/10">
                    <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-4">
                        Total Usulan Warga
                    </h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mb-1">{{ $dataLama['label'] }}</div>
                            <div class="text-3xl font-extrabold text-slate-900 dark:text-white">
                                {{ number_format($dataLama['total_usulan']) }}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mb-1">{{ $dataBaru['label'] }}</div>
                            <div class="text-3xl font-extrabold text-primary-600 dark:text-primary-400">
                                {{ number_format($dataBaru['total_usulan']) }}
                            </div>
                            @php
                                $deltaTotal = $dataBaru['total_usulan'] - $dataLama['total_usulan'];
                                $persenTotal = $dataLama['total_usulan'] > 0
                                    ? round(($deltaTotal / $dataLama['total_usulan']) * 100, 1)
                                    : ($dataBaru['total_usulan'] > 0 ? 100 : 0);
                            @endphp
                            @if ($deltaTotal !== 0)
                                <div class="text-xs mt-1 font-semibold {{ $deltaTotal > 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $deltaTotal > 0 ? '+' : '' }}{{ $persenTotal }}%
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Chart Distribusi per Visi --}}
                <div class="bg-white dark:bg-[#16171C] p-6 rounded-2xl border border-slate-200 dark:border-white/10">
                    <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-4">
                        Distribusi Usulan per Visi (%)
                    </h2>
                    <div style="height: 240px;">
                        <canvas id="chartVisi"></canvas>
                    </div>
                </div>
            </div>

            {{-- Tabel Delta --}}
            <div class="bg-white dark:bg-[#16171C] rounded-2xl border border-slate-200 dark:border-white/10 overflow-hidden">
                <div class="p-5 border-b border-slate-200 dark:border-white/10">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">Pergeseran Dukungan Visi</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Persentase usulan warga yang selaras dengan tiap Visi pada masing-masing periode.
                    </p>
                </div>

                @php
                    // Gabungkan nama visi unik dari kedua periode
                    $allVisi = $dataLama['visi_stats']->pluck('visi')
                        ->merge($dataBaru['visi_stats']->pluck('visi'))
                        ->unique()
                        ->values();

                    // Map nama visi => persen
                    $mapLama = $dataLama['visi_stats']->keyBy('visi');
                    $mapBaru = $dataBaru['visi_stats']->keyBy('visi');
                @endphp

                @if ($allVisi->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400 italic">
                        Belum ada usulan yang ter-tag ke Visi di kedua periode.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 dark:bg-white/5">
                                <tr>
                                    <th class="px-6 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Visi</th>
                                    <th class="px-6 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 text-center whitespace-nowrap">{{ $dataLama['label'] }}</th>
                                    <th class="px-6 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 text-center whitespace-nowrap">{{ $dataBaru['label'] }}</th>
                                    <th class="px-6 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 text-center">Delta</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                @foreach ($allVisi as $visi)
                                    @php
                                        $lama = optional($mapLama->get($visi))['persen'] ?? 0;
                                        $baru = optional($mapBaru->get($visi))['persen'] ?? 0;
                                        $delta = round($baru - $lama, 1);
                                        $totalLama = optional($mapLama->get($visi))['total'] ?? 0;
                                        $totalBaru = optional($mapBaru->get($visi))['total'] ?? 0;
                                    @endphp
                                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                                        <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-white">
                                            {{ $visi }}
                                        </td>
                                        <td class="px-6 py-4 text-center text-sm text-slate-600 dark:text-slate-400">
                                            {{ $totalLama }} <span class="text-xs">({{ $lama }}%)</span>
                                        </td>
                                        <td class="px-6 py-4 text-center text-sm font-bold text-slate-900 dark:text-white">
                                            {{ $totalBaru }} <span class="text-xs">({{ $baru }}%)</span>
                                        </td>
                                        <td class="px-6 py-4 text-center text-sm font-bold
                                            {{ $delta > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($delta < 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-400') }}">
                                            {{ $delta > 0 ? '+' : '' }}{{ $delta }}%
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        @if (!($isEmpty ?? false))
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const canvas = document.getElementById('chartVisi');
                    if (!canvas) return;

                    const dataLama = @json($dataLama ?? null);
                    const dataBaru = @json($dataBaru ?? null);
                    if (!dataLama || !dataBaru) return;

                    const labelSet = new Set([
                        ...dataLama.visi_stats.map(v => v.visi),
                        ...dataBaru.visi_stats.map(v => v.visi),
                    ]);
                    const labels = Array.from(labelSet);
                    const mapLama = Object.fromEntries(dataLama.visi_stats.map(v => [v.visi, v.persen]));
                    const mapBaru = Object.fromEntries(dataBaru.visi_stats.map(v => [v.visi, v.persen]));

                    new Chart(canvas, {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: [
                                {
                                    label: dataLama.label,
                                    data: labels.map(l => mapLama[l] ?? 0),
                                    backgroundColor: 'rgba(156, 163, 175, 0.7)',
                                    borderColor: 'rgba(107, 114, 128, 1)',
                                    borderWidth: 1,
                                },
                                {
                                    label: dataBaru.label,
                                    data: labels.map(l => mapBaru[l] ?? 0),
                                    backgroundColor: 'rgba(99, 102, 241, 0.7)',
                                    borderColor: 'rgba(79, 70, 229, 1)',
                                    borderWidth: 1,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom' },
                                tooltip: {
                                    mode: 'index',
                                    intersect: false,
                                    callbacks: { label: ctx => `${ctx.dataset.label}: ${ctx.parsed.y}%` },
                                },
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { callback: v => v + '%' },
                                },
                                x: {
                                    ticks: {
                                        callback: function (value) {
                                            const label = this.getLabelForValue(value);
                                            return label.length > 25 ? label.substring(0, 25) + '…' : label;
                                        },
                                    },
                                },
                            },
                        },
                    });
                });
            </script>
        @endif
    @endpush
</x-layouts.operator>