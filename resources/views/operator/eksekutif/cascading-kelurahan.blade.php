<x-layouts.operator title="Detail {{ label_kelurahan() }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="eksekutif-cascading">
    <div class="max-w-5xl mx-auto space-y-6 pb-12">
        
        {{-- Header --}}
        <div class="mb-6">
            <a href="{{ url()->previous() }}" class="inline-flex items-center gap-2 text-sm font-bold text-slate-500 hover:text-indigo-600 transition mb-4">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
            </a>
            <div class="text-[11px] font-bold text-indigo-600 uppercase tracking-widest mb-1">Detail {{ label_kelurahan() }}</div>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white">{{ $kelurahan->wilayah->nama ?? '-' }}</h1>
            
            {{-- Perbaikan Render HTML Quill --}}
            <div class="text-sm text-slate-500 mt-2 italic wysiwyg-content">
                "{!! strip_tags($kelurahan->tema_utama) !!}"
            </div>
        </div>

        {{-- INFO BOX: PENJELASAN HALAMAN --}}
        <div class="bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 rounded-2xl p-5 flex items-start gap-4">
            <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center flex-shrink-0 text-indigo-600 dark:text-indigo-400">
                <i data-lucide="help-circle" class="w-5 h-5"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-indigo-900 dark:text-indigo-200 mb-1">Apa yang Diukur di Halaman Ini?</h3>
                <p class="text-xs text-indigo-800/80 dark:text-indigo-300/80 leading-relaxed">
                    Halaman ini mengevaluasi isian <strong>Konsep Pembangunan Tingkat {{ label_kampung() }}</strong>. Sistem AI menilai dua aspek utama:
                </p>
                <ul class="list-disc list-inside mt-2 text-xs text-indigo-800/80 dark:text-indigo-300/80 space-y-1">
                    <li><strong>Skor Kualitas:</strong> Mengukur seberapa detail dan masuk akal isian {{ label_kampung() }}. AI akan memberikan nilai rendah jika isiannya terlalu pendek atau terkesan asal-asalan.</li>
                    <li><strong>Skor Keselarasan:</strong> Mengukur seberapa nyambung (selaras) konsep {{ label_kampung() }} tersebut dengan Tema Utama {{ label_kelurahan() }} di atas. Jika skornya rendah, berarti ada ketidaksinkronan antara rencana {{ label_kampung() }} dengan {{ label_kelurahan() }}.</li>
                </ul>
            </div>
        </div>

        {{-- Tabel Kampung --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/5 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-200">Daftar Konsep {{ label_kampung() }}</h2>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-200">
                    <i data-lucide="home" class="w-3.5 h-3.5"></i> {{ $kelurahan->kampung->count() }} {{ label_kampung() }}
                </span>
            </div>

            @if($kelurahan->kampung->isEmpty())
                <div class="p-8 text-center">
                    <div class="w-16 h-16 bg-slate-50 dark:bg-white/5 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i data-lucide="home" class="w-8 h-8 text-slate-300"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-1">Belum Ada Konsep {{ label_kampung() }}</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">Operator {{ label_kelurahan() }} belum mengisi konsep pembangunan untuk tingkat {{ label_kampung() }}.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                            <tr>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase">Nama {{ label_kampung() }}</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase">Konsep Pembangunan</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center w-24">Kualitas</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 uppercase text-center w-24">Selaras</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach($kelurahan->kampung as $k)
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    <td class="px-5 py-4 align-top">
                                        <div class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $k->nama_kampung }}</div>
                                    </td>
                                    <td class="px-5 py-4 align-top">
                                        {{-- Perbaikan Render HTML Quill pada teks konsep --}}
                                        <div class="text-xs text-slate-600 dark:text-slate-400 italic line-clamp-3 wysiwyg-content">
                                            "{!! strip_tags($k->konsep_pembangunan) !!}"
                                        </div>
                                        
                                        {{-- Menampilkan Catatan AI jika ada --}}
                                        @if($k->ai_catatan)
                                            <div class="mt-2 text-[10px] bg-slate-50 dark:bg-white/5 p-1.5 rounded border border-slate-100 dark:border-white/10">
                                                <span class="font-bold text-slate-500">Catatan AI:</span> 
                                                <span class="text-slate-600 dark:text-slate-400 italic">"{{ $k->ai_catatan }}"</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center align-top">
                                        <span class="inline-flex items-center justify-center min-w-[3rem] px-2 py-1 rounded text-xs font-bold {{ $k->ai_skor_kualitas >= 70 ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : ($k->ai_skor_kualitas >= 50 ? 'bg-amber-100 text-amber-700 border border-amber-200' : 'bg-red-100 text-red-700 border border-red-200') }}">
                                            {{ $k->ai_skor_kualitas ?? '-' }}%
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center align-top">
                                        <span class="inline-flex items-center justify-center min-w-[3rem] px-2 py-1 rounded text-xs font-bold {{ $k->ai_skor_keselarasan >= 70 ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                            {{ $k->ai_skor_keselarasan ?? '-' }}%
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-layouts.operator>