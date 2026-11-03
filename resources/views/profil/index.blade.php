@php
    $layout = auth()->user()->isWarga() ? 'layouts.app' : 'layouts.operator';
@endphp

<x-dynamic-component :component="$layout" title="Profil Saya — AYO" activeMenu="profil">
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Profil Saya</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola data diri, domisili, dan keamanan akun Anda.</p>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
        @endif
        @if ($errors->any())
            <x-alert type="error" class="mb-4">
                @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </x-alert>
        @endif

        <div class="grid md:grid-cols-2 gap-6">
            {{-- Form Data Diri --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 shadow-sm">
                <h2 class="text-sm font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400 mb-4">Data Diri & Domisili</h2>
                <form method="POST" action="{{ route('profil.update') }}" class="space-y-4">
                    @csrf @method('PUT')
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required 
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    </div>
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required 
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">NIK</label>
                            <input type="text" name="nik" value="{{ old('nik', $user->nik) }}" maxlength="16" 
                                   class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">No HP</label>
                            <input type="text" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" 
                                   class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Alamat Rumah (Jalan, Kampung)</label>
                        <input type="text" name="alamat" value="{{ old('alamat', $user->alamat) }}" required
                                class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    </div>
                    
                    @if($user->isWarga())
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">RT</label>
                            <input type="text" name="rt" value="{{ old('rt', $user->rt) }}" 
                                   class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">RW</label>
                            <input type="text" name="rw" value="{{ old('rw', $user->rw) }}" 
                                   class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ label_kelurahan() }}</label>
                        <select name="id_wilayah" 
                                class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                            <option value="">— Pilih —</option>
                            @foreach($wilayahs as $w)
                                <option value="{{ $w->id }}" {{ old('id_wilayah', $user->id_wilayah) == $w->id ? 'selected' : '' }}>{{ $w->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ label_wilayah() }}</label>
                        <input type="text" value="{{ $user->wilayah?->induk?->nama ?? '-' }}" disabled
                               class="w-full rounded-lg border border-slate-200 dark:border-white/5 bg-slate-100 dark:bg-white/10 text-sm px-3 py-2 text-slate-500 cursor-not-allowed">
                        <p class="text-[10px] text-slate-500 mt-1">Otomatis menyesuaikan {{ label_kelurahan() }}.</p>
                    </div>
                    @endif

                    <button type="submit" class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition shadow-sm">
                        Simpan Profil
                    </button>
                </form>
            </div>

            {{-- Form Ganti Password --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 h-fit shadow-sm">
                <h2 class="text-sm font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 mb-4">Keamanan Akun</h2>
                <form method="POST" action="{{ route('profil.password') }}" class="space-y-4">
                    @csrf @method('PUT')
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Password Saat Ini</label>
                        <input type="password" name="current_password" required 
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Password Baru</label>
                        <input type="password" name="password" required 
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" required 
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500">
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2.5 transition shadow-sm">
                        Ubah Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-dynamic-component>