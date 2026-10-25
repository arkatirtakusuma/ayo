<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AYO — Aspirasi YOgyakarta</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 flex items-center justify-center p-4">
    <div class="max-w-lg text-center">
        <h1 class="text-5xl font-bold text-blue-700 mb-2">AYO</h1>
        <p class="text-lg text-gray-700 mb-1">Aspirasi YOgyakarta</p>
        <p class="text-sm text-gray-600 mb-8">
            Suarakan usulanmu untuk kelurahan dan kecamatan.
        </p>

        <div class="space-y-3">
            <a href="{{ route('warga.masuk') }}"
               class="block w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 transition">
                Masuk sebagai Warga
            </a>
            <a href="{{ route('cek-status.form') }}"
               class="block w-full rounded-lg bg-green-600 hover:bg-green-700 text-white font-medium py-3 transition">
                Cek Status Usulan
            </a>
            <a href="{{ route('operator.masuk') }}"
               class="block w-full rounded-lg bg-white hover:bg-gray-50 text-gray-900 font-medium py-3 border border-gray-300 transition">
                Masuk sebagai Operator
            </a>
        </div>

        <p class="text-xs text-gray-500 mt-8">
            Sistem Musrenbang Kewilayahan — Pemerintah Kota Yogyakarta
        </p>
    </div>
</body>
</html>