<x-layouts.auth title="Masuk Warga — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" :alternate-link="route('operator.masuk')" alternate-link-label="Masuk sebagai operator →">

    @if (config('app.otp_bypass', false))
        <div class="mb-5 rounded-lg border border-amber-400 bg-amber-500/20 p-3">
            <div class="flex items-start gap-2">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-300 flex-shrink-0 mt-0.5"></i>
                <p class="text-xs text-amber-200 leading-relaxed">
                    <strong class="text-amber-300">Mode Testing:</strong> OTP dimatikan. Setelah submit, Anda bisa memasukkan kode apa saja.
                </p>
            </div>
        </div>
    @endif

    <div class="text-center mb-6">
        <h2 class="text-xl font-extrabold tracking-tight text-white mb-1">Masuk sebagai Warga</h2>
        <p class="text-sm text-white/60">Pilih metode verifikasi. Tidak perlu registrasi terpisah.</p>
    </div>

    <form method="POST" action="{{ route('warga.kirim-otp') }}" x-data="{ metode: 'NIK' }">
        @csrf

        <div class="mb-4">
            <label class="block text-sm font-medium text-white/80 mb-2">Metode</label>
            
            {{-- MENGUBAH GRID MENJADI 3 KOLOM --}}
            <div class="grid grid-cols-3 gap-2">
                <label class="cursor-pointer">
                    <input type="radio" name="metode" value="NIK" x-model="metode" checked class="sr-only peer">
                    <div class="rounded-lg border-2 border-white/10 peer-checked:border-primary-500 peer-checked:bg-primary-500/10 bg-white/5 p-3 text-center text-xs sm:text-sm font-medium text-white/80 peer-checked:text-white transition">
                        NIK
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="metode" value="HP" x-model="metode" class="sr-only peer">
                    <div class="rounded-lg border-2 border-white/10 peer-checked:border-primary-500 peer-checked:bg-primary-500/10 bg-white/5 p-3 text-center text-xs sm:text-sm font-medium text-white/80 peer-checked:text-white transition">
                        No. HP
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="metode" value="EMAIL" x-model="metode" class="sr-only peer">
                    <div class="rounded-lg border-2 border-white/10 peer-checked:border-primary-500 peer-checked:bg-primary-500/10 bg-white/5 p-3 text-center text-xs sm:text-sm font-medium text-white/80 peer-checked:text-white transition">
                        Email
                    </div>
                </label>
            </div>
        </div>

        <div class="mb-4">
            <x-input
                name="identifier"
                label="NIK / No. HP / Email"
                :required="true"
                icon="user"
                x-bind:placeholder="metode === 'NIK' ? '3471xxxxxxxxxxxx' : (metode === 'HP' ? '08xxxxxxxxxx' : 'nama@email.com')"
            />
        </div>

        {{-- INPUT PASSWORD --}}
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Password <span class="text-red-400">*</span></label>
            <input type="password" name="password" required placeholder="Masukkan password Anda" 
                   class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
        </div>

        <x-button type="submit" variant="primary" size="lg" class="w-full mt-8" icon-right="arrow-right">
            Kirim Kode OTP
        </x-button>
    </form>

    <div class="mt-6 pt-6 border-t border-white/10 text-center">
        <p class="text-sm text-slate-400">
            Belum punya akun? 
            <a href="{{ route('warga.daftar') }}" class="font-semibold text-primary-400 hover:text-primary-300 transition-colors">
                Daftar Sekarang &rarr;
            </a>
        </p>
        <div class="text-center mt-4">
            <p class="text-sm text-slate-400">
                <a href="{{ route('password.request') }}" class="font-semibold text-primary-400 hover:text-primary-300 transition-colors">Lupa Password?</a>
            </p>
        </div>
    </div>

    <div class="mt-8 flex justify-between items-center w-full">
        <a href="{{ route('beranda') }}" class="text-xs font-medium text-slate-400 hover:text-white transition-colors flex items-center gap-1">
            <i data-lucide="arrow-left" class="w-3 h-3"></i>
            Kembali
        </a>
        
        <a href="{{ route('operator.masuk') }}" class="text-xs font-medium text-slate-400 hover:text-white transition-colors flex items-center gap-1">
            Masuk sebagai Operator
            <i data-lucide="arrow-right" class="w-3 h-3"></i>
        </a>
    </div>

</x-layouts.auth>