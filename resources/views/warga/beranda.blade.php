<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Warga — AYO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50">
    <header class="bg-white border-b border-gray-200">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
            <div>
                <h1 class="text-lg font-bold text-blue-700">AYO</h1>
                <p class="text-xs text-gray-500">Aspirasi YOgyakarta</p>
            </div>
            <form method="POST" action="{{ route('keluar') }}">
                @csrf
                <button type="submit" class="text-sm text-gray-600 hover:text-gray-900">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main class="max-w-4xl mx-auto p-4">
        @if (session('sukses'))
            <div class="mb-4 rounded-lg bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                {{ session('sukses') }}
            </div>
        @endif
    
        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
    
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 mb-4">
            <h2 class="text-xl font-semibold text-gray-900 mb-1">Halo, {{ auth()->user()->name }} 👋</h2>
            <p class="text-sm text-gray-600">Suarakan usulanmu untuk kelurahan dan kecamatan.</p>
        </div>
    
        <a href="{{ route('warga.usulan.input') }}"
           class="block w-full rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-medium py-4 text-center transition shadow-sm mb-3">
            + Buat Usulan Baru
        </a>
    </main>
</body>
</html>