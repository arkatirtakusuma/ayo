@php
    $layout = auth()->user()->isWarga() ? 'layouts.app' : 'layouts.operator';
@endphp

<x-dynamic-component :component="$layout" title="Profil Saya — AYO">
    <div class="max-w-4xl mx-auto py-6">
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
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h2 class="text-sm font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400 mb-4">Data Diri & Domisili</h2>
                <form method="POST" action="{{ route('profil.update') }}" class="space-y-4">
                    @csrf @method('PUT')
                    
                    <div>
                        <label class="block text-xs font-medium mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ $user->name }}" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Email</label>
                        <input type="email" name="email" value="{{ $user->email }}" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">NIK</label>
                            <input type="text" name="nik" value="{{ $user->nik }}" maxlength="16" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">No HP</label>
                            <input type="text" name="no_hp" value="{{ $user->no_hp }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        </div>
                    </div>
                    
                    @if($user->isWarga())
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">RT</label>
                            <input type="text" name="rt" value="{{ $user->rt }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">RW</label>
                            <input type="text" name="rw" value="{{ $user->rw }}" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">{{ label_kelurahan() }}</label>
                        <select name="id_wilayah" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                            <option value="">— Pilih —</option>
                            @foreach($wilayahs as $w)
                                <option value="{{ $w->id }}" {{ $user->id_wilayah == $w->id ? 'selected' : '' }}>{{ $w->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <button type="submit" class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition">Simpan Profil</button>
                </form>
            </div>

            {{-- Form Ganti Password --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 h-fit">
                <h2 class="text-sm font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 mb-4">Keamanan Akun</h2>
                <form method="POST" action="{{ route('profil.password') }}" class="space-y-4">
                    @csrf @method('PUT')
                    
                    <div>
                        <label class="block text-xs font-medium mb-1">Password Saat Ini</label>
                        <input type="password" name="current_password" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Password Baru</label>
                        <input type="password" name="password" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2.5 transition">Ubah Password</button>
                </form>
            </div>
        </div>
    </div>
</x-dynamic-component>