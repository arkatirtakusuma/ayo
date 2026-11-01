<x-layouts.app title="Buat Usulan Baru — AYO">
    <div class="max-w-2xl mx-auto px-4 py-8">
        
        {{-- Header --}}
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-bold text-slate-900">Apa yang ingin Anda usulkan?</h1>
            <p class="text-sm text-slate-500 mt-2">Tuliskan keluhan atau kebutuhan di lingkungan Anda. AI kami akan membantu mencocokkan dengan program pemerintah.</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-800">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('warga.usulan.rekomendasi') }}" id="formInput">
            @csrf
            <input type="hidden" name="id_kamus" id="id_kamus" value="">

            {{-- 1. Input Bebas --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 mb-6">
                <label class="block text-sm font-semibold text-slate-900 mb-2">
                    Ceritakan Permasalahan / Usulan Anda <span class="text-red-500">*</span>
                </label>
                <textarea name="permasalahan" id="permasalahan" rows="4" required minlength="10"
                          class="w-full rounded-xl border border-slate-300 bg-slate-50 text-sm px-4 py-3 text-slate-900 focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 transition"
                          placeholder="Contoh: Jalan di RT 05 rusak parah dan berlubang, sering terjadi kecelakaan...">{{ old('permasalahan') }}</textarea>
            </div>

            {{-- 2. AI Recommendation Box (Tersembunyi di awal) --}}
            <div id="aiRecommendation" class="hidden bg-blue-50 border border-blue-200 rounded-2xl p-6 mb-6">
                <div class="flex items-start gap-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="sparkles" class="w-4 h-4 text-blue-600"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-blue-900">Rekomendasi AI</h3>
                        <p class="text-xs text-blue-700 mt-1" id="aiReason">Berdasarkan deskripsi Anda, usulan ini mungkin cocok dengan:</p>
                    </div>
                </div>

                <div id="kamusResults" class="space-y-2">
                    <!-- Hasil AJAX dimasukkan ke sini -->
                </div>
            </div>

            {{-- 3. Tombol Lanjut --}}
            <div class="flex justify-end">
                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl px-8 py-3 transition shadow-sm flex items-center gap-2">
                    Lanjutkan Detail Usulan
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        const inputPermasalahan = document.getElementById('permasalahan');
        const aiBox = document.getElementById('aiRecommendation');
        const resultsBox = document.getElementById('kamusResults');
        const idKamusInput = document.getElementById('id_kamus');
        let debounceTimer;

        inputPermasalahan.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const text = this.value;

            if (text.length < 15) {
                aiBox.classList.add('hidden');
                idKamusInput.value = '';
                return;
            }

            debounceTimer = setTimeout(() => {
                // Tampilkan loading state
                aiBox.classList.remove('hidden');
                resultsBox.innerHTML = '<div class="text-xs text-blue-600 animate-pulse">Mencari rekomendasi...</div>';

                fetch('{{ route("warga.usulan.api-rekomendasi") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ text: text })
                })
                .then(res => {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(data => {
                    if (data.error) {
                        resultsBox.innerHTML = '<div class="text-xs text-red-500">Error AI: ' + data.error + '</div>';
                        return;
                    }
                    resultsBox.innerHTML = '';
                    if (data.length === 0) {
                        resultsBox.innerHTML = '<div class="text-xs text-blue-700 dark:text-blue-300 italic">Belum ada item kamus yang cocok. Anda tetap bisa melanjutkan pengisian manual.</div>';
                        return;
                    }

                    data.forEach(item => {
                        resultsBox.innerHTML += `
                            <label class="flex items-center gap-3 p-3 bg-white dark:bg-[#16171C] border border-blue-100 dark:border-blue-500/30 rounded-lg cursor-pointer hover:border-blue-300 dark:hover:border-blue-400 transition">
                                <input type="radio" name="pilihan_kamus" value="${item.id}" class="text-primary-600 focus:ring-primary-500" onchange="document.getElementById('id_kamus').value = this.value">
                                <div>
                                    <div class="text-sm font-semibold text-slate-900 dark:text-white">${item.nama_item}</div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">Kewenangan: ${item.kewenangan} | ${item.kategori} | Kecocokan: ${item.similarity}</div>
                                </div>
                            </label>
                        `;
                    });
                })
                .catch(err => {
                    console.error(err);
                    resultsBox.innerHTML = '<div class="text-xs text-red-500">Gagal: ' + err.message + '</div>';
                });
            }, 800); // Debounce 800ms
        });
    </script>
    @endpush
</x-layouts.app>