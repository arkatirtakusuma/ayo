<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Usulan — AYO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-blue-700">AYO</h1>
            <p class="text-sm text-gray-600">Aspirasi YOgyakarta</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-1">Cek Status Usulan</h2>
            <p class="text-sm text-gray-600 mb-6">Masukkan kode usulan yang Anda terima saat submit.</p>

            <form method="POST" action="{{ route('cek-status.cari') }}">
                @csrf

                <div class="mb-4">
                    <label for="kode" class="block text-sm font-medium text-gray-700 mb-1">
                        Kode Usulan
                    </label>
                    <input type="text"
                           name="kode"
                           id="kode"
                           value="{{ old('kode', $kode) }}"
                           placeholder="YOG-A7B2C9"
                           required
                           maxlength="20"
                           autofocus
                           style="text-transform: uppercase;"
                           class="w-full text-center text-lg tracking-widest font-mono rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Format: XXX-XXXXXX (huruf kapital & angka)</p>
                </div>

                <button type="submit"
                        class="w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 transition">
                    Cek Status
                </button>
            </form>

            <div class="mt-6 pt-6 border-t border-gray-100 text-center space-y-2">
                <a href="{{ route('warga.masuk') }}" class="block text-sm text-gray-600 hover:text-gray-900">
                    Masuk sebagai warga →
                </a>
                <a href="{{ route('beranda') }}" class="block text-sm text-gray-600 hover:text-gray-900">
                    ← Kembali ke beranda
                </a>
            </div>
        </div>
    </div>
</body>
</html>