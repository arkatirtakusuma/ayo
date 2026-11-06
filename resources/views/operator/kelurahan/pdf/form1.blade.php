<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form 1 - Konsep Pembangunan</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h3 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .header h2 { margin: 5px 0; font-size: 16px; text-transform: uppercase; }
        .header p { margin: 0; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 8px; vertical-align: top; }
        th { background-color: #e5e5e5; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        /* CSS Tambahan untuk WYSIWYG */
        .wysiwyg-content ul { list-style-type: disc !important; padding-left: 15px !important; margin: 0; }
        .wysiwyg-content ol { list-style-type: decimal !important; padding-left: 15px !important; margin: 0; }
        .wysiwyg-content p { margin: 0; }
    </style>
</head>
<body>
    <div class="header">
        <h3>FORM 1. KONSEP PEMBANGUNAN</h3>
        <h2>{{ label_kelurahan_upper() }} {{ strtoupper($user->wilayah?->nama) }}, {{ label_wilayah_upper() }} {{ strtoupper($user->wilayah?->induk?->nama) }}</h2>
        <p>Untuk Perencanaan Tahun {{ $konsep->tahun_siklus ?? tahun_siklus_aktif() }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="15%">{{ label_kelurahan() }} / {{ label_kampung() }}</th>
                <th width="46%">Tema Utama / Konsep Pembangunan</th>
                <th width="35%">Lokasi Prioritas Pembangunan</th>
            </tr>
        </thead>
        <tbody>
            {{-- Baris 1: Kelurahan --}}
            <tr>
                <td class="text-center">1.0</td>
                <td><strong>{{ label_kelurahan() }} {{ $user->wilayah?->nama }}</strong></td>
                <td>
                    <div class="wysiwyg-content">
                        {!! $konsep->tema_utama ?? '<em class="text-slate-400">Belum diisi</em>' !!}
                    </div>
                </td>
                <td>
                    <div class="wysiwyg-content">
                        {!! $konsep->lokasi_prioritas_utama ?? '<em class="text-slate-400">Belum diisi</em>' !!}
                    </div>
                </td>
            </tr>

            {{-- Baris 2 dst: Kampung --}}
            @if($konsep && $konsep->kampung->isNotEmpty())
                @foreach($konsep->kampung as $index => $k)
                    <tr>
                        <td class="text-center">{{ $index + 2 }}.0</td>
                        <td>{{ $k->nama_kampung }}</td>
                        <td>
                            <div class="wysiwyg-content">
                                {!! $k->konsep_pembangunan ?? '-' !!}
                            </div>
                        </td>
                        <td>
                            <div class="wysiwyg-content">
                                {!! $k->lokasi_prioritas ?? '-' !!}
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td class="text-center">2.0</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                <tr>
                    <td class="text-center">3.0</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>