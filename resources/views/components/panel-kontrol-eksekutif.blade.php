@props([
    'tahunPilih', 'tahunTersedia', 'jenisLaporan', 'isArsip' => false, 
    'arsip' => null, 'listVersi' => collect(), 'konfigurasi' => null,
    'namaIsu' => null
])

@if(in_array(auth()->user()->role, [\App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN]))
<div class="no-print bg-slate-100 dark:bg-slate-800 border-b border-slate-300 dark:border-slate-700 p-3 flex flex-wrap justify-between items-center gap-3" x-data="{ showModal: false }">
    
    {{-- KIRI: Filter --}}
    <div class="flex items-center gap-4 flex-wrap text-sm">
        {{-- Filter Tahun --}}
        <div class="flex items-center gap-2">
            <span class="text-xs font-bold uppercase tracking-widest text-slate-500">Tahun:</span>
            <form method="GET" action="{{ url()->current() }}" class="inline">
                <input type="hidden" name="jenis" value="{{ $jenisLaporan }}">
                <select name="tahun" onchange="this.form.submit()" class="bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-600 p-1.5 font-serif min-w-[100px]">
                    @foreach($tahunTersedia as $th)
                        <option value="{{ $th }}" {{ $tahunPilih == $th ? 'selected' : '' }}>{{ $th }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- Filter Versi & Tombol Hapus --}}
        @if($isArsip)
            <div class="flex items-center gap-2 pl-4 border-l-2 border-slate-300 dark:border-slate-600">
                @if($listVersi->count() > 1)
                    <form method="GET" action="{{ url()->current() }}" class="inline">
                        <input type="hidden" name="tahun" value="{{ $tahunPilih }}">
                        <input type="hidden" name="jenis" value="{{ $jenisLaporan }}">
                        <select name="versi" onchange="this.form.submit()" class="bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-600 p-1.5 text-xs min-w-[250px]">
                            @foreach($listVersi as $v)
                                <option value="{{ $v->versi }}" {{ ($arsip->versi == $v->versi) ? 'selected' : '' }}>v{{ $v->versi }} - {{ $v->catatan_versi }}</option>
                            @endforeach
                        </select>
                    </form>
                    {{-- Ikon Hapus (Lucide X) --}}
                    <form method="POST" action="{{ route('eksekutif.ringkasan.hapus-versi', $arsip->id) }}" onsubmit="return confirm('Hapus versi v{{ $arsip->versi }} secara permanen?')" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-slate-400 hover:text-slate-800 dark:hover:text-white px-2 py-1 transition" title="Hapus Versi Ini">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    {{-- KANAN: Aksi --}}
    <div class="flex gap-2 flex-wrap">
        <button onclick="window.print()" class="text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-2">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i> Print
        </button>
        
        <a href="{{ route('eksekutif.ringkasan.cetak-pdf', [
            'tahun' => $tahunPilih, 
            'versi' => $isArsip ? $arsip->versi : null, 
            'jenis' => $jenisLaporan,
            'nama_isu' => request()->route('namaIsu') // <-- TAMBAHKAN INI
        ]) }}" target="_blank" class="text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-2">
            <i data-lucide="file-text" class="w-3.5 h-3.5"></i> PDF
        </a>

        @if(!$isArsip)
            <form method="POST" action="{{ route('eksekutif.ringkasan.bekukan') }}" onsubmit="return confirm('Peringatan: Laporan yang dibekukan akan diarsipkan. Yakin data sudah final?')">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahunPilih }}">
                <input type="hidden" name="jenis_laporan" value="{{ $jenisLaporan }}">
                @if($namaIsu) <input type="hidden" name="nama_isu" value="{{ $namaIsu }}"> @endif
                <input type="hidden" name="catatan_versi" value="Laporan Final">
                <button type="submit" class="text-xs font-bold uppercase tracking-widest border border-slate-900 dark:border-slate-300 text-slate-900 dark:text-slate-300 px-3 py-2 hover:bg-slate-900 hover:text-white dark:hover:bg-slate-300 dark:hover:text-slate-900 transition flex items-center gap-2">
                    <i data-lucide="lock" class="w-3.5 h-3.5"></i> Bekukan
                </button>
            </form>
        @else
            <button type="button" @click="showModal = true" class="text-xs font-bold uppercase tracking-widest border border-slate-600 text-slate-600 dark:border-slate-400 dark:text-slate-400 px-3 py-2 hover:bg-slate-600 hover:text-white dark:hover:bg-slate-400 dark:hover:text-slate-900 transition flex items-center gap-2">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Bekukan Ulang
            </button>
        @endif
    </div>

    {{-- MODAL ALASAN PEMBARUAN --}}
    <div x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 no-print" style="display: none;">
        <div class="bg-white dark:bg-slate-800 p-6 rounded shadow-lg max-w-md w-full border border-slate-300 dark:border-slate-600" @click.away="showModal = false">
            <h3 class="text-lg font-bold mb-4 dark:text-white">Bekukan Ulang Laporan</h3>
            <form method="POST" action="{{ route('eksekutif.ringkasan.bekukan') }}">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahunPilih }}">
                <input type="hidden" name="jenis_laporan" value="{{ $jenisLaporan }}">
                @if($namaIsu) <input type="hidden" name="nama_isu" value="{{ $namaIsu }}"> @endif
                <label class="block text-sm font-bold mb-2 dark:text-slate-300">Alasan / Catatan Pembaruan:</label>
                <input type="text" name="catatan_versi" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 p-2 mb-4 text-sm dark:text-white" placeholder="Contoh: Koreksi data pagu SKPD" value="Koreksi/Pembaruan Data">
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 text-sm border border-slate-300 dark:border-slate-600 dark:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition">Batal</button>
                    <button type="submit" class="px-4 py-2 text-sm bg-slate-800 text-white hover:bg-slate-700 dark:bg-slate-200 dark:text-slate-900 dark:hover:bg-slate-300 transition font-bold">Bekukan Ulang</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif