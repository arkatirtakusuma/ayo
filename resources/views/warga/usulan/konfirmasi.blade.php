<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi — AYO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50">
    <header class="bg-white border-b border-gray-200 sticky top-0 z-10">
        <div class="max-w-2xl mx-auto px-4 py-3 flex items-center gap-3">
            <a href="{{ route('warga.usulan.input') }}" class="text-gray-600 hover:text-gray-900">←</a>
            <h1 class="font-semibold text-gray-900">Konfirmasi Usulan</h1>
        </div>
    </header>

    <main class="max-w-2xl mx-auto p-4 pb-24">
        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
            <h3 class="text-sm font-semibold text-gray-900 mb-2">Usulan Anda</h3>
            <p class="text-sm text-gray-700 mb-3">"{{ $data['permasalahan'] }}"</p>

            <div class="border-t border-gray-100 pt-3 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">Kategori</span>
                    <span class="text-gray-900 text-right">{{ $kategori?->nama_kategori ?? '—' }}</span>
                </div>
                @if ($item)
                    <div class="flex justify-between">
                        <span class="text-gray-500">Item</span>
                        <span class="text-gray-900 text-right">{{ $item->nama_item }}</span>
                    </div>
                @endif
                <div class="flex justify-between">
                    <span class="text-gray-500">Lokasi</span>
                    <span class="text-gray-900 text-right">{{ $data['lokasi_pekerjaan_teks'] }}</span>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('warga.usulan.simpan') }}" id="formSubmit">
            @csrf

            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
                <h3 class="text-sm font-semibold text-gray-900 mb-2">Kelompok sasaran (opsional)</h3>
                <p class="text-xs text-gray-500 mb-3">Centang yang sesuai — boleh lebih dari satu.</p>

                <div class="grid grid-cols-2 gap-2">
                    @foreach (['miskin' => 'Miskin', 'difabel' => 'Difabel', 'anak' => 'Anak', 'perempuan' => 'Perempuan', 'lansia' => 'Lansia'] as $key => $label)
                        <label class="flex items-center gap-2 rounded-lg border border-gray-200 p-2 cursor-pointer">
                            <input type="checkbox" name="sasaran_{{ $key }}" value="1"
                                   class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                   @checked($data['sasaran_' . $key] ?? false)>
                            <span class="text-sm text-gray-700">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
                <h3 class="text-sm font-semibold text-gray-900 mb-2">Kontak (opsional)</h3>
                <input type="text" name="contact_person" value="{{ $data['contact_person'] ?? '' }}"
                       placeholder="Nama" class="w-full rounded-lg border-gray-300 mb-2">
                <input type="text" name="contact_hp" value="{{ $data['contact_hp'] ?? auth()->user()->no_hp }}"
                       placeholder="Nomor HP" class="w-full rounded-lg border-gray-300">
            </div>

            <div id="status-lokasi" class="mb-4 rounded-lg bg-gray-100 border border-gray-200 p-3 text-xs text-gray-700 hidden">
                <span id="status-lokasi-teks"></span>
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 transition">
                Kirim Usulan
            </button>
        </form>
    </main>

    <script>
        (function() {
            const statusEl = document.getElementById('status-lokasi');
            const teksEl = document.getElementById('status-lokasi-teks');
            const form = document.getElementById('formSubmit');

            function tampilStatus(teks) {
                statusEl.classList.remove('hidden');
                teksEl.textContent = teks;
            }

            if (! navigator.geolocation) {
                tampilStatus('📍 Lokasi tidak tersedia di browser ini. Usulan tetap dikirim.');
                return;
            }

            tampilStatus('📍 Mengambil lokasi...');

            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    [['lokasi_pelapor_lat', pos.coords.latitude],
                     ['lokasi_pelapor_lng', pos.coords.longitude],
                     ['lokasi_pelapor_akurasi', pos.coords.accuracy]].forEach(function(pair) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = pair[0];
                        input.value = pair[1];
                        form.appendChild(input);
                    });
                    tampilStatus('📍 Lokasi tersimpan.');
                },
                function() {
                    tampilStatus('📍 Lokasi tidak tersedia. Usulan tetap dikirim.');
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        })();
    </script>
</body>
</html>