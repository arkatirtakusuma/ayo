<x-layouts.auth>
    <div class="w-full max-w-md mx-auto">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-white mb-2">Lupa Password</h1>
            <p class="text-sm text-slate-400">Masukkan email Anda yang terdaftar untuk menerima tautan reset.</p>
        </div>

        <div class="bg-white/5 border border-white/10 rounded-2xl p-6 backdrop-blur-xl shadow-2xl">
            @if (session('sukses'))
                <div class="mb-4 p-3 bg-emerald-500/10 border border-emerald-500/20 rounded-lg text-sm text-emerald-400">
                    {{ session('sukses') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 p-3 bg-red-500/10 border border-red-500/20 rounded-lg text-sm text-red-400">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>

                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-lg px-4 py-3 transition shadow-lg shadow-primary-600/30">
                    Kirim Tautan Reset
                </button>

                <p class="text-center text-xs text-slate-400 mt-4">
                    Ingat password Anda? <a href="{{ route('warga.masuk') }}" class="text-primary-400 hover:underline">Kembali ke Login</a>
                </p>
            </form>
        </div>
    </div>
</x-layouts.auth>