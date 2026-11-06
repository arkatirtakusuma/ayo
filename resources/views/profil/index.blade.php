@php
    $isOperator = auth()->user()->role->isOperator();
    $layout = $isOperator ? 'layouts.operator' : 'layouts.publik';
    $activeMenu = $isOperator ? 'profil' : '';
@endphp

<x-dynamic-component :component="$layout" title="Profil Saya — AYO" :active-menu="$activeMenu">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Profil Saya</h1>
            <p class="text-sm text-slate-500">Kelola informasi akun dan keamanan Anda.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <!-- Sidebar Info -->
            <div class="md:col-span-1">
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 text-center shadow-sm">
                    <div class="w-24 h-24 mx-auto bg-gradient-to-br from-primary-500 to-indigo-600 rounded-full flex items-center justify-center text-white text-3xl font-extrabold shadow-lg mb-4">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ auth()->user()->name }}</h2>
                    <p class="text-xs text-slate-500">{{ auth()->user()->email ?? auth()->user()->nik }}</p>
                    
                    <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Wilayah Anda</div>
                        <div class="text-sm font-semibold text-slate-700 dark:text-slate-300 mt-1">
                            {{ label_kelurahan() }} {{ auth()->user()->wilayah->nama ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Edit -->
            <div class="md:col-span-2 space-y-6">
                <!-- Form Profil -->
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white mb-4">Informasi Pribadi</h3>
                    
                    <form action="{{ route('profil.update') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Nama Lengkap</label>
                            <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required 
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                        </div>
                        
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Nomor HP</label>
                            <input type="text" name="no_hp" value="{{ old('no_hp', auth()->user()->no_hp) }}" 
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                        </div>
                    </form>
                </div>

                <!-- Form Password -->
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm" id="password">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white mb-4">Ubah Password</h3>
                    
                    <form action="{{ route('profil.password') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Password Saat Ini</label>
                            <input type="password" name="current_password" required 
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                        </div>
                        
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Password Baru</label>
                            <input type="password" name="password" required 
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" required 
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-dynamic-component>