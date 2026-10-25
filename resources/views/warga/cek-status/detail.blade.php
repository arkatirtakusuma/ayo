<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status {{ $usulan->kode_unik_warga }} — AYO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50">
    <header class="bg-white border-b border-gray-200 sticky top-0 z-10">
        <div class="max-w-2xl mx-auto px-4 py-3 flex items-center gap-3">
            <a href="{{ route('cek-status.form') }}" class="text-gray-600 hover:text-gray-900">←</a>
            <h1 class="font-semibold text-gray-900">Status Usulan</h1>
        </div>
    </header>

    <main class="max-w-2xl mx-auto p-4 pb-24">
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

        {{-- Kode & Status --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
            <div class="flex items-start justify-between gap-3 mb-3">
                <div>
                    <p class="text-xs text-gray-500 mb-1">Kode Usulan</p>
                    <p class="text-lg font-mono font-bold text-gray-900">{{ $usulan->kode_unik_warga }}</p>
                </div>
                <span class="inline-block rounded-full px-3 py-1 text-xs font-medium
                    @if ($usulan->status->adalahFinal() && $usulan->status->value === 'SELESAI') bg-green-100 text-green-800
                    @elseif ($usulan->status->tahap() === 0) bg-red-100 text-red-800
                    @else bg-blue-100 text-blue-800 @endif">
                    {{ $usulan->status->label() }}
                </span>
            </div>

            <p class="text-sm text-gray-700 mb-3">"{{ $usulan->permasalahan }}"</p>

            <div class="border-t border-gray-100 pt-3 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">Lokasi</span>
                    <span class="text-gray-900 text-right">{{ $usulan->lokasi_pekerjaan_teks ?? '—' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Wilayah</span>
                    <span class="text-gray-900 text-right">{{ $usulan->wilayah?->nama ?? '—' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Tanggal usulan</span>
                    <span class="text-gray-900 text-right">{{ $usulan->created_at->format('d M Y, H:i') }}</span>
                </div>
            </div>
        </div>

        {{-- Progress Stepper --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
            <h3 class="text-sm font-semibold text-gray-900 mb-3">Progres Usulan</h3>

            @php
                $tahapSekarang = $usulan->status->tahap();
                $final = $usulan->status->adalahFinal();
                $tahapan = [
                    1 => 'Diterima',
                    2 => 'Diverifikasi',
                    3 => 'Diteruskan',
                    4 => 'Ditanggapi',
                    5 => 'Selesai',
                ];
            @endphp

            <div class="space-y-3">
                @foreach ($tahapan as $num => $label)
                    @php
                        $selesai = $tahapSekarang > $num || ($tahapSekarang === $num && $num === 5);
                        $aktif = $tahapSekarang === $num && $num !== 5;
                    @endphp
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center
                            @if ($selesai) bg-green-500 text-white
                            @elseif ($aktif) bg-blue-500 text-white
                            @else bg-gray-200 text-gray-500 @endif">
                            @if ($selesai)
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            @else
                                {{ $num }}
                            @endif
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium
                                @if ($selesai || $aktif) text-gray-900
                                @else text-gray-400 @endif">
                                {{ $label }}
                            </p>
                            @if ($aktif)
                                <p class="text-xs text-blue-600">Sedang berlangsung</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($tahapSekarang === 0)
                <div class="mt-3 rounded-lg bg-yellow-50 border border-yellow-200 p-3 text-xs text-yellow-800">
                    Usulan ini berada dalam status khusus ({{ $usulan->status->label() }}). Hubungi kelurahan untuk info lebih lanjut.
                </div>
            @endif

            @if ($sisaWaktu['ada_deadline'] && ! $final)
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <p class="text-xs text-gray-500">Sisa waktu tahap saat ini:</p>
                    <p class="text-sm font-medium {{ $sisaWaktu['lewat'] ? 'text-red-600' : 'text-blue-600' }}">
                        {{ $sisaWaktu['label'] }}
                    </p>
                </div>
            @endif
        </div>

        {{-- Timeline --}}
        @if ($riwayat->isNotEmpty())
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Riwayat Aktivitas</h3>
                <div class="space-y-3">
                    @foreach ($riwayat as $r)
                        <div class="flex gap-3 text-sm">
                            <div class="flex-shrink-0 w-2 h-2 rounded-full bg-blue-500 mt-1.5"></div>
                            <div class="flex-1">
                                <p class="text-gray-900">{{ \App\Enums\StatusUsulan::from($r->status_baru)->label() }}</p>
                                @if ($r->catatan)
                                    <p class="text-xs text-gray-600 mt-0.5">{{ $r->catatan }}</p>
                                @endif
                                <p class="text-xs text-gray-400 mt-0.5">{{ $r->waktu->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Tanya Progres --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
            <h3 class="text-sm font-semibold text-gray-900 mb-3">Tanya Progres</h3>

            @if ($pertanyaan->isNotEmpty())
                <div class="mb-4 space-y-3">
                    @foreach ($pertanyaan as $p)
                        <div class="rounded-lg bg-gray-50 p-3">
                            <p class="text-xs text-gray-500 mb-1">
                                {{ $p->nama_penanya ?? 'Warga' }} — {{ $p->diajukan_pada->format('d M Y, H:i') }}
                            </p>
                            <p class="text-sm text-gray-900">{{ $p->pertanyaan }}</p>
                            @if ($p->jawaban)
                                <div class="mt-2 pl-3 border-l-2 border-blue-300">
                                    <p class="text-xs text-blue-600 mb-1">
                                        Dijawab {{ $p->dijawab_pada?->format('d M Y, H:i') }}
                                    </p>
                                    <p class="text-sm text-gray-700">{{ $p->jawaban }}</p>
                                </div>
                            @else
                                <p class="text-xs text-gray-500 mt-2 italic">Menunggu jawaban petugas</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('cek-status.tanya', ['kode' => $usulan->kode_unik_warga]) }}">
                @csrf

                @if (! $bolehTanya)
                    <div class="mb-3 grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs text-gray-600 mb-1">Nama <span class="text-red-500">*</span></label>
                            <input type="text" name="nama_penanya" required maxlength="100"
                                   value="{{ old('nama_penanya') }}"
                                   placeholder="Nama Anda"
                                   class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-600 mb-1">No HP <span class="text-red-500">*</span></label>
                            <input type="text" name="no_hp_penanya" required maxlength="20"
                                   value="{{ old('no_hp_penanya') }}"
                                   placeholder="08xxxxxxxxxx"
                                   class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                    </div>
                @endif

                <div class="mb-3">
                    <label class="block text-xs text-gray-600 mb-1">Pertanyaan <span class="text-red-500">*</span></label>
                    <textarea name="pertanyaan" rows="3" required minlength="5" maxlength="500"
                              placeholder="Contoh: Kapan usulan ini akan ditindaklanjuti?"
                              class="w-full rounded-lg border-gray-300 text-sm">{{ old('pertanyaan') }}</textarea>
                </div>

                <p class="text-xs text-gray-500 mb-3">Maksimal 1 pertanyaan per 3 hari.</p>

                <button type="submit"
                        class="w-full rounded-lg bg-gray-900 hover:bg-gray-800 text-white font-medium py-2 text-sm transition">
                    Kirim Pertanyaan
                </button>
            </form>
        </div>

        {{-- Actions --}}
        <div class="space-y-2">
            <a href="{{ route('warga.usulan.input') }}"
               class="block w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 text-center transition">
                Buat Usulan Baru
            </a>
            <a href="{{ route('cek-status.form') }}"
               class="block w-full rounded-lg bg-white hover:bg-gray-50 text-gray-900 font-medium py-3 text-center border border-gray-300 transition">
                Cek Kode Lain
            </a>
        </div>
    </main>
</body>
</html>