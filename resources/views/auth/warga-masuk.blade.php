<x-layouts.auth
    title="Masuk Warga — AYO"
    :alternate-link="route('operator.masuk')"
    alternate-link-label="Masuk sebagai operator →"
>

    <div class="text-center mb-6">
        <h2 class="text-xl font-extrabold tracking-tight text-white mb-1">Masuk sebagai Warga</h2>
        <p class="text-sm text-white/60">Pilih metode verifikasi. Tidak perlu registrasi terpisah.</p>
    </div>

    <form method="POST" action="{{ route('warga.kirim-otp') }}" x-data="{ metode: 'NIK' }">
        @csrf

        <div class="mb-4">
            <label class="block text-sm font-medium text-white/80 mb-2">Metode</label>
            <div class="grid grid-cols-2 gap-2">
                <label class="cursor-pointer">
                    <input type="radio" name="metode" value="NIK" x-model="metode" checked class="sr-only peer">
                    <div class="rounded-lg border-2 border-white/10 peer-checked:border-primary-500 peer-checked:bg-primary-500/10 bg-white/5 p-3 text-center text-sm font-medium text-white/80 peer-checked:text-white transition">
                        NIK
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="metode" value="HP" x-model="metode" class="sr-only peer">
                    <div class="rounded-lg border-2 border-white/10 peer-checked:border-primary-500 peer-checked:bg-primary-500/10 bg-white/5 p-3 text-center text-sm font-medium text-white/80 peer-checked:text-white transition">
                        Nomor HP
                    </div>
                </label>
            </div>
        </div>

        <div class="mb-4">
            <x-input
                name="identifier"
                label="NIK atau Nomor HP"
                :required="true"
                icon="user"
                x-bind:placeholder="metode === 'NIK' ? '3471xxxxxxxxxxxx' : '08xxxxxxxxxx'"
            />
        </div>

        <div class="mb-6">
            <x-input
                name="nama"
                label="Nama (opsional)"
                placeholder="Nama lengkap"
            />
        </div>

        <x-button type="submit" variant="primary" size="lg" class="w-full" icon-right="arrow-right">
            Kirim Kode OTP
        </x-button>
    </form>

</x-layouts.auth>