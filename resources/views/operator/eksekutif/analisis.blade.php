<x-layouts.operator title="Analisis AI — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="eksekutif-analisis">
    <div class="max-w-7xl mx-auto space-y-6 pb-12">
        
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
                    Terakhir: {{ $terakhirDiperbarui ? $terakhirDiperbarui->diffForHumans() : 'Belum Ada' }}
                </span>
            </div>
        </div>

        {{-- TABS --}}
        @include('operator.eksekutif._tabs')

        {{-- SECTION 1: DISTRIBUSI ASPIRASI KE SASARAN --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="bar-chart-2" class="w-5 h-5 text-indigo-500"></i>
                        Penerjemahan Aspirasi Warga ke Sasaran RPJMD
                    </h2>
                    <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                        AI mencocokkan teks usulan dengan Definisi Operasional & Keywords Sasaran. Dari total <strong>{{ number_format($totalUsulanAll) }} usulan warga</strong>, sebanyak <strong>{{ $usulanBelumTerpetakan }} usulan ({{ $persenBelumTerpetakan }}%)</strong> belum bisa dipetakan ke Sasaran manapun.
                    </p>
                </div>
            </div>

            <div class="relative h-72 w-full mb-8">
                <canvas id="chartSasaranUsulan"></canvas>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-3">Keterangan ID Sasaran:</p>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 pr-2">
                    @foreach($sasaranStats as $index => $s)
                        <div class="flex items-start gap-2.5 text-xs p-2 rounded-lg border {{ $s->total_usulan_ai == 0 ? 'border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/5 opacity-60' : 'border-indigo-100 dark:border-indigo-500/20 bg-indigo-50/50 dark:bg-indigo-500/5' }}">
                            <span class="font-mono font-bold flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-md {{ $s->total_usulan_ai == 0 ? 'bg-slate-200 text-slate-500' : 'bg-indigo-600 text-white shadow-sm' }}">
                                {{ $index + 1 }}
                            </span>
                            <span class="text-slate-700 dark:text-slate-300 leading-relaxed">
                                {{ $s->nama }} 
                                <strong class="ml-1 {{ $s->total_usulan_ai == 0 ? 'text-slate-400' : 'text-indigo-600 dark:text-indigo-400' }}">
                                    ({{ $s->total_usulan_ai }})
                                </strong>
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const rawSasaranStats = @json($sasaranStats->values());
            const labels = rawSasaranStats.map((_, index) => index + 1);
            const dataUsulan = rawSasaranStats.map(s => s.total_usulan_ai);
            const dataPersen = rawSasaranStats.map(s => s.persen_ai);
            const namaSasaran = rawSasaranStats.map(s => s.nama);

            const backgroundColors = dataUsulan.map(val => val > 0 ? '#4F46E5' : '#CBD5E1');
            const borderColors = dataUsulan.map(val => val > 0 ? '#4338CA' : '#94A3B8');

            const ctx = document.getElementById('chartSasaranUsulan').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Usulan',
                        data: dataUsulan,
                        backgroundColor: backgroundColors,
                        borderColor: borderColors,
                        borderWidth: 1,
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function(context) { return 'Sasaran ' + context[0].label; },
                                label: function(context) {
                                    const index = context.dataIndex;
                                    return [namaSasaran[index], 'Usulan: ' + dataUsulan[index], 'Persentase: ' + dataPersen[index] + '%'];
                                }
                            },
                            backgroundColor: 'rgba(15, 23, 42, 0.9)',
                            padding: 12,
                            cornerRadius: 8,
                        }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1, color: '#94A3B8' }, grid: { color: 'rgba(226, 232, 240, 0.5)' } },
                        x: { ticks: { color: '#64748B', font: { weight: 'bold' } }, grid: { display: false } }
                    }
                }
            });
        });
    </script>
    @endpush
</x-layouts.operator>