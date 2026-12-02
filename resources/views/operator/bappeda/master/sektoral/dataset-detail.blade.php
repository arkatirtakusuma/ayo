<x-layouts.operator title="Detail Dataset — AYO" activeMenu="sektoral">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">{{ $dataset->nama }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ $dataset->definisi ?? '' }}</p>
        </div>
        <a href="{{ route('operator.bappeda.sektoral.datasets', $dataset->sektoral_opd_id) }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-white/5 hover:bg-slate-200 px-4 py-2 text-sm font-semibold transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Daftar
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- KIRI: Grafik --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Tren Tahunan ({{ $dataset->satuan ?? '-' }})</h3>
                @if(count($years) > 0)
                    <div class="relative h-72 w-full">
                        <canvas id="trendChart"></canvas>
                    </div>
                @else
                    <div class="py-10 text-center text-slate-500 italic">Belum ada data nilai tahunan.</div>
                @endif
            </div>

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
                <div class="p-4 border-b border-slate-200 dark:border-white/5">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Sebaran Wilayah (Kecamatan)</h3>
                </div>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-white/5 bg-slate-50 dark:bg-white/[0.02]">
                            <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest">Kecamatan</th>
                            <th class="py-2 px-4 text-xs font-bold text-slate-500 uppercase tracking-widest text-right">Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($dataset->indikators as $ind)
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                                <td class="py-2 px-4 text-sm font-semibold text-slate-700 dark:text-slate-300">{{ $ind->wilayah->nama ?? '-' }}</td>
                                <td class="py-2 px-4 text-sm font-bold text-right text-primary-600">{{ $ind->nilai }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="py-6 text-center text-slate-500 italic text-sm">Belum ada data indikator wilayah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- KANAN: Info Metadata --}}
        <div class="space-y-6">
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4 border-b border-slate-100 dark:border-white/5 pb-2">Metadata</h3>
                <dl class="space-y-4">
                    <div>
                        <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Satuan</dt>
                        <dd class="text-sm font-semibold text-slate-900 dark:text-white mt-1">{{ $dataset->satuan ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">ID API Satu Data</dt>
                        <dd class="text-xs font-mono text-slate-600 dark:text-slate-400 mt-1 break-all">{{ $dataset->id_api_satudata ?? '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const years = @json($years);
            const values = @json($values);
            
            if (years.length > 0) {
                const ctx = document.getElementById('trendChart').getContext('2d');
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: years,
                        datasets: [{
                            label: '{{ $dataset->satuan ?? "Nilai" }}',
                            data: values,
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointBackgroundColor: '#4f46e5',
                            pointRadius: 4,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });
            }
        });
    </script>
    @endpush
</x-layouts.operator>