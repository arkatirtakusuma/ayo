<x-layouts.auth
    title="Masuk Operator — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}"
    :alternate-link="route('warga.masuk')"
    alternate-link-label="← Masuk sebagai warga"
>

    <div class="text-center mb-6">
        <h2 class="text-xl font-extrabold tracking-tight text-white mb-1">Masuk sebagai Operator</h2>
        <p class="text-sm text-white/60">Gunakan email dan password yang diberikan administrator.</p>
    </div>

    <form method="POST" action="{{ route('operator.masuk.submit') }}">
        @csrf
        <div class="mb-4">
            <x-input name="email" label="Email" type="email" :required="true" icon="mail" placeholder="nama@jogjakota.go.id" />
        </div>

        <div class="mb-4">
            <x-input name="password" label="Password" type="password" :required="true" icon="lock" />
        </div>

        <div class="mb-6">
            <label class="inline-flex items-center text-sm text-white/70 cursor-pointer">
                <input type="checkbox" name="remember" value="1"
                       class="rounded border-white/20 bg-white/5 text-primary-600 focus:ring-primary-500 focus:ring-offset-0">
                <span class="ml-2">Ingat saya</span>
            </label>
        </div>

        <x-button type="submit" variant="primary" size="lg" class="w-full">
            Masuk
        </x-button>

        <div class="text-center mt-4">
            <p class="text-sm text-slate-400">
                <a href="{{ route('password.request') }}" class="font-semibold text-primary-400 hover:text-primary-300 transition-colors">Lupa Password?</a>
            </p>
        </div>
    </form>

    {{-- Tautan Navigasi Bawah (Sejajar Kiri & Kanan) --}}
    <div class="mt-8 flex justify-between items-center w-full border-t border-white/10 pt-6">
        {{-- Sisi Kiri: Kembali ke Beranda --}}
        <a href="{{ route('beranda') }}" class="text-xs font-medium text-slate-400 hover:text-white transition-colors flex items-center gap-1">
            <i data-lucide="arrow-left" class="w-3 h-3"></i>
            Kembali
        </a>
        
        {{-- Sisi Kanan: Masuk sebagai Warga --}}
        <a href="{{ route('warga.masuk') }}" class="text-xs font-medium text-slate-400 hover:text-white transition-colors flex items-center gap-1">
            Masuk sebagai Warga
            <i data-lucide="arrow-right" class="w-3 h-3"></i>
        </a>
    </div>

</x-layouts.auth>