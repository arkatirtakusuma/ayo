<x-layouts.operator title="Statistik {{ label_wilayah() }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="statistik">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Statistik Usulan</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ label_wilayah() }} {{ auth()->user()->wilayah?->nama }} — Ringkasan data dan anggaran usulan warga.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 flex items-center justify-between">
            <div>
                <div class="text-sm font-semibold text-slate-500">Total Usulan Masuk</div>
                <div class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($stats['total'], 0, ',', '.') }}</div>
            </div>
            <div class="w-12 h-12 rounded-full bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center">
                <i data-lucide="files" class="w-6 h-6 text-primary-600 dark:text-primary-400"></i>
            </div>
        </div>
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 flex items-center justify-between">
            <div>
                <div class="text-sm font-semibold text-slate-500">Total Anggaran</div>
                <div class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">Rp {{ number_format($stats['anggaran'], 0, ',', '.') }}</div>
            </div>
            <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center">
                <i data-lucide="wallet" class="w-6 h-6 text-emerald-600 dark:text-emerald-400"></i>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
        <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-6">Grafik Sebaran Status Usulan</h2>
        <div class="relative w-full h-80">
            <canvas id="statusChart"></canvas>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('statusChart').getContext('2d');
            const labels = @json($statusData->keys());
            const data = @json($statusData->values());

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels.map(l => l.replace(/_/g, ' ')),
                    datasets: [{
                        label: 'Jumlah Usulan',
                        data: data,
                        backgroundColor: 'rgba(59, 130, 246, 0.6)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 1,
                        borderRadius: 6,
                        barPercentage: 0.6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { 
                            beginAtZero: true, 
                            ticks: { stepSize: 1, color: '#64748b' },
                            grid: { color: 'rgba(255,255,255,0.05)' }
                        },
                        x: {
                            ticks: { color: '#64748b' },
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        });
    </script>
    @endpush
</x-layouts.operator>