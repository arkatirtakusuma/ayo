<x-layouts.auth title="Masuk Warga — AYO">

    <x-card>
        <div class="text-center mb-6">
            <h2 class="text-xl font-extrabold tracking-tight text-slate-900 mb-1">Masuk sebagai Warga</h2>
            <p class="text-sm text-slate-500">Pilih metode verifikasi. Tidak perlu registrasi terpisah.</p>
        </div>

        <form method="POST" action="{{ route('warga.kirim-otp') }}" x-data="{ metode: 'NIK' }">
            @csrf

            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-700 mb-2">Metode</label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="metode" value="NIK" x-model="metode" checked class="sr-only peer">
                        <div class="rounded-lg border-2 border-slate-200 peer-checked:border-primary-600 peer-checked:bg-primary-50 p-3 text-center text-sm font-medium transition">
                            NIK
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="metode" value="HP" x-model="metode" class="sr-only peer">
                        <div class="rounded-lg border-2 border-slate-200 peer-checked:border-primary-600 peer-checked:bg-primary-50 p-3 text-center text-sm font-medium transition">
                            Nomor HP
                        </div>
                    </label>
                </div>
            </div>

            <div class="mb-4">
                <x-input
                    name="identifier"
                    :label="null"
                    :required="true"
                    :hint="null"
                    icon="user"
                    x-bind:placeholder="metode === 'NIK' ? '3471xxxxxxxxxxxx' : '08xxxxxxxxxx'"
                />
                <p class="text-xs text-slate-500 mt-1.5">
                    <span x-show="metode === 'NIK'">Masukkan NIK (16 digit angka).</span>
                    <span x-show="metode === 'HP'">Masukkan nomor HP aktif.</span>
                </p>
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

        <div class="mt-6 pt-6 border-t border-slate-100 text-center">
            <a href="{{ route('operator.masuk') }}" class="text-sm text-slate-600 hover:text-primary-600 transition">
                Masuk sebagai operator →
            </a>
        </div>
    </x-card>

</x-layouts.auth>