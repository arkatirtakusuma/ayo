<x-layouts.operator title="Cascading Alignment — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="eksekutif-cascading">
    <div class="max-w-6xl mx-auto space-y-6 pb-12">
        
        {{-- Header --}}
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center text-white shadow-lg shadow-indigo-600/30">
                    <i data-lucide="git-merge" class="w-5 h-5"></i>
                </div>
                Cascading Alignment
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 ml-1">
                Penelusuran hierarki perencanaan: Aspirasi Warga &rarr; {{ label_kelurahan() }} &rarr; Sasaran RPJMD.
            </p>
        </div>

        {{-- BAR CHART SECTION --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-200 uppercase tracking-widest">Distribusi {{ label_kelurahan() }} per Sasaran</h2>
                <div class="flex items-center gap-4 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-indigo-600"></span>
                        <span class="text-slate-600 dark:text-slate-400 font-medium">Terpetakan</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-slate-300 dark:bg-slate-600"></span>
                        <span class="text-slate-600 dark:text-slate-400 font-medium">Belum Ada</span>
                    </div>
                </div>
            </div>
            
            <div class="relative h-64 w-full">
                <canvas id="sasaranChart"></canvas>
            </div>
        </div>

        {{-- INFO BOX: PENJELASAN HALAMAN --}}
        <div class="bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 rounded-2xl p-5 flex items-start gap-4">
            <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center flex-shrink-0 text-indigo-600 dark:text-indigo-400">
                <i data-lucide="help-circle" class="w-5 h-5"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-indigo-900 dark:text-indigo-200 mb-1">Apa yang Diukur di Halaman Ini?</h3>
                <p class="text-xs text-indigo-800/80 dark:text-indigo-300/80 leading-relaxed mb-3">
                    Halaman ini memastikan bahwa <strong>Aspirasi Warga</strong> dan <strong>Konsep {{ label_kelurahan() }}</strong> sudah sejalan dengan <strong>Sasaran Pembangunan Daerah (RPJMD)</strong>. Sistem AI mencocokkan teks dari dua sumber tersebut ke dalam daftar Sasaran yang tersedia.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-white/60 dark:bg-black/20 rounded-lg p-3 border border-indigo-100 dark:border-indigo-500/20">
                        <div class="flex items-center gap-2 mb-1">
                            <i data-lucide="building-2" class="w-4 h-4 text-indigo-600"></i>
                            <span class="text-xs font-bold text-indigo-900 dark:text-indigo-200">Kolom {{ label_kelurahan() }} (Form 1)</span>
                        </div>
                        <p class="text-[11px] text-indigo-700 dark:text-indigo-300">Menghitung berapa banyak <strong>Konsep {{ label_kelurahan() }}</strong> yang temanya nyambung dengan Sasaran tersebut.</p>
                    </div>
                    <div class="bg-white/60 dark:bg-black/20 rounded-lg p-3 border border-indigo-100 dark:border-indigo-500/20">
                        <div class="flex items-center gap-2 mb-1">
                            <i data-lucide="message-square" class="w-4 h-4 text-emerald-600"></i>
                            <span class="text-xs font-bold text-indigo-900 dark:text-indigo-200">Kolom Usulan (Form 2)</span>
                        </div>
                        <p class="text-[11px] text-indigo-700 dark:text-indigo-300">Menghitung berapa banyak <strong>Suara Warga</strong> yang dikelompokkan ke dalam Sasaran tersebut.</p>
                    </div>
                </div>
                <div class="mt-3 flex items-start gap-2 bg-amber-100/50 dark:bg-amber-500/10 p-2.5 rounded-lg border border-amber-200/50 dark:border-amber-500/20">
                    <i data-lucide="info" class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5"></i>
                    <p class="text-[11px] text-amber-800 dark:text-amber-400 leading-relaxed">
                        <strong>Kenapa ada angka 0 di {{ label_kelurahan() }} tapi ada Usulannya?</strong><br>
                        Artinya, warga sudah menyuarakan aspirasinya, namun Pemerintah {{ label_kelurahan() }} belum menuangkan tema tersebut ke dalam Form 1 (Konsep {{ label_kelurahan() }}). Hal ini bisa menjadi bahan evaluasi sinkronisasi perencanaan.
                    </p>
                </div>
            </div>
        </div>

        {{-- TABEL DATA SASARAN --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/5">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-200">Daftar Sasaran RPJMD</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center w-16">No</th>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase">Nama Sasaran</th>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center w-28">{{ label_kelurahan() }}</th>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center w-28">Usulan</th>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center w-32">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach($chartData as $item)
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-black text-xs {{ $item->kelurahan > 0 ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $item->no_urut }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white line-clamp-2">{{ $item->nama }}</div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="text-sm font-bold text-slate-700 dark:text-slate-300">{{ $item->kelurahan }}</span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">
                                        {{ $item->usulan }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    {{-- UBAH KONDISI: Jika Kelurahan > 0 ATAU Usulan > 0 --}}
                                    @if($item->kelurahan > 0 || $item->usulan > 0)
                                        <a href="{{ route('eksekutif.cascading-sasaran', $item->id_asli) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition">
                                            Detail <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Belum ada</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Card Khusus: Kelurahan Belum Terpetakan --}}
        @if(isset($unmappedKelurahan) && $unmappedKelurahan->isNotEmpty())
            <div class="bg-white dark:bg-[#16171C] border border-dashed border-amber-300 dark:border-amber-500/30 rounded-2xl overflow-hidden shadow-sm">
                <div class="bg-amber-50 dark:bg-amber-500/10 px-6 py-4 border-b border-amber-200 dark:border-amber-500/20">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-amber-900 dark:text-amber-200">{{ label_kelurahan() }} Belum Terpetakan</h2>
                            <p class="text-xs text-amber-700 dark:text-amber-400">Tema {{ label_kelurahan() }} tidak memiliki kemiripan dengan Sasaran RPJMD.</p>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($unmappedKelurahan as $kel)
                            <div class="p-4 rounded-xl border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5">
                                <div class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $kel->wilayah->nama ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500 mt-1 line-clamp-2 italic">"{{ strip_tags($kel->tema_utama) }}"</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const chartData = @json($chartData);
            
            // Label di X hanya angka urut (1, 2, 3...)
            const labels = chartData.map(d => d.no_urut);
            const dataKelurahan = chartData.map(d => d.kelurahan);
            const dataUsulan = chartData.map(d => d.usulan);
            const namaSasaran = chartData.map(d => d.nama);

            const backgroundColors = dataKelurahan.map(val => val > 0 ? '#4F46E5' : '#CBD5E1');

            const ctx = document.getElementById('sasaranChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Kelurahan',
                        data: dataKelurahan,
                        backgroundColor: backgroundColors,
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
                                title: function(context) {
                                    return 'Sasaran ' + context[0].label;
                                },
                                label: function(context) {
                                    const index = context.dataIndex;
                                    return [
                                        namaSasaran[index],
                                        'Kelurahan: ' + dataKelurahan[index],
                                        'Usulan Warga: ' + dataUsulan[index]
                                    ];
                                }
                            },
                            backgroundColor: 'rgba(15, 23, 42, 0.9)',
                            padding: 12,
                            cornerRadius: 8,
                        }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });
        });
    </script>
    @endpush
</x-layouts.operator>