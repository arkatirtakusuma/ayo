<x-layouts.app title="Buat Usulan Baru — AYO">
    {{-- Gunakan max-w-5xl agar layout lebih lebar dan tidak banyak ruang kosong --}}
    <div class="max-w-7xl mx-auto space-y-6">
        
        {{-- Header --}}
        <div class="mb-8 text-center">
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white">Apa yang ingin Anda usulkan?</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 max-w-2xl mx-auto">
                Tuliskan keluhan atau kebutuhan di lingkungan Anda. AI kami akan membantu mencocokkan dengan program pemerintah yang tepat.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-xl text-sm text-red-800 dark:text-red-400">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('warga.usulan.rekomendasi') }}" id="formInput">
            @csrf
            <input type="hidden" name="id_kamus" id="id_kamus" value="">

            {{-- 1. Kolom Isian (3 Baris) --}}
            <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-sm border border-slate-200 dark:border-white/5 p-5 sm:p-6 mb-5">
                <label class="block text-sm font-bold text-slate-900 dark:text-white mb-2">
                    Ceritakan Permasalahan / Usulan Anda <span class="text-red-500">*</span>
                </label>
                <textarea name="permasalahan" id="permasalahan" rows="3" required minlength="10"
                          class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-white/5 text-sm px-4 py-3 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20 transition resize-none placeholder:text-slate-400 dark:placeholder:text-slate-500"
                          placeholder="Contoh: Jalan di RT 05 rusak parah dan berlubang, sering terjadi kecelakaan...">{{ old('permasalahan') }}</textarea>
                <p class="text-[11px] text-slate-400 mt-2">Ketik minimal 15 karakter agar AI dapat mencari rekomendasi.</p>
            </div>

            {{-- 2. AI Recommendation Box --}}
            <div id="aiRecommendation" class="hidden bg-blue-50/50 dark:bg-[#16171C] border border-blue-200 dark:border-blue-500/30 rounded-2xl p-5 mb-5 transition-all duration-300">
                
                {{-- Header AI --}}
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="sparkles" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-blue-900 dark:text-white">Rekomendasi AI</h3>
                        <p class="text-[11px] text-blue-700 dark:text-blue-300 mt-0.5" id="aiReason">
                            Ditemukan program dengan kecocokan > 50% (Pilih salah satu untuk melanjutkan proses):
                        </p>
                    </div>
                </div>

                {{-- List Rekomendasi --}}
                <div id="kamusResults" class="space-y-2.5 max-h-[300px] overflow-y-auto custom-scrollbar pr-1">
                    <!-- Hasil AJAX -->
                </div>
            </div>

            {{-- 3. Tombol Lanjut --}}
            <div class="flex justify-end pt-2">
                <button type="submit" class="w-full sm:w-auto bg-primary-600 hover:bg-primary-700 text-sm text-white font-bold rounded-xl px-10 py-3.5 transition shadow-lg shadow-primary-600/30 flex items-center justify-center gap-2">
                    Lanjutkan Detail Usulan
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </button>
            </div>
        </form>
    </div>

    @push('styles')
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #475569; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background-color: #94a3b8; }
    </style>
    @endpush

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
                resultsBox.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(() => {
                aiBox.classList.remove('hidden');
                resultsBox.innerHTML = `
                    <div class="flex items-center justify-center gap-2 text-xs text-blue-600 dark:text-blue-400 animate-pulse p-6 bg-white dark:bg-[#0F1014] rounded-xl border border-blue-100 dark:border-blue-500/20">
                        <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                        Mencari program yang cocok...
                    </div>
                `;
                window.lucide && lucide.createIcons();

                fetch('{{ route("warga.usulan.api-rekomendasi") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ text: text })
                })
                .then(res => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
                .then(data => {
                    if (data.error) {
                        resultsBox.innerHTML = `<div class="text-xs text-red-500 p-4 bg-red-50 dark:bg-red-500/10 rounded-xl">${data.error}</div>`;
                        return;
                    }
                    
                    resultsBox.innerHTML = '';
                    if (data.length === 0) {
                        resultsBox.innerHTML = `
                            <div class="text-xs text-blue-700 dark:text-blue-300 italic p-4 text-center bg-white dark:bg-[#0F1014] rounded-xl border border-blue-100 dark:border-blue-500/20">
                                Belum ada program yang cocok. Anda tetap bisa melanjutkan pengisian manual.
                            </div>
                        `;
                        return;
                    }

                    data.forEach(item => {
                        resultsBox.innerHTML += `
                            <label class="group flex items-start gap-3 p-3.5 bg-white dark:bg-[#0F1014] border border-slate-200 dark:border-white/10 rounded-xl cursor-pointer hover:border-blue-400 dark:hover:border-blue-500 transition-all has-[:checked]:border-primary-500 has-[:checked]:ring-1 has-[:checked]:ring-primary-500 has-[:checked]:bg-primary-50/30 dark:has-[:checked]:bg-primary-500/10 shadow-sm">
                                <input type="radio" name="pilihan_kamus" value="${item.id}" class="mt-0.5 w-4 h-4 text-primary-600 focus:ring-primary-500 border-slate-300 dark:border-white/20 dark:bg-white/5" onchange="document.getElementById('id_kamus').value = this.value">
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white leading-snug">${item.nama_item}</div>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                        <span class="text-[10px] px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-bold border border-emerald-200 dark:border-emerald-500/20">${item.similarity}</span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-md bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-white/10">${item.kategori}</span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-500/20">${item.kewenangan}</span>
                                    </div>
                                </div>
                            </label>
                        `;
                    });
                    window.lucide && lucide.createIcons();
                })
                .catch(err => {
                    resultsBox.innerHTML = `<div class="text-xs text-red-500 p-4 bg-red-50 dark:bg-red-500/10 rounded-xl">Gagal memuat rekomendasi: ${err.message}</div>`;
                });
            }, 800);
        });
    </script>
    @endpush
</x-layouts.app>