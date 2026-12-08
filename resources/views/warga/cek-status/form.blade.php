<x-layouts.publik title="Lacak Status & Daftar Usulan — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
        <style>
            .ts-wrapper { width: 100% !important; }
            .ts-control { padding: 10px 16px !important; min-height: 46px !important; border-radius: 12px !important; border: 1px solid #e2e8f0 !important; background-color: #f8fafc !important; font-size: 14px !important; box-shadow: none !important; font-family: 'Plus Jakarta Sans', sans-serif !important; display: flex !important; align-items: center !important; }
            .ts-wrapper.focus .ts-control { border-color: #2563EB !important; background-color: #ffffff !important; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1) !important; }
            .ts-dropdown { border: 1px solid #e2e8f0 !important; border-radius: 12px !important; margin-top: 6px !important; font-size: 14px !important; font-family: 'Plus Jakarta Sans', sans-serif !important; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.1) !important; z-index: 99999; }
            .ts-dropdown .option { padding: 10px 16px !important; border-bottom: 1px solid #f1f5f9; }
            .ts-dropdown .option:last-child { border-bottom: none; }
            .ts-dropdown .option:hover, .ts-dropdown .active { background-color: #EFF6FF !important; color: #1d4ed8 !important; }
        </style>
    @endpush

    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-7xl mx-auto px-6 text-center">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[10px] font-bold uppercase tracking-widest text-blue-300 mb-6 backdrop-blur-md">
                Transparansi Publik
            </div>
            <h1 class="text-4xl md:text-6xl font-black tracking-tighter leading-[1.1] mb-6">
                    Lacak Status &<br>
                <span class="bg-gradient-to-r from-blue-400 via-indigo-400 to-purple-400 bg-clip-text text-transparent">Daftar Usulan.</span>
            </h1>
            <p class="text-base text-slate-400 font-medium leading-relaxed max-w-2xl mx-auto">
                Masukkan Kode AYO untuk melacak progres, atau gunakan filter untuk melihat daftar usulan yang telah masuk.
            </p>
        </div>
    </section>

    <main class="relative -mt-10 z-10 pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 md:p-8">
                
                {{-- BARIS 1: Lacak Kode & Cari Nama --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6 pb-6 border-b border-slate-100">
                    <div>
                        <label class="block text-sm font-bold text-slate-800 mb-2 flex items-center gap-2">
                            <i data-lucide="search" class="w-4 h-4 text-primary-600"></i> Lacak Kode AYO
                        </label>
                        <form action="{{ route('cek-status.cari') }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="text" name="kode_ayo" placeholder="Contoh: AYO-YOG-2028-..." required class="w-full rounded-xl border border-slate-300 bg-slate-50 text-sm px-4 py-3 h-[46px] uppercase font-mono focus:bg-white focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition">
                            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white px-6 rounded-xl h-[46px] flex items-center justify-center transition font-bold text-sm shadow-lg shadow-primary-600/20">
                                Lacak
                            </button>
                        </form>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-800 mb-2 flex items-center gap-2">
                            <i data-lucide="list-filter" class="w-4 h-4 text-primary-600"></i> Cari Nama Item / Permasalahan
                        </label>
                        <div class="relative">
                            <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                            <input type="text" id="search-table" placeholder="Ketik kata kunci pencarian..." class="w-full pl-11 pr-4 rounded-xl border border-slate-300 bg-slate-50 text-sm h-[46px] focus:bg-white focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition">
                        </div>
                    </div>
                </div>

                {{-- BARIS 2: Filter Wilayah & Tahun --}}
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-8">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Tahun</label>
                        <select id="f-tahun" class="w-full">
                            @foreach($tahunTersedia as $th)
                                <option value="{{ $th }}" {{ $th == $tahunAktif ? 'selected' : '' }}>{{ $th }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">{{ label_wilayah() }}</label>
                        <select id="f-kecamatan" class="w-full"><option value="">Semua {{ label_wilayah() }}</option>
                            @foreach($kecamatans as $kec) <option value="{{ $kec->id }}">{{ $kec->nama }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">{{ label_kelurahan() }}</label>
                        <select id="f-kelurahan" class="w-full" disabled><option value="">Pilih {{ label_wilayah() }} terlebih dahulu...</option></select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Kategori</label>
                        <select id="f-kategori" class="w-full"><option value="">Semua Kategori</option>
                            @foreach($kategoris as $kat) <option value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option> @endforeach
                        </select>
                    </div>
                </div>

                <!-- Tabel Data -->
                <div class="border border-slate-200 rounded-2xl overflow-hidden bg-white">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider w-2/5">Usulan</th>
                                    <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider w-1/5">Pengusul & Wilayah</th>
                                    <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider hidden md:table-cell w-1/5">Kategori</th>
                                    <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider w-32">Status</th>
                                    <th class="px-5 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider w-16"></th>
                                </tr>
                            </thead>
                            <tbody id="table-body" class="divide-y divide-slate-100">
                                <!-- Data diisi JS -->
                            </tbody>
                        </table>
                    </div>
                    <div id="pagination-container" class="p-4 border-t border-slate-200 bg-slate-50">
                        <!-- Pagination diisi JS -->
                    </div>
                </div>

            </div>
        </div>
    </main>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        if (window.lucide) { lucide.createIcons(); }

        const kelurahanData = @json($kelurahans);
        let tsTahun, tsKecamatan, tsKelurahan, tsKategori;
        let searchTimeout;

        document.addEventListener('DOMContentLoaded', function() {
            const opts = { create: false, dropdownParent: 'body', allowEmptyOption: true };
            tsTahun = new TomSelect("#f-tahun", { ...opts, onChange: () => loadTable(1) });
            tsKecamatan = new TomSelect("#f-kecamatan", { ...opts, onChange: handleKecamatanChange });
            tsKelurahan = new TomSelect("#f-kelurahan", { ...opts, onChange: () => loadTable(1) });
            tsKategori = new TomSelect("#f-kategori", { ...opts, onChange: () => loadTable(1) });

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
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-slate-500"><i data-lucide="loader" class="w-6 h-6 animate-spin mx-auto mb-2 text-primary-500"></i> Memuat data...</td></tr>';
            if(window.lucide) lucide.createIcons();

            let params = new URLSearchParams({
                page: page, tahun: tsTahun.getValue(), kecamatan: tsKecamatan.getValue(),
                kelurahan: tsKelurahan.getValue(), kategori: tsKategori.getValue(), q: document.getElementById('search-table').value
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
                        let statusLabel = item.status.replace(/_/g, ' ');
                        let statusColor = 'bg-slate-100 text-slate-600';
                        if (item.rekap_kota) {
                            let rekap = item.rekap_kota;
                            let hasil = rekap.hasil_musrenbang_kota;
                            if (hasil === 'MASUK_APBD') { statusLabel = 'Disetujui APBD'; statusColor = 'bg-green-100 text-green-700'; }
                            else if (hasil === 'ASPIRASI_DPRD') { statusLabel = 'Aspirasi DPRD'; statusColor = 'bg-green-100 text-green-700'; }
                            else if (hasil === 'DITUNDA') { statusLabel = 'Ditunda'; statusColor = 'bg-amber-100 text-amber-700'; }
                            else if (hasil === 'DITOLAK_MUSRENBANG' || hasil === 'TIDAK_LAYAK') { statusLabel = 'Ditolak Pemkot'; statusColor = 'bg-red-100 text-red-700'; }
                            else if (rekap.status === 'DITOLAK') { statusLabel = 'Ditolak Bappeda'; statusColor = 'bg-red-100 text-red-700'; }
                            else if (rekap.layak_musrenbang_kota) { statusLabel = 'Layak Musrenbang'; statusColor = 'bg-green-100 text-green-700'; }
                            else if (['BARU', 'DIBAHAS'].includes(rekap.status)) { statusLabel = 'Dibahas Pemkot'; statusColor = 'bg-blue-100 text-blue-700'; }
                            else if (rekap.status === 'SELESAI') { statusLabel = 'Selesai'; statusColor = 'bg-green-100 text-green-700'; }
                        } else {
                            if (item.status === 'SELESAI') statusColor = 'bg-green-100 text-green-700';
                            if (item.status === 'USULAN_BARU') statusColor = 'bg-blue-100 text-blue-700';
                            if (item.status === 'DITOLAK_SKPD' || item.status === 'DIKEMBALIKAN_KE_WARGA') statusColor = 'bg-red-100 text-red-700';
                        }
                        let tgl = new Date(item.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
                        let kec = item.wilayah && item.wilayah.induk ? item.wilayah.induk.nama : '-';
                        let kel = item.wilayah ? item.wilayah.nama : '-';
                        let kat = item.kategori_item ? item.kategori_item.nama_kategori : '-';
                        let wargaName = item.warga ? item.warga.name : 'Anonim';
                        let permasalahan = item.permasalahan || 'Tidak ada deskripsi masalah.';

                        html += `
                            <tr class="hover:bg-slate-50 transition group">
                                <td class="px-5 py-5 align-top">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="text-[11px] font-mono font-bold text-primary-600 bg-primary-50 px-2 py-1 rounded border border-primary-100">${item.kode_ayo}</span>
                                        <span class="text-[10px] text-slate-500 font-medium">${tgl}</span>
                                    </div>
                                    <div class="text-sm font-bold text-slate-800 leading-snug group-hover:text-primary-600 transition">${item.nama_item_snapshot}</div>
                                    <div class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">${permasalahan}</div>
                                </td>
                                <td class="px-5 py-5 align-top">
                                    <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5 mb-1"><i data-lucide="user" class="w-3.5 h-3.5 text-slate-400"></i> ${wargaName}</div>
                                    <div class="text-[11px] text-slate-500 flex items-center gap-1.5"><i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i> ${kel}, ${kec}</div>
                                </td>
                                <td class="px-5 py-5 align-top hidden md:table-cell"><span class="inline-block px-2.5 py-1 bg-slate-100 text-slate-600 rounded-md text-[10px] font-bold">${kat}</span></td>
                                <td class="px-5 py-5 align-top"><span class="px-2.5 py-1.5 rounded-lg text-[10px] font-bold whitespace-nowrap ${statusColor}">${statusLabel}</span></td>
                                <td class="px-5 py-5 align-top text-right"><a href="/cek-status/${item.kode_ayo}" class="inline-flex items-center gap-1.5 text-xs font-bold text-primary-600 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 px-3 py-2 rounded-lg transition">Lacak <i data-lucide="arrow-right" class="w-3 h-3"></i></a></td>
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
            if (!response.links || response.last_page <= 1) { container.innerHTML = ''; return; }
            let html = '<div class="flex items-center justify-between">';
            html += `<span class="text-xs text-slate-500 font-medium">Menampilkan ${response.from || 0}–${response.to || 0} dari ${response.total} usulan</span>`;
            html += '<div class="flex gap-1">';
            response.links.forEach(link => {
                let label = link.label.replace('&laquo;', '‹').replace('&raquo;', '›');
                let active = link.active ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50';
                let pageNum = link.url ? new URL(link.url).searchParams.get('page') : null;
                if (link.url) {
                    html += `<button onclick="loadTable(${pageNum})" class="px-3 py-1.5 text-xs font-bold border rounded-lg transition ${active}">${label}</button>`;
                } else {
                    html += `<span class="px-3 py-1.5 text-xs font-bold border rounded-lg opacity-50 cursor-not-allowed ${active}">${label}</span>`;
                }
            });
            html += '</div></div>';
            container.innerHTML = html;
        }
    </script>
    @endpush
</x-layouts.publik>