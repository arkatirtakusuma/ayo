<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usulan Terkirim — AYO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50">
    <main class="max-w-2xl mx-auto p-4 min-h-screen flex flex-col justify-center">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-green-100 mb-4">
                <span class="text-3xl">✓</span>
            </div>
            <h1 class="text-xl font-semibold text-gray-900 mb-2">Usulan Terkirim</h1>
            <p class="text-sm text-gray-600">Usulan Anda sudah masuk ke bank usulan Musrenbang.</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 mb-4">
            <p class="text-xs text-gray-500 mb-1">Kode Usulan Anda:</p>
            <p class="text-2xl font-mono font-bold text-gray-900 tracking-wider mb-3">{{ $usulan->kode_unik_warga }}</p>
            <p class="text-xs text-gray-500 mb-3">Simpan kode ini untuk cek status tanpa login.</p>
            <button onclick="navigator.clipboard.writeText('{{ $usulan->kode_unik_warga }}'); this.textContent = '✓ Tersalin'; setTimeout(() => this.textContent = 'Salin Kode', 2000);"
                    class="text-sm text-blue-600 hover:text-blue-800">
                Salin Kode
            </button>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
            <p class="text-xs text-gray-500 mb-2">Ringkasan:</p>
            <p class="text-sm text-gray-900 mb-2">"{{ $usulan->permasalahan }}"</p>
            <p class="text-xs text-gray-600">{{ $usulan->lokasi_pekerjaan_teks }}</p>
        </div>

        <div class="space-y-2">
            <a href="{{ route('warga.beranda') }}"
               class="block w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 text-center transition">
                Kembali ke Beranda
            </a>
            <a href="{{ route('warga.usulan.input') }}"
               class="block w-full rounded-lg bg-white hover:bg-gray-50 text-gray-900 font-medium py-3 text-center border border-gray-300 transition">
                Buat Usulan Lain
            </a>
        </div>
    </main>
</body>
</html>