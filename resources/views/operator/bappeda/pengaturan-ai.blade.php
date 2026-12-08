<x-layouts.operator title="Pengaturan AI & API — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="kredensial">
    <div x-data="pengaturanAiManager()" x-init="showGemini = false; showSatudata = false; showBps = false; showOpenAi = false; showDeepseek = false">
        {{-- HEADER --}}
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Pengaturan Kredensial AI & API</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola API Key untuk layanan pihak ketiga. Kredensial disimpan terenkripsi.</p>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        <div class="grid grid-cols-1 gap-6">

            {{-- CARD: AI PROVIDER --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6" x-data="{ provider: '{{ $setting->ai_provider ?? 'gemini' }}' }">
                <div class="flex items-center gap-3 mb-4 border-b border-slate-100 dark:border-white/5 pb-4">
                    <div class="p-2 bg-blue-100 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400 rounded-lg">
                        <i data-lucide="brain-circuit" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Penyedia Layanan AI</h2>
                        <p class="text-xs text-slate-500">Pilih AI yang akan digunakan untuk analisis. Jika diganti, wajib lakukan <b>Re-embed</b>.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('pengaturan-ai.update') }}" class="space-y-4">
                    @csrf
                    
                    {{-- Dropdown Provider --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Provider</label>
                        <select name="ai_provider" x-model="provider" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm">
                            <option value="gemini">Google Gemini</option>
                            <option value="openai">OpenAI (ChatGPT)</option>
                            <option value="deepseek">DeepSeek</option>
                        </select>
                    </div>

                    {{-- GEMINI FIELDS --}}
                    <div x-show="provider === 'gemini'" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50 dark:bg-white/5 p-4 rounded-lg border border-slate-200 dark:border-white/10">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">API Key Gemini</label>
                            <div class="flex gap-2">
                                <input :type="showGemini ? 'text' : 'password'" name="gemini_api_key" placeholder="{{ $setting->gemini_api_key ? '••••••••' . substr($setting->gemini_api_key, -4) : 'Belum diatur (Menggunakan .env)' }}" class="flex-1 h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm">
                                <button type="button" @click="showGemini = !showGemini" class="px-3 bg-slate-100 dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg"><i data-lucide="eye" class="w-4 h-4 text-slate-500" x-show="!showGemini"></i><i data-lucide="eye-off" class="w-4 h-4 text-slate-500" x-show="showGemini"></i></button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Model Chat (Gemini)</label>
                            <input type="text" name="gemini_chat_model" value="{{ $setting->gemini_chat_model }}" placeholder="gemini-flash-lite-latest" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm">
                        </div>
                        @if($setting->gemini_api_key)
                            <div class="col-span-2 text-right">
                                <button type="button" onclick="if(confirm('Reset ke default (.env)?')) document.getElementById('form-reset-gemini').submit();" class="text-xs font-bold text-red-600 hover:underline">Reset ke Default</button>
                            </div>
                        @endif
                    </div>

                    {{-- OPENAI FIELDS --}}
                    <div x-show="provider === 'openai'" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50 dark:bg-white/5 p-4 rounded-lg border border-slate-200 dark:border-white/10">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">API Key OpenAI</label>
                            <div class="flex gap-2">
                                <input :type="showOpenAi ? 'text' : 'password'" name="openai_api_key" placeholder="{{ $setting->openai_api_key ? '••••••••' . substr($setting->openai_api_key, -4) : 'Belum diatur (Menggunakan .env)' }}" class="flex-1 h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm">
                                <button type="button" @click="showOpenAi = !showOpenAi" class="px-3 bg-slate-100 dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg"><i data-lucide="eye" class="w-4 h-4 text-slate-500" x-show="!showOpenAi"></i><i data-lucide="eye-off" class="w-4 h-4 text-slate-500" x-show="showOpenAi"></i></button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Model Chat (OpenAI)</label>
                            <input type="text" name="openai_chat_model" value="{{ $setting->openai_chat_model }}" placeholder="gpt-4o-mini" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm">
                        </div>
                        @if($setting->openai_api_key)
                            <div class="col-span-2 text-right">
                                <button type="button" onclick="if(confirm('Reset ke default (.env)?')) document.getElementById('form-reset-openai').submit();" class="text-xs font-bold text-red-600 hover:underline">Reset ke Default</button>
                            </div>
                        @endif
                    </div>

                    {{-- DEEPSEEK FIELDS --}}
                    <div x-show="provider === 'deepseek'" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50 dark:bg-white/5 p-4 rounded-lg border border-slate-200 dark:border-white/10">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">API Key DeepSeek</label>
                            <div class="flex gap-2">
                                <input :type="showDeepseek ? 'text' : 'password'" name="deepseek_api_key" placeholder="{{ $setting->deepseek_api_key ? '••••••••' . substr($setting->deepseek_api_key, -4) : 'Belum diatur (Menggunakan .env)' }}" class="flex-1 h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm">
                                <button type="button" @click="showDeepseek = !showDeepseek" class="px-3 bg-slate-100 dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg"><i data-lucide="eye" class="w-4 h-4 text-slate-500" x-show="!showDeepseek"></i><i data-lucide="eye-off" class="w-4 h-4 text-slate-500" x-show="showDeepseek"></i></button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Model Chat (DeepSeek)</label>
                            <input type="text" name="deepseek_chat_model" value="{{ $setting->deepseek_chat_model }}" placeholder="deepseek-chat" class="w-full h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm">
                        </div>
                        @if($setting->deepseek_api_key)
                            <div class="col-span-2 text-right">
                                <button type="button" onclick="if(confirm('Reset ke default (.env)?')) document.getElementById('form-reset-deepseek').submit();" class="text-xs font-bold text-red-600 hover:underline">Reset ke Default</button>
                            </div>
                        @endif
                    </div>

                    {{-- Peringatan Re-embed --}}
                    <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 p-4 rounded-lg flex flex-col md:flex-row items-center justify-between gap-4">
                        <p class="text-xs text-amber-800 dark:text-amber-400 flex-1">
                            <strong>Penting:</strong> Jika Anda mengganti Provider AI, Anda <b>WAJIB</b> menekan tombol <b>"Re-embed Data"</b> agar sistem pencocokan teks (vektor) tetap berjalan.
                        </p>
                        <button type="button" @click="startReembed()" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-lg transition whitespace-nowrap">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5 inline mr-1"></i> Re-embed Data
                        </button>
                    </div>

                    {{-- MODAL PROGRESS RE-EMBED --}}
                    <div x-show="showProgressModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm" style="display: none;">
                        <div class="bg-white dark:bg-[#16171C] rounded-xl shadow-2xl w-full max-w-md border border-slate-200 dark:border-white/10 p-6 text-center">
                            <div class="mb-4">
                                <div class="w-16 h-16 mx-auto bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mb-4">
                                    <i data-lucide="database" class="w-8 h-8"></i>
                                </div>
                                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-2">Re-embed Data AI</h3>
                                <p class="text-sm text-slate-500 dark:text-slate-400" x-text="progressMessage"></p>
                            </div>
                            
                            <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-4 mb-2 overflow-hidden">
                                <div class="h-4 rounded-full transition-all duration-500 bg-amber-500" :style="`width: ${progressPercentage}%`"></div>
                            </div>
                            
                            <p class="text-xs font-bold text-amber-600 mb-4" x-text="progressPercentage + '%'"></p>
                            
                            <button type="button" x-show="progressPercentage >= 100" @click="showProgressModal = false; window.location.reload()" class="px-5 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg">
                                Tutup & Segarkan
                            </button>
                        </div>
                    </div>
                    
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold rounded-lg transition">Simpan Pengaturan AI</button>
                    </div>
                </form>

                {{-- Form Tersembunyi untuk Reset AI --}}
                <form id="form-reset-gemini" method="POST" action="{{ route('pengaturan-ai.reset', 'gemini_api_key') }}" style="display:none;">@csrf</form>
                <form id="form-reset-openai" method="POST" action="{{ route('pengaturan-ai.reset', 'openai_api_key') }}" style="display:none;">@csrf</form>
                <form id="form-reset-deepseek" method="POST" action="{{ route('pengaturan-ai.reset', 'deepseek_api_key') }}" style="display:none;">@csrf</form>
            </div>

            {{-- CARD: SATU DATA JOGJA --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <div class="flex items-center gap-3 mb-4 border-b border-slate-100 dark:border-white/5 pb-4">
                    <div class="p-2 bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400 rounded-lg">
                        <i data-lucide="database" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Satu Data Jogja</h2>
                        <p class="text-xs text-slate-500">Token akses untuk menarik data indikator makro.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('pengaturan-ai.update') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Proxy Token Satu Data</label>
                        <div class="flex gap-2">
                            <input :type="showSatudata ? 'text' : 'password'" name="satudata_proxy_token" 
                                   placeholder="{{ $setting->satudata_proxy_token ? '••••••••' . substr($setting->satudata_proxy_token, -4) : 'Belum diatur (Menggunakan .env)' }}"
                                   class="flex-1 h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm">
                            <button type="button" @click="showSatudata = !showSatudata" class="px-3 bg-slate-100 dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg hover:bg-slate-200 transition">
                                <i data-lucide="eye" class="w-4 h-4 text-slate-500" x-show="!showSatudata"></i>
                                <i data-lucide="eye-off" class="w-4 h-4 text-slate-500" x-show="showSatudata"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="flex justify-between items-center pt-2">
                        <button type="submit" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold rounded-lg transition">Simpan Perubahan</button>
                        @if($setting->satudata_proxy_token)
                        <button type="button" onclick="if(confirm('Reset ke default (.env)?')) document.getElementById('form-reset-satudata').submit();" class="text-xs font-bold text-red-600 hover:underline">Reset ke Default</button>
                        @endif
                    </div>
                </form>
                @if($setting->satudata_proxy_token)
                <form id="form-reset-satudata" method="POST" action="{{ route('pengaturan-ai.reset', 'satudata_proxy_token') }}" style="display:none;">@csrf</form>
                @endif
            </div>

            {{-- CARD: BPS WEB API --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <div class="flex items-center gap-3 mb-4 border-b border-slate-100 dark:border-white/5 pb-4">
                    <div class="p-2 bg-purple-100 text-purple-600 dark:bg-purple-500/20 dark:text-purple-400 rounded-lg">
                        <i data-lucide="bar-chart-4" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">BPS WebAPI</h2>
                        <p class="text-xs text-slate-500">API Key untuk menarik Tabel Statis (Excel) dan Tabel Dinamis (JSON).</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('pengaturan-ai.update') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">API Key BPS</label>
                        <div class="flex gap-2">
                            <input :type="showBps ? 'text' : 'password'" name="bps_api_key" 
                                   placeholder="{{ $setting->bps_api_key ? '••••••••' . substr($setting->bps_api_key, -4) : 'Belum diatur (Menggunakan .env)' }}"
                                   class="flex-1 h-11 px-3 rounded-lg border border-slate-300 dark:border-white/10 dark:bg-[#0F1115] dark:text-white text-sm">
                            <button type="button" @click="showBps = !showBps" class="px-3 bg-slate-100 dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg hover:bg-slate-200 transition">
                                <i data-lucide="eye" class="w-4 h-4 text-slate-500" x-show="!showBps"></i>
                                <i data-lucide="eye-off" class="w-4 h-4 text-slate-500" x-show="showBps"></i>
                            </button>
                        </div>
                        <p class="text-[10px] text-slate-500 mt-1">Dapatkan API Key di <a href="https://webapi.bps.go.id/developer/" target="_blank" class="text-primary-600 underline">Portal Developer BPS</a>.</p>
                    </div>
                    
                    <div class="flex justify-between items-center pt-2">
                        <button type="submit" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold rounded-lg transition">Simpan Perubahan</button>
                        @if($setting->bps_api_key)
                        <button type="button" onclick="if(confirm('Reset ke default (.env)?')) document.getElementById('form-reset-bps').submit();" class="text-xs font-bold text-red-600 hover:underline">Reset ke Default</button>
                        @endif
                    </div>
                </form>
                @if($setting->bps_api_key)
                <form id="form-reset-bps" method="POST" action="{{ route('pengaturan-ai.reset', 'bps_api_key') }}" style="display:none;">@csrf</form>
                @endif
            </div>

        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('pengaturanAiManager', () => ({
                showProgressModal: false,
                progressPercentage: 0,
                progressMessage: '',
                pollingInterval: null,

                startReembed() {
                    if (!confirm('Peringatan: Proses ini akan membuat ulang semua vektor AI. Lanjutkan?')) return;

                    this.showProgressModal = true;
                    this.progressPercentage = 0;
                    this.progressMessage = 'Mengirim permintaan ke server...';

                    // 1. Tembak endpoint reembed (POST)
                    fetch('{{ route("pengaturan-ai.reembed") }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        }
                    }).then(() => {
                        // 2. Setelah job masuk antrean, panggil runWorker di background
                        fetch('{{ route("pengaturan-ai.run-worker") }}', {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        }).catch(e => console.log('Worker error:', e));

                        // 3. Mulai polling progress
                        this.pollProgress();
                    });
                },

                pollProgress() {
                    if (this.pollingInterval) clearInterval(this.pollingInterval);
                    
                    this.pollingInterval = setInterval(() => {
                        fetch('{{ route("pengaturan-ai.progress") }}')
                            .then(res => res.json())
                            .then(data => {
                                this.progressPercentage = data.percentage || 0;
                                this.progressMessage = data.message || 'Memproses...';

                                if (data.status === 'COMPLETED' || data.status === 'FAILED') {
                                    clearInterval(this.pollingInterval);
                                    this.progressPercentage = 100;
                                }
                            });
                    }, 2000); // Cek setiap 2 detik
                }
            }));
        });
    </script>
    @endpush
</x-layouts.operator>