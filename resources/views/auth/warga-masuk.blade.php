@extends('layouts.auth')

@section('title', 'Masuk Warga — AYO')

@section('content')
    <h2 class="text-xl font-semibold text-gray-900 mb-1">Masuk sebagai Warga</h2>
    <p class="text-sm text-gray-600 mb-6">Pilih metode verifikasi. Anda tidak perlu registrasi terpisah.</p>

    <form method="POST" action="{{ route('warga.kirim-otp') }}" x-data="{ metode: 'NIK' }">
        @csrf

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Metode</label>
            <div class="grid grid-cols-2 gap-2">
                <label class="cursor-pointer">
                    <input type="radio" name="metode" value="NIK" x-model="metode" checked class="sr-only peer">
                    <div class="rounded-lg border-2 border-gray-200 peer-checked:border-blue-600 peer-checked:bg-blue-50 p-3 text-center text-sm font-medium transition">
                        NIK
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="metode" value="HP" x-model="metode" class="sr-only peer">
                    <div class="rounded-lg border-2 border-gray-200 peer-checked:border-blue-600 peer-checked:bg-blue-50 p-3 text-center text-sm font-medium transition">
                        Nomor HP
                    </div>
                </label>
            </div>
        </div>

        <div class="mb-4">
            <label for="identifier" class="block text-sm font-medium text-gray-700 mb-1">
                <span x-show="metode === 'NIK'">NIK (16 digit)</span>
                <span x-show="metode === 'HP'">Nomor HP</span>
            </label>
            <input type="text"
                   name="identifier"
                   id="identifier"
                   value="{{ old('identifier') }}"
                   required
                   autofocus
                   :placeholder="metode === 'NIK' ? '3471xxxxxxxxxxxx' : '08xxxxxxxxxx'"
                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div class="mb-6">
            <label for="nama" class="block text-sm font-medium text-gray-700 mb-1">
                Nama (opsional)
            </label>
            <input type="text"
                   name="nama"
                   id="nama"
                   value="{{ old('nama') }}"
                   placeholder="Nama lengkap"
                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 transition">
            Kirim Kode OTP
        </button>
    </form>

    <div class="mt-6 pt-6 border-t border-gray-100 text-center">
        <a href="{{ route('operator.masuk') }}" class="text-sm text-gray-600 hover:text-gray-900">
            Masuk sebagai operator →
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
@endsection