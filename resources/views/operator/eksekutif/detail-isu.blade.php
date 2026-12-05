<x-layouts.operator title="Liputan Isu — {{ $namaAplikasi }}" active-menu="eksekutif">
    {{-- Background koran --}}
    <div class="bg-[#f4f1ea] dark:bg-[#121212] min-h-screen py-8 px-4 sm:px-6">
        
        <div class="max-w-7xl mx-auto bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-slate-800 shadow-2xl">

            {{-- Tombol Kembali --}}
            <div class="no-print p-4 px-6 md:px-10 border-b border-slate-300 dark:border-slate-800 bg-slate-50 dark:bg-white/[0.02]">
                <a href="{{ route('eksekutif.semua-isu') }}" class="inline-flex items-center gap-1.5 text-xs font-bold font-sans tracking-widest uppercase text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Indeks Isu
                </a>
            </div>
            
            
            {{-- Panel Kontrol (Versi, Print, PDF) --}}
            <x-panel-kontrol-eksekutif 
                :tahunPilih="$tahunPilih" :tahunTersedia="$tahunTersedia" 
                :jenisLaporan="$jenisLaporan" :isArsip="$isArsip" :arsip="$arsip" 
                :listVersi="$listVersi" 
                :namaIsu="$namaIsu" 
            />

            {{-- Header Artikel (Judul Liputan) --}}
            <header class="text-center p-6 md:p-10 border-b-4 border-double border-slate-900 dark:border-slate-300">
                <div class="text-xs font-bold font-sans tracking-[0.3em] uppercase text-slate-500 mb-3">
                    Liputan Khusus • Sebaran Wilayah
                </div>
                <h1 class="text-3xl md:text-4xl font-black font-serif text-slate-900 dark:text-white leading-tight mb-4">
                    "{{ $namaIsu }}"
                </h1>
                <p class="text-base font-serif italic text-slate-600 dark:text-slate-400">
                    Analisis distribusi aspirasi masyarakat terkait isu ini pada Tahun Anggaran {{ $tahunAktif }} — {{ $namaPemda }}.
                </p>
                {{-- Keterangan Versi Arsip --}}
                @if($isArsip)
                    <div class="pt-6 flex flex-col items-center justify-center gap-1">
                        <span class="px-3 py-1 bg-slate-800 text-white text-[10px] uppercase font-bold tracking-widest mb-1">
                            ARSIP FINAL (Versi {{ $arsip->versi }})
                        </span>
                        <span class="text-[10px] font-bold tracking-normal text-slate-700 dark:text-slate-300 block uppercase">
                            Catatan: {{ $arsip->catatan_versi }}
                        </span>
                        <span class="text-[10px] font-normal tracking-normal text-slate-500 dark:text-slate-400 block normal-case">
                            Diarsipkan: {{ $arsip->created_at->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm:ss') }} WIB
                        </span>
                    </div>
                @endif
            </header>

            <div class="p-6 md:p-10">
                {{-- Sorotan Utama (Gaya Headline Data) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 border-y-2 border-slate-900 dark:border-slate-300 mb-10 divide-y md:divide-y-0 md:divide-x divide-slate-300 dark:divide-slate-700">
                    <div class="py-6 md:pr-8 flex flex-col items-center justify-center text-center">
                        <div class="text-xs font-bold font-sans uppercase tracking-widest text-slate-500 mb-2">Total Usulan Isu Ini</div>
                        <div class="text-6xl font-black font-serif text-slate-900 dark:text-white leading-none">
                            {{ number_format($totalIsu) }}
                        </div>
                        <div class="text-xs font-serif italic text-slate-500 mt-2">Usulan dari berbagai wilayah</div>
                    </div>
                    <div class="py-6 md:pl-8 flex flex-col items-center justify-center text-center">
                        <div class="text-xs font-bold font-sans uppercase tracking-widest text-slate-500 mb-2">Tersebar Di</div>
                        <div class="text-6xl font-black font-serif text-slate-900 dark:text-white leading-none">
                            {{ $sebaranWilayah->count() }}
                        </div>
                        <div class="text-xs font-serif italic text-slate-500 mt-2">Wilayah ({{ label_kelurahan() }})</div>
                    </div>
                </div>

                {{-- Tabel Sebaran (Indeks Wilayah) --}}
                <div>
                    <h2 class="text-xl font-bold font-serif text-slate-900 dark:text-white mb-4 border-b border-slate-900 dark:border-slate-300 pb-2">
                        Tabel Distribusi Aspirasi
                    </h2>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b-2 border-slate-900 dark:border-slate-300">
                                    <th class="py-3 px-2 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-center w-12">Rank</th>
                                    <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest">Wilayah Administratif</th>
                                    <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-center w-28">Usulan</th>
                                    <th class="py-3 px-4 text-xs font-bold font-sans text-slate-900 dark:text-white uppercase tracking-widest text-center w-48">Proporsi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                @forelse($sebaranWilayah as $index => $wilayah)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition-colors group">
                                        {{-- Rank --}}
                                        <td class="py-4 px-2 text-center">
                                            <span class="text-xl font-black font-serif text-slate-300 dark:text-slate-700 group-hover:text-slate-900 dark:group-hover:text-white transition-colors">
                                                {{ $index + 1 }}
                                            </span>
                                        </td>
                                        
                                        {{-- Nama Wilayah --}}
                                        <td class="py-4 px-4">
                                            <div class="text-base font-bold font-serif text-slate-900 dark:text-white leading-snug">
                                                {{ $wilayah->wilayah['nama'] ?? '-' }}
                                            </div>
                                            <div class="text-[11px] font-sans font-bold uppercase tracking-widest text-slate-500 mt-1">
                                                {{ label_wilayah() }} {{ $wilayah->wilayah['induk']['nama'] ?? '-' }}
                                            </div>
                                        </td>
                                        
                                        {{-- Jumlah --}}
                                        <td class="py-4 px-4 text-center">
                                            <span class="text-lg font-bold font-serif text-slate-900 dark:text-white">
                                                {{ $wilayah->total }}
                                            </span>
                                        </td>
                                        
                                        {{-- Persentase (Bar Monokrom) --}}
                                        <td class="py-4 px-4">
                                            <div class="flex flex-col items-center gap-1.5">
                                                <span class="text-xs font-bold font-sans text-slate-600 dark:text-slate-400">{{ $wilayah->persen }}%</span>
                                                <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-700">
                                                    <div class="h-full bg-slate-900 dark:bg-white" style="width: {{ $wilayah->persen }}%"></div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-10 text-center text-slate-500 font-serif italic">
                                            Tidak ada data wilayah untuk isu ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Footer Artikel --}}
                <div class="border-t-4 border-double border-slate-900 dark:border-slate-300 p-6 text-center">
                    <p class="text-[10px] font-sans font-bold tracking-widest uppercase text-slate-500">
                        Laporan Internal Pemerintah {{ $namaPemda }}<br>
                        &copy; {{ date('Y') }} {{ $namaAplikasi }} Analytics
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- TOMBOL BACK TO TOP KHUSUS HALAMAN RINGKASAN --}}
    <div x-data="{ show: false }" 
         @scroll.window="show = (window.scrollY > 300)"
         x-show="show"
         x-transition.opacity
         class="fixed bottom-8 right-8 z-50 no-print"
         style="display: none;">
        <button @click="window.scrollTo({ top: 0, behavior: 'smooth' })" 
                class="bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 dark:hover:bg-slate-600 text-white w-12 h-12 rounded-full shadow-xl flex items-center justify-center transition-transform hover:-translate-y-1"
                title="Kembali ke atas">
            <i data-lucide="arrow-up" class="w-6 h-6"></i>
        </button>
    </div>
</x-layouts.operator>