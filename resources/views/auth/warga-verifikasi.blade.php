<x-layouts.auth title="Verifikasi OTP — AYO">

    <x-card>
        <div class="text-center mb-6">
            <div class="w-12 h-12 mx-auto rounded-full bg-primary-50 flex items-center justify-center mb-4">
                <i data-lucide="shield-check" class="w-6 h-6 text-primary-600"></i>
            </div>
            <h2 class="text-xl font-extrabold tracking-tight text-slate-900 mb-1">Verifikasi Kode OTP</h2>
            <p class="text-sm text-slate-500">
                Kode 6 digit telah dikirim ke <strong class="text-slate-700">{{ $identifier }}</strong>
            </p>
        </div>

        <form method="POST" action="{{ route('warga.verifikasi.submit') }}">
            @csrf

            <div class="mb-6">
                <label for="kode" class="block text-sm font-medium text-slate-700 mb-2 text-center">
                    Masukkan Kode
                </label>
                <input type="text" name="kode" id="kode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                       required autofocus placeholder="000000"
                       class="w-full text-center text-2xl tracking-[0.5em] font-mono rounded-lg border-slate-300 focus:border-primary-500 focus:ring-2 focus:ring-primary-100 transition">
            </div>

            <x-button type="submit" variant="primary" size="lg" class="w-full">
                Verifikasi & Masuk
            </x-button>
        </form>

        <div class="mt-6 pt-6 border-t border-slate-100 flex items-center justify-between text-sm">
            <form method="POST" action="{{ route('warga.kirim-ulang') }}">
                @csrf
                <button type="submit" class="text-primary-600 hover:text-primary-700 font-medium">
                    Kirim ulang kode
                </button>
            </form>
            <a href="{{ route('warga.masuk') }}" class="text-slate-600 hover:text-slate-900">
                Ganti nomor
            </a>
        </div>
    </x-card>

</x-layouts.auth>