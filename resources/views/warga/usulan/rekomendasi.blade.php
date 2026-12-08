<x-layouts.publik title="Rekomendasi Usulan — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">

    {{-- ========== HERO SECTION ========== --}}
    <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
        <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-7xl mx-auto px-6 text-center">
            <h1 class="text-3xl md:text-5xl font-black tracking-tighter leading-[1.1] mb-4">Pilih Kategori Usulan</h1>
            <p class="text-base text-slate-400 font-medium">AI kami telah menemukan beberapa program yang sesuai dengan usulan Anda.</p>
        </div>
    </section>

    {{-- ========== AREA KONTEN ========== --}}
    <main class="relative -mt-10 z-10 pb-24">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200 p-6 md:p-8">
                
                <div class="bg-blue-50 border border-blue-100 rounded-2xl p-5 mb-8">
                    <p class="text-xs font-bold text-blue-800 uppercase tracking-widest mb-1">Usulan Anda:</p>
                    <p class="text-sm font-medium text-blue-900 italic leading-relaxed">"{{ $input['permasalahan'] }}"</p>
                    @if (! empty($input['lokasi_pekerjaan_teks']))
                        <p class="text-xs text-blue-700 mt-2 flex items-center gap-1.5"><i data-lucide="map-pin" class="w-3.5 h-3.5"></i> {{ $input['lokasi_pekerjaan_teks'] }}</p>
                    @endif
                </div>

                @if ($hasil->isEmpty())
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-amber-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-amber-100">
                            <i data-lucide="search-x" class="w-8 h-8 text-amber-500"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mb-2">Rekomendasi Tidak Ditemukan</h3>
                        <p class="text-sm text-slate-500 mb-6 max-w-md mx-auto">Anda tetap bisa melanjutkan pengisian. Petugas akan membantu mencocokkan usulan Anda secara manual.</p>
                        
                        <form method="POST" action="{{ route('warga.usulan.konfirmasi') }}">
                            @csrf
                            <input type="hidden" name="permasalahan" value="{{ $input['permasalahan'] }}">
                            <input type="hidden" name="lokasi_pekerjaan_teks" value="{{ $input['lokasi_pekerjaan_teks'] }}">
                            <input type="hidden" name="manfaat" value="{{ $input['manfaat'] ?? '' }}">
                            <input type="hidden" name="id_kategori_item" value="{{ \App\Models\KategoriItem::first()?->id }}">
                            <button type="submit" class="w-full sm:w-auto bg-slate-900 hover:bg-black text-white font-bold py-3.5 px-8 rounded-xl transition shadow-lg">
                                Lanjutkan Tanpa Rekomendasi
                            </button>
                        </form>
                    </div>
                @else
                    <p class="text-sm font-bold text-slate-700 mb-4">Pilih salah satu kategori di bawah, lalu klik "Lanjut":</p>

                    <form method="POST" action="{{ route('warga.usulan.konfirmasi') }}" id="formPilih">
                        @csrf
                        <input type="hidden" name="permasalahan" value="{{ $input['permasalahan'] }}">
                        <input type="hidden" name="lokasi_pekerjaan_teks" value="{{ $input['lokasi_pekerjaan_teks'] }}">
                        <input type="hidden" name="manfaat" value="{{ $input['manfaat'] ?? '' }}">
                        <input type="hidden" name="id_kategori_item" id="input_kategori" value="">
                        <input type="hidden" name="id_item_kamus" id="input_item" value="">

                        <div class="space-y-3 mb-8">
                            @foreach ($hasil as $row)
                                <label class="block cursor-pointer">
                                    <input type="radio" name="pilihan" value="{{ $row->id_kategori_item }}|{{ $row->id }}" data-kategori="{{ $row->id_kategori_item }}" data-item="{{ $row->id }}" class="sr-only peer pilihan-radio" onchange="pilihKartu(this)">
                                    
                                    <div class="rounded-2xl border-2 border-slate-200 bg-white peer-checked:border-primary-500 peer-checked:bg-primary-50/30 peer-checked:ring-2 peer-checked:ring-primary-500/20 p-5 transition duration-200 hover:border-primary-300">
                                        <div class="flex items-start justify-between gap-4">
                                            <div class="flex-1">
                                                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">{{ $row->nama_kategori }}</p>
                                                <p class="text-base font-bold text-slate-900 leading-snug">{{ $row->nama_item }}</p>
                                            </div>
                                            <div class="shrink-0">
                                                <span class="inline-flex items-center justify-center px-3 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-black">
                                                    {{ round($row->similarity * 100) }}% Cocok
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <p id="pesan-pilih" class="text-sm font-bold text-red-600 mb-4 hidden text-center">
                            Silakan pilih salah satu kategori terlebih dahulu.
                        </p>

                        <div class="pt-6 border-t border-slate-100 flex justify-between items-center">
                            <a href="{{ route('warga.usulan.input') }}" class="text-sm font-bold text-slate-500 hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali</a>
                            <button type="submit" id="btn-lanjut" class="bg-primary-600 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-primary-600/30 transition disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                                Lanjut ke Konfirmasi
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </main>

    @push('scripts')
    <script>
        function pilihKartu(radio) {
            document.getElementById('input_kategori').value = radio.dataset.kategori;
            document.getElementById('input_item').value = radio.dataset.item;
            const btn = document.getElementById('btn-lanjut');
            btn.disabled = false;
            document.getElementById('pesan-pilih').classList.add('hidden');
        }
        document.getElementById('formPilih')?.addEventListener('submit', function(e) {
            if (!document.getElementById('input_kategori').value) {
                e.preventDefault();
                document.getElementById('pesan-pilih').classList.remove('hidden');
            }
        });
    </script>
    @endpush
</x-layouts.publik>