<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Operator — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50">
    <header class="bg-white border-b border-gray-200">
        <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between">
            <div>
                <h1 class="text-lg font-bold text-blue-700">AYO</h1>
                <p class="text-xs text-gray-500">Panel Operator</p>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="text-sm font-medium text-gray-900">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-500">{{ auth()->user()->role?->label() }}</p>
                </div>
                <form method="POST" action="{{ route('operator.keluar') }}">
                    @csrf
                    <button type="submit" class="text-sm text-gray-600 hover:text-gray-900">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto p-4">
        @if (session('sukses'))
            <div class="mb-4 rounded-lg bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                {{ session('sukses') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-2">
                Panel {{ auth()->user()->role?->label() }}
            </h2>
            <p class="text-sm text-gray-600">
                Dashboard sedang dalam pengembangan. Segera hadir: antrean usulan, verifikasi, dan rekap.
            </p>
        </div>
    </main>
</body>
</html>