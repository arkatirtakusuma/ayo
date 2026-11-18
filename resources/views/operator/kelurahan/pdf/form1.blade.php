<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form 1 - Konsep Pembangunan</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; line-height: 1.3; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h3 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .header h2 { margin: 5px 0; font-size: 16px; text-transform: uppercase; }
        .header p { margin: 0; font-size: 12px; }
        
        /* ✅ Table Layout */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; table-layout: fixed; }
        
        /* ✅ Padding lebih tipis & word-wrap */
        th, td { border: 1px solid #000; padding: 5px; vertical-align: top; word-wrap: break-word; word-break: break-word; }
        
        th { background-color: #e5e5e5; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        
        /* ✅ Perbaikan Khusus DomPDF: Memaksa <div> di dalam tabel untuk bisa dipotong antar halaman */
        .wysiwyg-content { page-break-inside: auto; display: block; }
        
        /* ✅ Reset style Quill agar lebih padat (margin bawaan Quill sangat besar) */
        .wysiwyg-content p { margin: 0 0 4px 0 !important; padding: 0; }
        .wysiwyg-content ul, .wysiwyg-content ol { margin: 0 0 4px 0 !important; padding-left: 15px !important; }
        .wysiwyg-content li { margin: 0; padding: 0; }
    </style>
</head>
<body>
    <div class="header">
        <h3>FORM 1. KONSEP PEMBANGUNAN {{ label_kelurahan_upper() }} {{ strtoupper($user->wilayah?->nama) }}</h3>
        <p>{{ label_wilayah_upper() }} {{ strtoupper($wilayah->induk?->nama ?? '-') }}, TAHUN {{ $konsep->tahun_siklus ?? tahun_siklus_aktif() }}</p>
    </div>

    <table>
        <thead style="display: table-header-group;">
            <tr>
                <th width="5%">No</th>
                <th width="20%">{{ label_kelurahan() }} / {{ label_kampung() }}</th>
                <th width="45%">Konsep Pembangunan</th>
                <th width="30%">Lokasi Prioritas Pembangunan</th>
            </tr>
            <tr class="text-center" style="background-color: #f0f0f0; font-size: 9px;">
                <td width="5%">(1)</td>
                <td width="20%">(2)</td>
                <td width="45%">(3)</td>
                <td width="30%">(4)</td>
            </tr>
        </thead>
        <tbody>
            {{-- Baris 1: Kelurahan --}}
            <tr style="page-break-inside: auto;">
                <td class="text-center">1</td>
                <td><strong>{{ label_kelurahan() }} {{ $wilayah->nama }}</strong></td>
                <td>
                    <div class="wysiwyg-content">
                        {!! $konsep->tema_utama ?: '-' !!}
                    </div>
                </td>
                <td>
                    <div class="wysiwyg-content">
                        {!! $konsep->lokasi_prioritas_utama ?: '-' !!}
                    </div>
                </td>
            </tr>

            {{-- Baris 2 dst: Kampung --}}
            @if($konsep && $konsep->kampung->isNotEmpty())
                @foreach($konsep->kampung as $index => $k)
                    <tr style="page-break-inside: auto;">
                        <td class="text-center">{{ $index + 2 }}</td>
                        <td>{{ $k->nama_kampung }}</td>
                        <td>
                            <div class="wysiwyg-content">
                                {!! $k->konsep_pembangunan ?: '-' !!}
                            </div>
                        </td>
                        <td>
                            <div class="wysiwyg-content">
                                {!! $k->lokasi_prioritas ?: '-' !!}
                            </div>
                        </td>
                    </tr>
                @endforeach
            @endif
        </tbody>
    </table>
</body>
</html>