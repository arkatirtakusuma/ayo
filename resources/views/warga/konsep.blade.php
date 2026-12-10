<x-layouts.publik title="Konsep Wilayah — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">

    {{-- ========== HERO SECTION ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-28">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>

        <div class="relative max-w-4xl mx-auto px-6 text-center">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[10px] font-bold uppercase tracking-widest text-blue-300 mb-6 backdrop-blur-md">
                <i data-lucide="calendar" class="w-3 h-3"></i> Tahun Siklus {{ $tahunAktif }}
            </div>
            <h1 class="text-4xl md:text-6xl font-black tracking-tighter leading-[1.1] mb-6">
                Konsep Wilayah
            </h1>
            <p class="text-base md:text-lg text-slate-400 font-medium leading-relaxed max-w-2xl mx-auto">
                Dokumen perencanaan yang telah disepakati di {{ label_kelurahan() }} <strong class="text-white">{{ auth()->user()->wilayah->nama ?? '-' }}</strong> dan {{ label_kampung() }} Anda. Gunakan informasi ini sebagai pertimbangan dalam mengusulkan pembangunan.
            </p>
        </div>
    </section>

    {{-- ========== AREA KONTEN ========== --}}
    <main class="relative -mt-10 z-10 pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            
            @if(!$konsepKelurahan)
                <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-12 text-center">
                    <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i data-lucide="file-text" class="w-10 h-10 text-slate-300"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800">Belum Ada Konsep Disepakati</h3>
                    <p class="text-slate-500 mt-2">Konsep pembangunan untuk {{ label_kelurahan() }} Anda pada tahun siklus {{ $tahunAktif }} belum disepakati.</p>
                </div>
            @else
            
                {{-- CARD: KONSEP KELURAHAN --}}
                <div class="font-serif text-center bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
                    <div class="p-6 md:p-8 space-y-6">
                        
                        <div class="border-b border-slate-100 pb-4 mb-4">
                            <h2 class="text-xl font-black text-slate-900 tracking-wide">
                                Konsep {{ label_kelurahan() }}
                            </h2>
                        </div>

                        <div>
                            <div class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2">Tema Utama</div>
                            <div class="italic text-xl font-medium text-slate-900 leading-relaxed [&>p]:mb-4">
                                {!! $konsepKelurahan->tema_utama !!}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2">Lokasi Prioritas</div>
                            <div class="text-base text-slate-700 leading-relaxed [&>p]:mb-4">
                                {!! $konsepKelurahan->lokasi_prioritas_utama ?? '-' !!}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CARD: KONSEP KAMPUNG --}}
                <div class="font-serif bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
                    <div class="p-6 md:p-8">
                        
                        <div class="pb-4 mb-3">
                            <h2 class="text-xl font-black text-slate-900 tracking-wide flex items-center gap-2">
                                <i data-lucide="map-pin" class="w-5 h-5 text-slate-600"></i> Konsep {{ label_kampung() }}
                            </h2>
                        </div>

                        @if($konsepKelurahan->kampung->isEmpty())
                            <p class="text-sm text-slate-500 italic text-center py-4">Belum ada rincian konsep per {{ label_kampung_lower() }}.</p>
                        @else
                            <div class="space-y-6">
                                @foreach($konsepKelurahan->kampung as $index => $kampung)
                                    {{-- 2 KOLOM: Kiri Nomor Besar, Kanan Konten --}}
                                    <div class="flex flex-col md:flex-row border border-slate-200 rounded-2xl p-6 md:p-8 hover:border-indigo-300 transition-colors bg-white shadow-sm">
                                        
                                        {{-- KOLOM 1: NOMOR BESAR --}}
                                        <div class="shrink-0 md:w-24 mb-4 md:mb-0 pr-6">
                                            <div class="text-7xl md:text-8xl font-mono font-bold text-slate-400 leading-none tracking-tighter">
                                                {{ $index + 1 }}
                                            </div>
                                        </div>

                                        {{-- KOLOM 2: KONTEN --}}
                                        <div class="flex-1 border-l-2 border-slate-300 pl-6">
                                            <h3 class="font-bold text-slate-700 text-3xl mb-4">
                                                @php
                                                    $namaAsli = $kampung->nama_kampung;
                                                    $label = label_kampung();
                                                    // Cek apakah nama sudah diawali dengan kata 'Kampung' (tidak peduli huruf besar/kecil)
                                                    $namaTampil = str_starts_with(strtolower(trim($namaAsli)), strtolower($label)) 
                                                                    ? $namaAsli 
                                                                    : $label . ' ' . $namaAsli;
                                                @endphp
                                                {{ $namaTampil }}
                                            </h3>
                                            
                                            <div class="mb-5">
                                                <div class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2">Konsep Pembangunan</div>
                                                <div class="italic text-lg text-slate-700 leading-relaxed [&>p]:mb-4">
                                                    {!! $kampung->konsep_pembangunan !!}
                                                </div>
                                            </div>
                                            
                                            @if($kampung->lokasi_prioritas)
                                                <div>
                                                    <div class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2">Lokasi Prioritas</div>
                                                    <div class="text-base text-slate-700 leading-relaxed [&>p]:mb-4">
                                                        {!! $kampung->lokasi_prioritas !!}
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
                
            @endif
        </div>
    </main>

</x-layouts.publik>