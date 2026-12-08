<x-layouts.auth title="Verifikasi OTP — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}">

    {{-- ⚠️ Banner Mode Testing — hanya tampil saat OTP_BYPASS=true --}}
    @if (config('app.otp_bypass', false))
        <div class="mb-5 rounded-lg border-2 border-amber-400 bg-amber-500/20 p-3">
            <div class="flex items-start gap-2">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-300 flex-shrink-0 mt-0.5"></i>
                <div class="text-xs text-amber-100 leading-relaxed">
                    <strong class="text-amber-300 text-sm block mb-1">Mode Testing Aktif</strong>
                    Verifikasi OTP dimatikan. Anda bisa memasukkan kode apa saja (6 digit, mis.
                    <code class="font-mono bg-amber-500/30 text-amber-200 px-1.5 py-0.5 rounded">000000</code>).
                </div>
            </div>
        </div>
    @endif

    <div class="text-center mb-6">
        <div class="w-14 h-14 mx-auto rounded-full bg-primary-500/20 border border-primary-400/30 flex items-center justify-center mb-4">
            <i data-lucide="shield-check" class="w-7 h-7 text-primary-300"></i>
        </div>
        <h2 class="text-xl font-extrabold tracking-tight text-white mb-1">Verifikasi Kode OTP</h2>
        <p class="text-sm text-white/60">
            Kode 6 digit telah dikirim ke <strong class="text-white">{{ $identifier }}</strong>
        </p>
    </div>

    <form method="POST" action="{{ route('warga.verifikasi.submit') }}">
        @csrf

        <div class="mb-6">
            <label for="kode" class="block text-sm font-medium text-white/80 mb-2 text-center">
                Masukkan Kode
            </label>
            <input type="text" name="kode" id="kode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                   required autofocus placeholder="000000"
                   class="w-full text-center text-2xl tracking-[0.5em] font-mono rounded-lg border border-white/10 bg-white/5 text-white placeholder:text-white/20 focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition">
        </div>

        <x-button type="submit" variant="primary" size="lg" class="w-full">
            Verifikasi & Masuk
        </x-button>
    </form>

    <div class="mt-6 pt-6 border-t border-white/10 flex items-center justify-between text-sm">
        <form method="POST" action="{{ route('warga.kirim-ulang') }}">
            @csrf
            <button type="submit" class="text-primary-400 hover:text-primary-300 font-medium transition">
                Kirim ulang kode
            </button>
        </form>
        <a href="{{ route('warga.masuk') }}" class="text-white/60 hover:text-white transition">
            Ganti nomor
        </a>
    </div>

</x-layouts.auth>