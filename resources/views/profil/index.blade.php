@php
    $isOperator = auth()->user()->role->isOperator();
    $layout = $isOperator ? 'layouts.operator' : 'layouts.publik';
    $activeMenu = $isOperator ? 'profil' : '';
@endphp

<x-dynamic-component :component="$layout" title="Profil Saya — AYO" :active-menu="$activeMenu">
    
    {{-- HERO SECTION (Hanya muncul untuk layout publik/warga) --}}
    @if(!$isOperator)
        <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
            <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
            <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
            <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

            <div class="relative max-w-7xl mx-auto px-6 text-center">
                <h1 class="text-4xl md:text-5xl font-black tracking-tighter leading-[1.1] mb-4">Profil Saya</h1>
                <p class="text-base text-slate-400 font-medium">Kelola informasi akun dan keamanan Anda.</p>
            </div>
        </section>
    @endif

    {{-- KONTEN UTAMA --}}
    <main class="{{ !$isOperator ? 'relative -mt-10 z-10 pb-24' : 'py-8' }}">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            
            {{-- Header untuk Operator (karena Warga sudah pakai Hero) --}}
            @if($isOperator)
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Profil Saya</h1>
                    <p class="text-sm text-slate-500">Kelola informasi akun dan keamanan Anda.</p>
                </div>
            @endif

            {{-- Flash Messages --}}
            @if (session('sukses'))
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-5 h-5"></i> {{ session('sukses') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-bold flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i> {{ session('error') }}
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                <!-- Sidebar Info -->
                <div class="md:col-span-1">
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl p-6 text-center shadow-xl">
                        <div class="w-24 h-24 mx-auto bg-gradient-to-br from-primary-500 to-indigo-600 rounded-full flex items-center justify-center text-white text-3xl font-extrabold shadow-lg mb-4 border-4 border-white dark:border-[#16171C]">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                        <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ auth()->user()->name }}</h2>
                        <p class="text-xs text-slate-500 mt-1">{{ auth()->user()->email ?? auth()->user()->nik }}</p>
                        
                        <div class="mt-6 pt-6 border-t border-slate-100 dark:border-white/5">
                            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Wilayah Anda</div>
                            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 dark:bg-white/5 rounded-lg text-sm font-bold text-slate-700 dark:text-slate-300">
                                <i data-lucide="map-pin" class="w-4 h-4 text-primary-500"></i>
                                {{ label_kelurahan() }} {{ auth()->user()->wilayah->nama ?? '-' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Edit -->
                <div class="md:col-span-2 space-y-6">
                    
                    <!-- Form Profil -->
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl p-6 md:p-8 shadow-xl">
                        <h3 class="text-lg font-black text-slate-900 dark:text-white mb-6 flex items-center gap-2">
                            <i data-lucide="user" class="w-5 h-5 text-primary-500"></i> Informasi Pribadi
                        </h3>
                        
                        <form action="{{ route('profil.update') }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PUT')
                            
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Nama Lengkap</label>
                                <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required 
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>
                            
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Nomor HP</label>
                                <input type="text" name="no_hp" value="{{ old('no_hp', auth()->user()->no_hp) }}" 
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>

                            <div class="pt-4 text-right">
                                <button type="submit" class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white px-6 py-2.5 rounded-xl font-bold text-sm shadow-md transition">
                                    <i data-lucide="save" class="w-4 h-4"></i> Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Form Password -->
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl p-6 md:p-8 shadow-xl" id="password">
                        <h3 class="text-lg font-black text-slate-900 dark:text-white mb-6 flex items-center gap-2">
                            <i data-lucide="lock" class="w-5 h-5 text-primary-500"></i> Ubah Password
                        </h3>
                        
                        <form action="{{ route('profil.password') }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PUT')
                            
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Password Saat Ini</label>
                                <input type="password" name="current_password" required 
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>
                            
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Password Baru</label>
                                <input type="password" name="password" required 
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Konfirmasi Password Baru</label>
                                <input type="password" name="password_confirmation" required 
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>

                            <div class="pt-4 text-right">
                                <button type="submit" class="inline-flex items-center gap-2 bg-slate-900 hover:bg-black text-white px-6 py-2.5 rounded-xl font-bold text-sm shadow-md transition">
                                    <i data-lucide="key" class="w-4 h-4"></i> Ubah Password
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </main>
</x-dynamic-component>