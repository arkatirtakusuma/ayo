<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Usulan — AYO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50">
    <header class="bg-white border-b border-gray-200 sticky top-0 z-10">
        <div class="max-w-2xl mx-auto px-4 py-3 flex items-center gap-3">
            <a href="{{ route('warga.beranda') }}" class="text-gray-600 hover:text-gray-900">←</a>
            <h1 class="font-semibold text-gray-900">Buat Usulan Baru</h1>
        </div>
    </header>

    <main class="max-w-2xl mx-auto p-4 pb-24">
        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('warga.usulan.rekomendasi') }}" id="formInput">
            @csrf

            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
                <label class="block text-sm font-medium text-gray-900 mb-2">
                    Apa yang ingin Anda usulkan? <span class="text-red-500">*</span>
                </label>
                <textarea name="permasalahan" rows="5" required minlength="20" maxlength="2000"
                          placeholder="Contoh: trotoar depan pasar rusak, sering bikin orang jatuh"
                          class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('permasalahan') }}</textarea>
                <p class="text-xs text-gray-500 mt-1">Tulis dengan bahasa sehari-hari. Minimal 20 karakter.</p>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
                <label class="block text-sm font-medium text-gray-900 mb-2">
                    Lokasi pekerjaan yang diusulkan <span class="text-red-500">*</span>
                </label>
                <input type="text" name="lokasi_pekerjaan_teks" required maxlength="500"
                       value="{{ old('lokasi_pekerjaan_teks') }}"
                       placeholder="Contoh: Jl. Malioboro depan Gedung Agung, RT 45 RW 12"
                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                <p class="text-xs text-gray-500 mt-1">Sebutkan nama jalan, patokan, RT/RW, atau kampung.</p>
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 transition">
                Lanjut — Cari Rekomendasi
            </button>
        </form>
    </main>
</body>
</html>