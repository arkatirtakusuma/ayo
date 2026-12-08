<x-layouts.operator title="Rekap Sasaran Khusus — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="eksekutif-sasaran-khusus">

    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            .ts-wrapper { width: 100% !important; }
            .ts-wrapper .ts-control { padding: 8px 12px; border-radius: 8px; border-color: #cbd5e1; font-size: 13px; min-height: 42px; }
            .ts-wrapper.single .ts-control { flex-wrap: nowrap !important; overflow: hidden !important; white-space: nowrap !important; display: flex !important; align-items: center !important; }
            .ts-wrapper.single .ts-control .item { overflow: hidden !important; text-overflow: ellipsis !important; white-space: nowrap !important; max-width: calc(100% - 20px) !important; display: block !important; }
            .dark .ts-wrapper .ts-control { background-color: #0F1014; border-color: rgba(255,255,255,0.1); color: white; }
            html.dark .ts-dropdown { background-color: #16171C; border-color: rgba(255,255,255,0.1); color: white; box-shadow: 0 10px 25px rgba(0,0,0,0.5); z-index: 99999; }
            html.dark .ts-dropdown .option { color: #cbd5e1; }
            html.dark .ts-dropdown .option:hover, html.dark .ts-dropdown .active { background-color: rgba(59,130,246,0.15); color: white; }
            .ts-dropdown { z-index: 99999; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        </style>
    @endpush

    <div class="max-w-7xl mx-auto space-y-6 pb-12">

        {{-- HEADER --}}
        <div class="mb-2">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary-600 flex items-center justify-center text-white shadow-lg shadow-primary-600/30">
                    <i data-lucide="heart-handshake" class="w-5 h-5"></i>
                </div>
                Rekap Sasaran Khusus
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 ml-1">
                Distribusi usulan dan anggaran untuk kelompok prioritas pada Tahun Anggaran <strong>{{ $tahun }}</strong>.
            </p>
        </div>

        {{-- FILTER WILAYAH CASCADING --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 shadow-sm">
            <form method="GET" id="formFilter" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Tahun Siklus</label>
                    <select id="f-tahun" name="tahun">
                        @foreach($tahunTersedia as $th)
                            <option value="{{ $th }}" {{ $th == $tahun ? 'selected' : '' }}>{{ $th }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">{{ label_wilayah() }}</label>
                    <select id="f-kecamatan" name="kecamatan">
                        <option value="">Semua {{ label_wilayah() }}</option>
                        @foreach($kecamatans as $kec)
                            <option value="{{ $kec->id }}" {{ $kecamatanId == $kec->id ? 'selected' : '' }}>{{ $kec->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">{{ label_kelurahan() }}</label>
                    <select id="f-kelurahan" name="kelurahan">
                        <option value="">Semua {{ label_kelurahan() }}</option>
                        {{-- Opsi diisi oleh JavaScript --}}
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">{{ label_kampung() }}</label>
                    <select id="f-kampung" name="kampung">
                        <option value="">Semua {{ label_kampung() }}</option>
                        {{-- Opsi diisi oleh JavaScript --}}
                    </select>
                </div>
            </form>
        </div>

        {{-- KPI CARDS --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 flex flex-col justify-center">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-slate-50 dark:bg-white/5 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="files" class="w-5 h-5 text-slate-600 dark:text-slate-400"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] text-slate-500 uppercase font-bold tracking-wider mb-0.5">Total Usulan</div>
                        <div class="text-2xl font-black text-slate-900 dark:text-white">{{ number_format($totalUsulan) }}</div>
                    </div>
                </div>
            </div>
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-5 flex flex-col justify-center">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-pink-50 dark:bg-pink-500/10 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="heart" class="w-5 h-5 text-pink-600 dark:text-pink-400"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] text-slate-500 uppercase font-bold tracking-wider mb-0.5">Usulan Sasaran Khusus</div>
                        <div class="text-2xl font-black text-slate-900 dark:text-white">{{ number_format($totalUsulanKhusus) }}</div>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl p-5 text-white flex flex-col justify-center shadow-lg">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-white/20 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="wallet" class="w-5 h-5 text-white"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] text-emerald-100 uppercase font-bold tracking-wider mb-0.5">Total Anggaran</div>
                        <div class="text-lg font-black text-white truncate"><span class="text-sm font-normal">Rp</span> {{ number_format($totalAnggaran, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- DONUT CHART + LEGEND --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 dark:text-white mb-6 flex items-center gap-2">
                <i data-lucide="pie-chart" class="w-5 h-5 text-primary-500"></i>
                Proporsi Usulan per Sasaran
            </h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
                <div class="relative h-72 w-full flex items-center justify-center">
                    <canvas id="chartSasaran"></canvas>
                </div>
                <div class="space-y-2">
                    @foreach($sasaranStats as $s)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-lg border border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-3 h-3 rounded-full flex-shrink-0" style="background: {{ $s['color'] }}"></span>
                                <span class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $s['label'] }}</span>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-xs font-bold text-slate-900 dark:text-white">{{ $s['count'] }} <span class="text-slate-400 font-normal">({{ $s['percent'] }}%)</span></div>
                                <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-semibold">Rp {{ number_format($s['anggaran'], 0, ',', '.') }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- TABEL REKAP --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 dark:border-white/10">
                <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <i data-lucide="list-checks" class="w-5 h-5 text-primary-500"></i>
                    Tabel Rekap Anggaran & Usulan
                </h3>
                <p class="text-[11px] text-slate-500 mt-1 italic">*Persentase dihitung dari total keseluruhan usulan. Satu usulan dapat mencakup lebih dari satu sasaran, sehingga total persentase bisa melebihi 100%.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                        <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="text-left px-6 py-3 font-semibold">Sasaran</th>
                            <th class="text-right px-6 py-3 font-semibold">Jumlah Usulan</th>
                            <th class="text-right px-6 py-3 font-semibold">% dari Total Usulan</th>
                            <th class="text-right px-6 py-3 font-semibold">Total Anggaran</th>
                            <th class="text-right px-6 py-3 font-semibold">% dari Total Anggaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach($sasaranStats as $s)
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.03] transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="w-3 h-3 rounded-full flex-shrink-0" style="background: {{ $s['color'] }}"></span>
                                        <span class="font-bold text-slate-900 dark:text-white">{{ $s['label'] }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($s['count']) }}</td>
                                <td class="px-6 py-4 text-right font-mono text-slate-600 dark:text-slate-400">{{ $s['percent'] }}%</td>
                                <td class="px-6 py-4 text-right font-mono text-emerald-600 dark:text-emerald-400 whitespace-nowrap">Rp {{ number_format($s['anggaran'], 0, ',', '.') }}</td>
                                <td class="px-6 py-4 text-right font-mono text-slate-600 dark:text-slate-400">{{ $s['anggaran_percent'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            const allKelurahans = @json($kelurahans);
            const allKampungs = @json($kampungs);

            let tsTahun, tsKecamatan, tsKelurahan, tsKampung;

            document.addEventListener('DOMContentLoaded', function() {
                tsTahun = new TomSelect("#f-tahun", { create: false, onChange: submitForm });
                tsKecamatan = new TomSelect("#f-kecamatan", { create: false, onChange: handleKecamatan });
                
                // Hapus openOnFocus: false agar bisa diklik normal
                tsKelurahan = new TomSelect("#f-kelurahan", { 
                    create: false, 
                    onChange: handleKelurahan, 
                    placeholder: 'Pilih {{ label_wilayah() }} Dulu'
                });
                
                tsKampung = new TomSelect("#f-kampung", { 
                    create: false, 
                    onChange: submitForm, 
                    placeholder: 'Pilih {{ label_kelurahan() }} Dulu'
                });

                // Inisialisasi awal berdasarkan nilai yang sudah dipilih
                const initialKec = tsKecamatan.getValue();
                const initialKel = '{{ $kelurahanId }}';
                const initialKam = '{{ $kampungId }}';

                updateKelurahanOptions(initialKec, initialKel);
                updateKampungOptions(initialKel, initialKam);

                // ✅ Paksa tutup dan hilangkan fokus setelah load agar tidak auto-open
                setTimeout(() => {
                    tsKelurahan.blur();
                    tsKampung.blur();
                    tsKelurahan.close();
                    tsKampung.close();
                }, 100);

                initChart();
            });

            function handleKecamatan(kecamatanId) {
                // Reset isian saat Kecamatan berubah
                tsKelurahan.clear(true);
                tsKampung.clear(true);
                
                updateKelurahanOptions(kecamatanId);
                updateKampungOptions(); 
                
                submitForm();
            }

            function handleKelurahan(kelurahanId) {
                // Reset isian saat Kelurahan berubah
                tsKampung.clear(true);
                
                updateKampungOptions(kelurahanId);
                
                submitForm();
            }

            function updateKelurahanOptions(kecamatanId, selectedId = null) {
                tsKelurahan.clearOptions();
                
                // Jika Kecamatan kosong, matikan (disable) pilihan Kelurahan
                if (!kecamatanId) {
                    tsKelurahan.disable();
                    tsKelurahan.refreshOptions(false);
                    return;
                }
                
                // Jika ada, aktifkan dan filter
                tsKelurahan.enable();
                const filtered = allKelurahans.filter(k => k.id_induk == kecamatanId);
                filtered.forEach(k => {
                    tsKelurahan.addOption({value: k.id, text: k.nama});
                });
                
                if (selectedId) {
                    tsKelurahan.setValue(selectedId, true);
                }
                tsKelurahan.refreshOptions(false); // false = jangan buka dropdown otomatis
            }

            function updateKampungOptions(kelurahanId, selectedId = null) {
                tsKampung.clearOptions();
                
                // Jika Kelurahan kosong, matikan (disable) pilihan Kampung
                if (!kelurahanId) {
                    tsKampung.disable();
                    tsKampung.refreshOptions(false);
                    return;
                }
                
                // Jika ada, aktifkan dan filter
                tsKampung.enable();
                const filtered = allKampungs.filter(k => k.id_induk == kelurahanId);
                filtered.forEach(k => {
                    tsKampung.addOption({value: k.id, text: k.nama});
                });
                
                if (selectedId) {
                    tsKampung.setValue(selectedId, true);
                }
                tsKampung.refreshOptions(false);
            }

            function submitForm() {
                document.getElementById('formFilter').submit();
            }

            function initChart() {
                const canvas = document.getElementById('chartSasaran');
                if (!canvas || typeof Chart === 'undefined') return;

                const labels = @json(array_column($sasaranStats, 'label'));
                const dataValues = @json(array_column($sasaranStats, 'count'));
                const bgColors = @json(array_column($sasaranStats, 'color'));
                const totalUsulan = {{ $totalUsulan }};

                new Chart(canvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: dataValues,
                            backgroundColor: bgColors,
                            borderWidth: 3,
                            borderColor: '#fff',
                            hoverOffset: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => {
                                        const val = ctx.parsed;
                                        const pct = totalUsulan > 0 ? ((val / totalUsulan) * 100).toFixed(1) : 0;
                                        return ` ${ctx.label}: ${val} usulan (${pct}% dari total)`;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        </script>
    @endpush
</x-layouts.operator>