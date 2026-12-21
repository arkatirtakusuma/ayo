@props([
    'tahunPilih', 'tahunTersedia', 'jenisLaporan', 'isArsip' => false, 
    'arsip' => null, 'listVersi' => collect(), 'konfigurasi' => null,
    'namaIsu' => null, 'showRegenerate' => false
])

@if(in_array(auth()->user()->role, [\App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN]))
{{-- Gunakan flex-wrap dan justify-between untuk layout sebaris --}}
<div class="no-print bg-slate-100 dark:bg-slate-800 p-3 flex flex-wrap justify-between items-center gap-3 border-b border-slate-300 dark:border-slate-700" x-data="{ showModal: false }">
    
    {{-- KIRI: Filter Tahun & Versi --}}
    <div class="flex items-center gap-4 flex-wrap text-sm">
        {{-- Filter Tahun --}}
        <div class="flex items-center gap-2">
            <span class="text-xs font-bold uppercase tracking-widest text-slate-500 hidden sm:inline">Tahun:</span>
            <form method="GET" action="{{ url()->current() }}" class="inline">
                <input type="hidden" name="jenis" value="{{ $jenisLaporan }}">
                <select name="tahun" onchange="this.form.submit()" class="bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-600 p-1.5 font-serif min-w-[100px] text-xs">
                    @foreach($tahunTersedia as $th)
                        <option value="{{ $th }}" {{ $tahunPilih == $th ? 'selected' : '' }}>{{ $th }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- Filter Daftar Arsip & Tombol Hapus --}}
        @if($listVersi->isNotEmpty())
        <div class="flex items-center gap-2 pl-4 border-l-2 border-slate-300 dark:border-slate-600">

            <form method="GET" action="{{ url()->current() }}" class="inline">
                <input type="hidden" name="tahun" value="{{ $tahunPilih }}">
                <input type="hidden" name="jenis" value="{{ $jenisLaporan }}">

                <select
                    name="versi"
                    onchange="this.form.submit()"
                    class="bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-600 p-1.5 text-xs min-w-[180px]">

                    @if(!$isArsip)
                        <option value="" selected>Daftar Arsip Tersimpan</option>
                    @endif

                    @foreach($listVersi as $v)
                        <option
                            value="{{ $v->versi }}"
                            {{ ($isArsip && $arsip->versi == $v->versi) ? 'selected' : '' }}>
                            v{{ $v->versi }} - {{ $v->catatan_versi }}
                        </option>
                    @endforeach

                </select>
            </form>

            @if($isArsip)
                <form
                    method="POST"
                    action="{{ route('eksekutif.ringkasan.hapus-versi', $arsip->id) }}"
                    onsubmit="return confirm('Hapus versi v{{ $arsip->versi }} secara permanen?')"
                    class="inline">

                    @csrf
                    @method('DELETE')

                    <button
                        type="submit"
                        class="text-slate-400 hover:text-red-600 dark:hover:text-red-400 px-1 py-1 transition"
                        title="Hapus Versi Ini">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </form>
            @endif

        </div>
        @endif
    </div>

    {{-- KANAN: Aksi (Mepet kanan dengan ml-auto) --}}
    <div class="flex gap-2 flex-wrap items-center ml-auto">
        
        {{-- TOMBOL KEMBALI KE LIVE (Grayscale) --}}
        @if($isArsip)
            <a href="{{ url()->current() }}?tahun={{ $tahunPilih }}&jenis={{ $jenisLaporan }}&live=1" 
               class="text-[10px] sm:text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-1.5 whitespace-nowrap">
                <i data-lucide="activity" class="w-3.5 h-3.5"></i> Mode Live
            </a>
        @endif

        {{-- TOMBOL GENERATE ULANG (Grayscale) --}}
        @if($showRegenerate && !$isArsip)
            <a href="{{ request()->fullUrlWithQuery(['refresh' => 1]) }}" 
               onclick="this.innerHTML='<i data-lucide=\'loader-2\' class=\'w-3.5 h-3.5 animate-spin\'></i> Proses...'; this.classList.add('opacity-75', 'pointer-events-none');"
               class="text-[10px] sm:text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-1.5 whitespace-nowrap">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Refresh AI
            </a>
        @endif

        <button onclick="window.print()" class="text-[10px] sm:text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-1.5 whitespace-nowrap">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i> Print
        </button>
        
        <a href="{{ route('eksekutif.ringkasan.cetak-pdf', [
            'tahun' => $tahunPilih, 
            'versi' => $isArsip ? $arsip->versi : null, 
            'jenis' => $jenisLaporan,
            'nama_isu' => request()->route('namaIsu')
        ]) }}" target="_blank" class="text-[10px] sm:text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-1.5 whitespace-nowrap">
            <i data-lucide="file-text" class="w-3.5 h-3.5"></i> PDF
        </a>

        <button type="button"
            @click="showModal = true"
            class="text-[10px] sm:text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-1.5 whitespace-nowrap">

            @if($isArsip)
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                Re-Arsip
            @else
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Arsipkan
            @endif
        </button>
    </div>

    {{-- MODAL PEMBEKUAN / PEMBARUAN ARSIP --}}
    <div x-show="showModal"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 no-print p-4"
    style="display: none;">

        <div class="bg-white dark:bg-slate-800 p-6 rounded shadow-lg max-w-md w-full border border-slate-300 dark:border-slate-600"
            @click.away="showModal = false">

            <h3 class="text-lg font-bold mb-2 dark:text-white">
                {{ $isArsip ? 'Arsipkan Ulang Laporan' : 'Bekukan Laporan' }}
            </h3>

            <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">
                Sistem akan membuat nomor versi arsip secara otomatis.
                Berikan keterangan untuk mengidentifikasi versi dokumen ini.
            </p>

            <form method="POST" action="{{ route('eksekutif.ringkasan.bekukan') }}"
                onsubmit="return confirm('Yakin akan membekukan laporan ini sebagai arsip baru?')">

                @csrf

                <input type="hidden" name="tahun" value="{{ $tahunPilih }}">
                <input type="hidden" name="jenis_laporan" value="{{ $jenisLaporan }}">

                @if($namaIsu)
                    <input type="hidden" name="nama_isu" value="{{ $namaIsu }}">
                @endif

                <label class="block text-sm font-bold mb-2 dark:text-slate-300">
                    Nama / Catatan Versi Arsip
                </label>

                <input
                    type="text"
                    name="catatan_versi"
                    required
                    maxlength="255"
                    value="{{ $isArsip ? 'Koreksi/Pembaruan Data' : 'Laporan Final' }}"
                    placeholder="Contoh: Laporan Final Desember 2026"
                    class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 p-2 mb-4 text-sm dark:text-white">

                <div class="flex justify-end gap-2">

                    <button type="button"
                        @click="showModal = false"
                        class="px-4 py-2 text-sm border border-slate-300 dark:border-slate-600 dark:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                        Batal
                    </button>

                    <button type="submit"
                        class="px-4 py-2 text-sm bg-slate-800 text-white hover:bg-slate-700 dark:bg-slate-200 dark:text-slate-900 dark:hover:bg-slate-300 transition font-bold">
                        {{ $isArsip ? 'Buat Versi Baru' : 'Bekukan Arsip' }}
                    </button>

                </div>
            </form>
        </div>
    </div>
</div>
@endif