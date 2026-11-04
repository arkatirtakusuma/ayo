<x-layouts.auth>
    <div class="w-full max-w-md mx-auto">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-white mb-2">Buat Password Baru</h1>
            <p class="text-sm text-slate-400">Silakan tentukan password baru untuk akun Anda.</p>
        </div>

        <div class="bg-white/5 border border-white/10 rounded-2xl p-6 backdrop-blur-xl shadow-2xl">
            @if ($errors->any())
                <div class="mb-4 p-3 bg-red-500/10 border border-red-500/20 rounded-lg text-sm text-red-400">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Email</label>
                    <input type="email" name="email" value="{{ $email ?? old('email') }}" required readonly
                           class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white/50 cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Password Baru</label>
                    <input type="password" name="password" required minlength="6"
                           class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" required minlength="6"
                           class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>

                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-lg px-4 py-3 transition shadow-lg shadow-primary-600/30">
                    Simpan Password Baru
                </button>
            </form>
        </div>
    </div>
</x-layouts.auth>