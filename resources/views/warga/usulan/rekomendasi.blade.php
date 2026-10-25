<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekomendasi — AYO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50">
    <header class="bg-white border-b border-gray-200 sticky top-0 z-10">
        <div class="max-w-2xl mx-auto px-4 py-3 flex items-center gap-3">
            <a href="{{ route('warga.usulan.input') }}" class="text-gray-600 hover:text-gray-900">←</a>
            <h1 class="font-semibold text-gray-900">Pilih Kategori Usulan</h1>
        </div>
    </header>

    <main class="max-w-2xl mx-auto p-4">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
            <p class="text-xs text-gray-500 mb-1">Usulan Anda:</p>
            <p class="text-sm text-gray-900">"{{ $input['permasalahan'] }}"</p>
            @if (! empty($input['lokasi_pekerjaan_teks']))
                <p class="text-xs text-gray-500 mt-2">Lokasi: {{ $input['lokasi_pekerjaan_teks'] }}</p>
            @endif
        </div>

        @if ($hasil->isEmpty())
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 text-center mb-4">
                <p class="text-sm text-gray-600 mb-3">
                    Rekomendasi tidak tersedia. Anda tetap bisa melanjutkan — petugas akan membantu mencocokkan.
                </p>
                <form method="POST" action="{{ route('warga.usulan.konfirmasi') }}">
                    @csrf
                    <input type="hidden" name="permasalahan" value="{{ $input['permasalahan'] }}">
                    <input type="hidden" name="lokasi_pekerjaan_teks" value="{{ $input['lokasi_pekerjaan_teks'] }}">
                    <input type="hidden" name="manfaat" value="{{ $input['manfaat'] ?? '' }}">
                    <input type="hidden" name="id_kategori_item" value="{{ \App\Models\KategoriItem::first()?->id }}">
                    <button type="submit" class="w-full rounded-lg bg-gray-900 hover:bg-gray-800 text-white font-medium py-3 transition">
                        Lanjutkan Tanpa Rekomendasi
                    </button>
                </form>
            </div>
        @else
            <p class="text-sm text-gray-600 mb-3">Pilih salah satu kategori di bawah, lalu klik "Lanjut":</p>

            <form method="POST" action="{{ route('warga.usulan.konfirmasi') }}" id="formPilih">
                @csrf
                <input type="hidden" name="permasalahan" value="{{ $input['permasalahan'] }}">
                <input type="hidden" name="lokasi_pekerjaan_teks" value="{{ $input['lokasi_pekerjaan_teks'] }}">
                <input type="hidden" name="manfaat" value="{{ $input['manfaat'] ?? '' }}">
                <input type="hidden" name="id_kategori_item" id="input_kategori" value="">
                <input type="hidden" name="id_item_kamus" id="input_item" value="">

                <div class="space-y-3 mb-6">
                    @foreach ($hasil as $row)
                        <label class="block cursor-pointer">
                            <input type="radio"
                                   name="pilihan"
                                   value="{{ $row->id_kategori_item }}|{{ $row->id }}"
                                   data-kategori="{{ $row->id_kategori_item }}"
                                   data-item="{{ $row->id }}"
                                   class="sr-only peer pilihan-radio"
                                   onchange="pilihKartu(this)">
                            <div class="kartu rounded-xl border-2 border-gray-200 bg-white peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:ring-2 peer-checked:ring-blue-200 p-4 transition">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex-1">
                                        <p class="text-xs text-gray-500 mb-1">{{ $row->nama_kategori }}</p>
                                        <p class="text-sm font-medium text-gray-900">{{ $row->nama_item }}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="inline-block rounded-full bg-blue-100 text-blue-800 text-xs font-medium px-2 py-1">
                                            {{ round($row->similarity * 100) }}%
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>

                <p id="pesan-pilih" class="text-sm text-red-600 mb-3 hidden">
                    Silakan pilih salah satu kategori terlebih dahulu.
                </p>

                <button type="submit" id="btn-lanjut"
                        class="w-full rounded-lg bg-gray-300 text-white font-medium py-3 transition cursor-not-allowed"
                        disabled>
                    Lanjut ke Konfirmasi
                </button>
            </form>
        @endif
    </main>

    <script>
        function pilihKartu(radio) {
            document.getElementById('input_kategori').value = radio.dataset.kategori;
            document.getElementById('input_item').value = radio.dataset.item;

            const btn = document.getElementById('btn-lanjut');
            btn.disabled = false;
            btn.classList.remove('bg-gray-300', 'cursor-not-allowed');
            btn.classList.add('bg-blue-600', 'hover:bg-blue-700');

            document.getElementById('pesan-pilih').classList.add('hidden');
        }

        document.getElementById('formPilih')?.addEventListener('submit', function(e) {
            const kategori = document.getElementById('input_kategori').value;
            if (! kategori) {
                e.preventDefault();
                document.getElementById('pesan-pilih').classList.remove('hidden');
            }
        });
    </script>
</body>
</html>