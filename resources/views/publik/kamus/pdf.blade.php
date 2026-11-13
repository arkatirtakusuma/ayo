<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kamus Usulan Musrenbang {{ $tahun }}</title>
    <style>
        @page {
            size: A4 landscape;
            /* Margin: Atas-Bawah 15mm, Kiri-Kanan 12mm */
            margin: 15mm 12mm; 
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5px; /* Sedikit dikecilkan agar teks panjang tidak terlalu membungkus */
            color: #000;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
        }
        .header h1 {
            font-size: 14px;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header p {
            font-size: 10px;
            margin: 4px 0 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            page-break-inside: auto;
        }
        tr {
            /* Mencegah baris tabel terpotong di tengah saat pindah halaman */
            page-break-inside: avoid; 
            page-break-after: auto;
        }
        th, td {
            border: 1px solid #444; /* Warna garis sedikit lebih lembut */
            padding: 6px 8px; /* Padding ditambah agar teks tidak menempel garis */
            vertical-align: top;
        }
        th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: center;
            font-size: 9px;
        }
        .category-row td {
            background-color: #e5e7eb;
            font-weight: bold;
            text-transform: uppercase;
            padding: 8px; /* Kategori diberi padding lebih lega */
        }
        .center { text-align: center; }
        .text-justify { text-align: justify; }
        ul, ol { margin: 0; padding-left: 12px; }
        li { margin-bottom: 2px; }
    </style>
</head>
<body>

    <div class="header">
        <h1>KAMUS USULAN MUSRENBANG {{ strtoupper($tenant->nama_pemda ?? 'KOTA YOGYAKARTA') }}</h1>
        <p>Daftar Kamus Usulan Musrenbang yang Berlaku untuk Perencanaan Tahun Anggaran {{ $tahun }}.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">Status</th>
                <th width="6%">Kode</th>
                <th width="15%">Usulan Kegiatan</th>
                <th width="25%">Definisi Operasional</th>
                <th width="20%">Syarat dan Ketentuan</th>
                <th width="10%">Harga Satuan (Rp)</th>
                <th width="6%">Satuan</th>
                <th width="13%">Pengampu</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($groupedItems as $kategori => $items)
                {{-- Baris Judul Kategori --}}
                <tr class="category-row">
                    <td colspan="8">{{ $kategori }}</td>
                </tr>

                {{-- Looping Item --}}
                @foreach ($items as $item)
                    <tr>
                        <td class="center">{{ $item->status_perubahan }}</td>
                        <td class="center">{{ $item->kode }}</td>
                        <td><strong>{{ $item->nama_item }}</strong></td>
                        
                        {{-- Definisi: strip_tags agar format HTML tidak merusak PDF, nl2br untuk enter --}}
                        <td class="text-justify">{!! nl2br(e(strip_tags($item->definisi_operasional ?? '-'))) !!}</td>
                        
                        {{-- Syarat: Sama seperti definisi --}}
                        <td class="text-justify">{!! nl2br(e(strip_tags($item->syarat_ketentuan ?? '-'))) !!}</td>
                        
                        {{-- Harga --}}
                        <td class="text-justify">
                            @if ($item->harga_satuan_teks)
                                {{ $item->harga_satuan_teks }}
                            @elseif ($item->harga_satuan_min || $item->harga_satuan_max)
                                @if ($item->harga_satuan_min && $item->harga_satuan_max && $item->harga_satuan_min != $item->harga_satuan_max)
                                    Rp {{ number_format((float) $item->harga_satuan_min, 0, ',', '.') }} - 
                                    Rp {{ number_format((float) $item->harga_satuan_max, 0, ',', '.') }}
                                @else
                                    Rp {{ number_format((float) ($item->harga_satuan_min ?? $item->harga_satuan_max), 0, ',', '.') }}
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        
                        <td class="center">{{ $item->satuan ?? '-' }}</td>
                        
                         {{-- Pengampu (Dinamis: SKPD, Kemantren, Kapanewon, Kelurahan) --}}
                         <td class="text-center">
                            @php
                                $kriteria = $item->kriteria->first();
                                $kewenanganRaw = $kriteria->kewenangan_hasil ?? null;
                                
                                // Antisipasi jika kewenangan_hasil di-cast sebagai Enum
                                $kewenangan = $kewenanganRaw instanceof \BackedEnum 
                                    ? $kewenanganRaw->value 
                                    : $kewenanganRaw;

                                $pengampuText = '-';

                                if ($kewenangan === 'KECAMATAN') {
                                    $pengampuText = strtoupper(label_wilayah()); 
                                } elseif ($kewenangan === 'KELURAHAN') {
                                    $pengampuText = strtoupper(label_kelurahan());
                                } elseif ($kewenangan === 'KOTA') {
                                    $pengampuText = strtoupper(label_wilayah_induk());
                                } elseif ($kewenangan === 'SKPD') {
                                    // Menggunakan relasi skpdPelaksana
                                    $skpdObj = $kriteria->skpdPelaksana ?? null;
                                    $skpdName = $skpdObj->nama ?? $skpdObj->singkatan ?? 'SKPD';
                                    $pengampuText = $skpdName;
                                }
                            @endphp
                            {{ $pengampuText }}
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="8" class="center">Belum ada data kamus untuk tahun {{ $tahun }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->get_font("Helvetica", "normal");
            $size = 8;
            $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT} halaman";
            
            // Hitung lebar teks
            $text_width = $fontMetrics->get_text_width($text, $font, $size);
            
            // Lebar dan tinggi halaman
            $page_width = $pdf->get_width();
            $page_height = $pdf->get_height();
            
            // ✅ PERBAIKAN: Rata Kanan Bawah (dikurangi margin kanan 12mm ≈ 34pt)
            $margin_right = -60; 
            $x = $page_width - $text_width - $margin_right;
            $y = $page_height - 25;
            
            // Cetak
            $pdf->page_text($x, $y, $text, $font, $size, array(0, 0, 0));
        }
    </script>
</body>
</html>