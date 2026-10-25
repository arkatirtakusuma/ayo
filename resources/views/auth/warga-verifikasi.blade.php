@extends('layouts.auth')

@section('title', 'Verifikasi OTP — AYO')

@section('content')
    <h2 class="text-xl font-semibold text-gray-900 mb-1">Verifikasi Kode OTP</h2>
    <p class="text-sm text-gray-600 mb-6">
        Kode 6 digit telah dikirim ke <strong>{{ $identifier }}</strong>.
    </p>

    <form method="POST" action="{{ route('warga.verifikasi.submit') }}">
        @csrf

        <div class="mb-6">
            <label for="kode" class="block text-sm font-medium text-gray-700 mb-2">Kode OTP</label>
            <input type="text"
                   name="kode"
                   id="kode"
                   inputmode="numeric"
                   pattern="[0-9]{6}"
                   maxlength="6"
                   required
                   autofocus
                   placeholder="000000"
                   class="w-full text-center text-2xl tracking-widest rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 transition">
            Verifikasi & Masuk
        </button>
    </form>

    <div class="mt-6 pt-6 border-t border-gray-100 flex items-center justify-between text-sm">
        <form method="POST" action="{{ route('warga.kirim-ulang') }}">
            @csrf
            <button type="submit" class="text-blue-600 hover:text-blue-800">
                Kirim ulang
            </button>
        </form>
        <a href="{{ route('warga.masuk') }}" class="text-gray-600 hover:text-gray-900">
            Ganti nomor
        </a>
    </div>
@endsection