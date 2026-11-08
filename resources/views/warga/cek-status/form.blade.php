<x-layouts.publik title="Lacak Status & Daftar Usulan — AYO">
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            .ts-wrapper .ts-control { padding: 8px 12px; border-radius: 8px; border-color: #cbd5e1; font-size: 14px; height: 42px; display: flex; align-items: center; background-color: white; }
            .ts-dropdown { z-index: 99999; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
            .dark .ts-wrapper .ts-control { background-color: #0F1014; border-color: rgba(255,255,255,0.1); color: white; }
            .dark .ts-wrapper .ts-control .item { color: white; }
            .dark .ts-dropdown { background-color: #16171C; border-color: rgba(255,255,255,0.1); color: white; }
            .dark .ts-dropdown .option { color: #cbd5e1; }
            .dark .ts-dropdown .option:hover, .dark .ts-dropdown .active { background-color: rgba(59,130,246,0.15); color: white; }
        </style>
    @endpush

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        
        <!-- Header Section -->
        <div class="mb-6">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white mb-2">Lacak Status & Daftar Usulan</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">Masukkan Kode AYO untuk melacak progres, atau gunakan filter untuk melihat daftar usulan.</p>
        </div>

        <!-- Filter & Pencarian -->
        <div class="bg-white dark:bg-[#16171C] rounded-xl shadow-sm border border-slate-200 dark:border-white/10 p-4 mb-6 flex flex-col gap-4">
            
            <!-- BARIS 1: Lacak Kode & Cari Nama -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Lacak Kode AYO -->
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Lacak Kode AYO</label>
                    <form action="{{ route('cek-status.cari') }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="text" name="kode_ayo" placeholder="Contoh: AYO-YOG-2028-..." required
                               class="w-full rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm px-3 py-2 h-[42px] uppercase font-mono">
                        <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white px-5 rounded-lg h-[42px] flex items-center justify-center transition font-semibold text-sm">
                            Lacak
                        </button>
                    </form>
                </div>

                <!-- Cari Nama Usulan (Tabel) -->
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Cari Nama Item / Permasalahan</label>
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                        <input type="text" id="search-table" placeholder="Ketik kata kunci pencarian..." 
                               class="w-full pl-9 pr-3 py-2 rounded-lg border-slate-300 dark:border-white/10 dark:bg-[#0F1014] dark:text-white text-sm h-[42px]">
                    </div>
                </div>
            </div>

            <!-- BARIS 2: Filter Wilayah & Tahun -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-100 dark:border-white/5">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Tahun</label>
                    <select id="f-tahun" class="w-full">
                        @foreach($tahunTersedia as $th)
                            <option value="{{ $th }}" {{ $th == $tahunAktif ? 'selected' : '' }}>{{ $th }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{{ label_wilayah() }}</label>
                    <select id="f-kecamatan" class="w-full"><option value="">Semua {{ label_wilayah() }}</option>
                        @foreach($kecamatans as $kec) <option value="{{ $kec->id }}">{{ $kec->nama }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{{ label_kelurahan() }}</label>
                    <select id="f-kelurahan" class="w-full" disabled><option value="">Pilih {{ label_wilayah() }} terlebih dahulu...</option></select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Kategori</label>
                    <select id="f-kategori" class="w-full"><option value="">Semua</option>
                        @foreach($kategoris as $kat) <option value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option> @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Tabel Data -->
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-xl overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase w-2/5">Usulan</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase w-1/5">Pengusul & Wilayah</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase hidden md:table-cell w-1/5">Kategori</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase w-32">Status</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase w-16"></th>
                        </tr>
                    </thead>
                    <tbody id="table-body" class="divide-y divide-slate-100 dark:divide-white/5">
                        <!-- Data diisi JS -->
                    </tbody>
                </table>
            </div>
            <div id="pagination-container" class="p-4 border-t border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                <!-- Pagination diisi JS -->
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        const kelurahanData = @json($kelurahans);
        let tsTahun, tsKecamatan, tsKelurahan, tsKategori;
        let searchTimeout;

        document.addEventListener('DOMContentLoaded', function() {
            tsTahun = new TomSelect("#f-tahun", { create: false, onChange: () => loadTable(1) });
            tsKecamatan = new TomSelect("#f-kecamatan", { create: false, onChange: handleKecamatanChange });
            tsKelurahan = new TomSelect("#f-kelurahan", { create: false, onChange: () => loadTable(1) });
            tsKategori = new TomSelect("#f-kategori", { create: false, onChange: () => loadTable(1) });

            document.getElementById('search-table').addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => loadTable(1), 500);
            });

            loadTable(1);
        });

        function handleKecamatanChange(kecamatanId) {
            tsKelurahan.clearOptions();
            tsKelurahan.clear();
            if (!kecamatanId) {
                tsKelurahan.disable();
                loadTable(1);
                return;
            }
            tsKelurahan.enable();
            const filtered = kelurahanData.filter(k => k.id_induk == kecamatanId);
            filtered.forEach(k => tsKelurahan.addOption({value: k.id, text: k.nama}));
            tsKelurahan.refreshOptions();
            loadTable(1);
        }

        function loadTable(page = 1) {
            const tbody = document.getElementById('table-body');
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-slate-500"><i data-lucide="loader" class="w-6 h-6 animate-spin mx-auto mb-2"></i> Memuat data...</td></tr>';
            if(window.lucide) lucide.createIcons();

            let params = new URLSearchParams({
                page: page,
                tahun: tsTahun.getValue(),
                kecamatan: tsKecamatan.getValue(),
                kelurahan: tsKelurahan.getValue(),
                kategori: tsKategori.getValue(),
                q: document.getElementById('search-table').value
            });

            fetch(`{{ route('cek-status.api') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(response => {
                const data = response.data;
                let html = '';

                if(data.length === 0) {
                    html = '<tr><td colspan="5" class="text-center py-8 text-slate-500">Tidak ada usulan yang cocok dengan filter.</td></tr>';
                } else {
                    data.forEach(item => {
                        // ✅ STATE MACHINE: Logika JS untuk Status Warga
                        let statusLabel = item.status.replace(/_/g, ' ');
                        let statusColor = 'bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-400';

                        if (item.rekap_kota) {
                            let rekap = item.rekap_kota;
                            let hasil = rekap.hasil_musrenbang_kota;

                            if (hasil === 'MASUK_APBD') { statusLabel = 'Disetujui APBD'; statusColor = 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400'; }
                            else if (hasil === 'ASPIRASI_DPRD') { statusLabel = 'Aspirasi DPRD'; statusColor = 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400'; }
                            else if (hasil === 'DITUNDA') { statusLabel = 'Ditunda'; statusColor = 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400'; }
                            else if (hasil === 'DITOLAK_MUSRENBANG' || hasil === 'TIDAK_LAYAK') { statusLabel = 'Ditolak Pemkot'; statusColor = 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400'; }
                            else if (rekap.status === 'DITOLAK') { statusLabel = 'Ditolak Bappeda'; statusColor = 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400'; }
                            else if (rekap.layak_musrenbang_kota) { statusLabel = 'Layak Musrenbang'; statusColor = 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400'; }
                            else if (['BARU', 'DIBAHAS'].includes(rekap.status)) { statusLabel = 'Dibahas Pemkot'; statusColor = 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400'; }
                            else if (rekap.status === 'SELESAI') { statusLabel = 'Selesai'; statusColor = 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400'; }
                        } else {
                            if (item.status === 'SELESAI') statusColor = 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400';
                            if (item.status === 'USULAN_BARU') statusColor = 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400';
                            if (item.status === 'DITOLAK_SKPD' || item.status === 'DIKEMBALIKAN_KE_WARGA') statusColor = 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400';
                        }

                        let tgl = new Date(item.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
                        let kec = item.wilayah && item.wilayah.induk ? item.wilayah.induk.nama : '-';
                        let kel = item.wilayah ? item.wilayah.nama : '-';
                        let kat = item.kategori_item ? item.kategori_item.nama_kategori : '-';
                        let wargaName = item.warga ? item.warga.name : 'Anonim';
                        let permasalahan = item.permasalahan || 'Tidak ada deskripsi masalah.';

                        html += `
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-4 py-4 align-top">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="text-[11px] font-mono font-bold text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-500/10 px-1.5 py-0.5 rounded">${item.kode_ayo}</span>
                                        <span class="text-[10px] text-slate-500">${tgl}</span>
                                    </div>
                                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200 mt-1">${item.nama_item_snapshot}</div>
                                    <div class="text-xs text-slate-600 dark:text-slate-400 mt-1.5 line-clamp-3 leading-relaxed">${permasalahan}</div>
                                </td>
                                <td class="px-4 py-4 align-top">
                                    <div class="text-xs font-semibold text-slate-800 dark:text-slate-200 flex items-center gap-1.5 mb-1">
                                        <i data-lucide="user" class="w-3.5 h-3.5 text-slate-400"></i> ${wargaName}
                                    </div>
                                    <div class="text-[11px] text-slate-500 flex items-center gap-1.5">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i> ${kel}, ${kec}
                                    </div>
                                </td>
                                <td class="px-4 py-4 align-top hidden md:table-cell">
                                    <span class="inline-block px-2 py-1 bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-400 rounded text-[10px] font-medium">${kat}</span>
                                </td>
                                <td class="px-4 py-4 align-top">
                                    <span class="px-2 py-1 rounded text-[10px] font-bold whitespace-nowrap ${statusColor}">${statusLabel}</span>
                                </td>
                                <td class="px-4 py-4 align-top text-right">
                                    <a href="/cek-status/${item.kode_ayo}" class="inline-flex items-center gap-1 text-xs font-bold text-primary-600 dark:text-primary-400 hover:text-primary-700">
                                        Lacak <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                    </a>
                                </td>
                            </tr>
                        `;
                    });
                }
                tbody.innerHTML = html;
                if(window.lucide) lucide.createIcons();
                renderPagination(response);
            })
            .catch(err => {
                console.error(err);
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-red-500">Gagal memuat data dari server.</td></tr>';
            });
        }

        function renderPagination(response) {
            const container = document.getElementById('pagination-container');
            if (!response.links || response.last_page <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '<div class="flex items-center justify-between">';
            html += `<span class="text-xs text-slate-500 dark:text-slate-400">Menampilkan ${response.from || 0}–${response.to || 0} dari ${response.total} usulan</span>`;
            html += '<div class="flex gap-1">';
            
            response.links.forEach(link => {
                let label = link.label.replace('&laquo;', '‹').replace('&raquo;', '›');
                let active = link.active ? 'bg-primary-600 text-white border-primary-600' : 'bg-white dark:bg-[#0F1014] text-slate-600 dark:text-slate-400 border-slate-300 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-white/5';
                let pageNum = link.url ? new URL(link.url).searchParams.get('page') : null;

                if (link.url) {
                    html += `<button onclick="loadTable(${pageNum})" class="px-3 py-1 text-xs border rounded transition ${active}">${label}</button>`;
                } else {
                    html += `<span class="px-3 py-1 text-xs border rounded opacity-50 cursor-not-allowed ${active}">${label}</span>`;
                }
            });

            html += '</div></div>';
            container.innerHTML = html;
        }
    </script>
    @endpush
</x-layouts.publik>