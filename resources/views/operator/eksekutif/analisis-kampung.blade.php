<x-layouts.operator title="Analisis Kampung — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="eksekutif-analisis">
    
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    @endpush

    <div class="max-w-7xl mx-auto space-y-6 pb-12" x-data="filterKampung()">
        
        <div class="mb-8">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-600 flex items-center justify-center text-white shadow-lg shadow-purple-600/30">
                    <i data-lucide="brain-circuit" class="w-5 h-5"></i>
                </div>
                Analisis AI Perencanaan
            </h1>
            <div class="flex items-center gap-3 mt-2 ml-1">
                <p class="text-sm text-slate-500 dark:text-slate-400">Evaluasi kualitas perencanaan dan penerjemahan aspirasi warga pada Tahun {{ $tahunAktif }}</p>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 dark:bg-white/5 text-[10px] font-bold text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-white/10">
                    <i data-lucide="clock" class="w-3 h-3"></i> Terakhir: {{ $terakhirDiperbarui ? $terakhirDiperbarui->diffForHumans() : 'Belum Ada' }}
                </span>
            </div>
        </div>

        @include('operator.eksekutif._tabs')

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            
            {{-- HEADER CARD --}}
            <div class="mb-6 pb-4 border-b border-slate-100 dark:border-white/5">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <i data-lucide="home" class="w-5 h-5 text-rose-500"></i>
                    Analisis Kualitas Konsep {{ label_kampung() }}
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    AI menilai seberapa detail isian kampung dan seberapa nyambung dengan tema kelurahan.
                </p>
            </div>

            @if($kualitasKampung->count() > 0)
                {{-- KPI CARDS --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="bg-slate-50 dark:bg-white/5 rounded-xl p-4 border border-slate-200 dark:border-white/10 text-center">
                        <div class="text-[10px] font-bold text-slate-500 uppercase mb-1">Rata-Rata Kualitas Isian</div>
                        <div class="text-4xl font-extrabold {{ $rataKualitasKampung >= 70 ? 'text-emerald-600' : ($rataKualitasKampung >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $rataKualitasKampung }}%</div>
                    </div>
                    <div class="bg-rose-50 dark:bg-rose-500/10 rounded-xl p-4 border border-rose-200 dark:border-rose-500/20 text-center">
                        <div class="text-[10px] font-bold text-rose-700 dark:text-rose-400 uppercase mb-1">Perlu Perbaikan (Skor < 60)</div>
                        <div class="text-4xl font-extrabold text-rose-700 dark:text-rose-300">{{ $kampungAsalAsalan }}</div>
                        <div class="text-[10px] text-rose-600 dark:text-rose-400 mt-1">Kampung terindikasi isian asal-asalan</div>
                    </div>
                </div>

                {{-- FILTER SECTION --}}
                <div class="flex flex-col md:flex-row items-stretch md:items-center gap-3 mb-4 bg-slate-50 dark:bg-white/[0.02] p-4 rounded-xl border border-slate-200 dark:border-white/5">
                    <div class="flex-1 relative z-20">
                        <select x-ref="kelurahanSelect" class="w-full"></select>
                    </div>
                    <div class="flex-1 relative z-20">
                        <select x-ref="kampungSelect" class="w-full"></select>
                    </div>
                    <div class="shrink-0">
                        <button @click="resetFilter()" type="button" class="w-full md:w-auto px-6 py-2.5 bg-white dark:bg-[#16171C] border border-slate-300 dark:border-white/10 hover:bg-slate-100 dark:hover:bg-white/5 text-slate-700 dark:text-slate-300 rounded-lg text-sm font-medium transition flex items-center justify-center gap-2 shadow-sm h-[42px]">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Reset
                        </button>
                    </div>
                </div>

                {{-- TABEL --}}
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                            <tr>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase">{{ label_kampung() }} / {{ label_kelurahan() }}</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">Kualitas</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase text-center w-24">Keselarasan</th>
                                <th class="px-4 py-3 text-[11px] font-bold text-slate-500 uppercase">Catatan AI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            
                            {{-- ✅ Loop menggunakan Alpine.js untuk Pagination --}}
                            <template x-for="(kampung, index) in paginatedData" :key="index">
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <td class="px-4 py-3">
                                        <div class="text-sm font-bold text-slate-800 dark:text-slate-200" x-text="kampung.kampung"></div>
                                        <div class="text-[10px] text-slate-500" x-text="'Kel. ' + kampung.kelurahan"></div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-block px-2 py-1 rounded text-xs font-bold" 
                                              :class="kampung.skor_kualitas >= 70 ? 'bg-emerald-100 text-emerald-700' : (kampung.skor_kualitas >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700')"
                                              x-text="kampung.skor_kualitas">
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-block px-2 py-1 rounded text-xs font-bold" 
                                              :class="kampung.skor_keselarasan >= 70 ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600'"
                                              x-text="kampung.skor_keselarasan">
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-xs text-slate-600 dark:text-slate-400 italic">
                                            &ldquo;<span x-text="kampung.catatan || '-'"></span>&rdquo;
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            {{-- Empty State jika filter tidak ada hasil --}}
                            <tr x-show="filteredData.length === 0" style="display: none;">
                                <td colspan="4" class="px-4 py-8 text-center text-slate-500 italic">
                                    Tidak ada data kampung yang cocok dengan filter yang dipilih.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- ✅ UI PAGINATION --}}
                <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-4" x-show="filteredData.length > 0">
                    <div class="text-xs text-slate-500">
                        Menampilkan <span x-text="((currentPage - 1) * perPage) + 1"></span> - 
                        <span x-text="Math.min(currentPage * perPage, filteredData.length)"></span> dari 
                        <span x-text="filteredData.length"></span> data
                    </div>
                    
                    <div class="flex items-center gap-1">
                        <button @click="currentPage--" :disabled="currentPage === 1" 
                                class="px-3 py-1.5 rounded border border-slate-300 dark:border-white/10 text-xs font-medium hover:bg-slate-100 dark:hover:bg-white/5 disabled:opacity-50 disabled:cursor-not-allowed transition">
                            Prev
                        </button>
                        
                        <template x-for="page in totalPages" :key="page">
                            {{-- Batasi tampilan nomor halaman agar tidak terlalu banyak (maks 5) --}}
                            <button x-show="Math.abs(page - currentPage) < 3 || page === 1 || page === totalPages" 
                                    @click="currentPage = page"
                                    :class="currentPage === page ? 'bg-primary-600 text-white border-primary-600' : 'bg-white dark:bg-[#16171C] text-slate-700 dark:text-slate-300 border-slate-300 dark:border-white/10 hover:bg-slate-100 dark:hover:bg-white/5'"
                                    class="px-3 py-1.5 rounded border text-xs font-medium transition"
                                    x-text="page">
                            </button>
                        </template>

                        <button @click="currentPage++" :disabled="currentPage === totalPages" 
                                class="px-3 py-1.5 rounded border border-slate-300 dark:border-white/10 text-xs font-medium hover:bg-slate-100 dark:hover:bg-white/5 disabled:opacity-50 disabled:cursor-not-allowed transition">
                            Next
                        </button>
                    </div>
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-12 text-center bg-slate-50 dark:bg-white/[0.02] rounded-xl border border-dashed border-slate-200 dark:border-white/10">
                    <div class="w-16 h-16 bg-slate-100 dark:bg-white/5 text-slate-400 rounded-full flex items-center justify-center mb-4">
                        <i data-lucide="home" class="w-8 h-8"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Belum Ada Data</h3>
                    <p class="text-sm text-slate-500 mt-1 max-w-md">Belum ada data kampung yang dianalisis. Minta Admin menjalankan command analisis terlebih dahulu.</p>
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('filterKampung', () => ({
                selectedKelurahan: '',
                selectedKampung: '',
                tsKelurahan: null,
                tsKampung: null,
                rawData: @json($kualitasKampung),
                uniqueKelurahan: [],
                
                // ✅ State Pagination
                currentPage: 1,
                perPage: 10, // Ubah angka ini jika ingin lebih banyak baris per halaman

                init() {
                    const kels = [...new Set(this.rawData.map(item => item.kelurahan))];
                    this.uniqueKelurahan = kels.sort();

                    this.$nextTick(() => {
                        this.tsKelurahan = new TomSelect(this.$refs.kelurahanSelect, {
                            dropdownParent: 'body',
                            placeholder: 'Pilih {{ label_kelurahan() }}',
                            allowEmptyOption: true,
                            options: this.uniqueKelurahan.map(k => ({ value: k, text: k })),
                            onChange: (val) => {
                                this.selectedKelurahan = val;
                                this.currentPage = 1; // ✅ Reset halaman ke 1 saat filter berubah
                                this.updateKampungOptions();
                            }
                        });

                        this.tsKampung = new TomSelect(this.$refs.kampungSelect, {
                            dropdownParent: 'body',
                            placeholder: 'Pilih {{ label_kampung() }}',
                            allowEmptyOption: true,
                            options: [], 
                            onChange: (val) => {
                                this.selectedKampung = val;
                                this.currentPage = 1; // ✅ Reset halaman ke 1
                            }
                        });
                    });
                },

                updateKampungOptions() {
                    let filteredData = this.rawData;
                    if (this.selectedKelurahan) {
                        filteredData = filteredData.filter(item => item.kelurahan === this.selectedKelurahan);
                    }

                    const kams = [...new Set(filteredData.map(item => item.kampung))].sort();
                    
                    this.tsKampung.clearOptions();
                    kams.forEach(k => this.tsKampung.addOption({ value: k, text: k }));
                    
                    this.tsKampung.clear(); 
                    this.selectedKampung = '';
                },

                // ✅ Computed Properties untuk Pagination
                get filteredData() {
                    return this.rawData.filter(item => {
                        const matchKel = !this.selectedKelurahan || this.selectedKelurahan === item.kelurahan;
                        const matchKam = !this.selectedKampung || this.selectedKampung === item.kampung;
                        return matchKel && matchKam;
                    });
                },

                get totalPages() {
                    return Math.ceil(this.filteredData.length / this.perPage) || 1;
                },

                get paginatedData() {
                    const start = (this.currentPage - 1) * this.perPage;
                    const end = start + this.perPage;
                    return this.filteredData.slice(start, end);
                },

                resetFilter() {
                    this.tsKelurahan.clear();
                    this.tsKampung.clear();
                    this.selectedKelurahan = '';
                    this.selectedKampung = '';
                    this.currentPage = 1; // ✅ Reset halaman
                    this.updateKampungOptions();
                }
            }));
        });
    </script>
    @endpush
</x-layouts.operator>