<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Ringkasan Anggaran Musrenbang</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 8px; }
        .header { text-align: center; margin-bottom: 15px; }
        .header h3 { margin: 0; font-size: 12px; text-transform: uppercase; }
        .header h2 { margin: 3px 0; font-size: 14px; text-transform: uppercase; }
        .header p { margin: 0; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { border: 1px solid #000; padding: 4px; }
        th { background-color: #f0f0f0; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bg-gray { background-color: #e5e5e5; font-weight: bold; }
        .font-bold { font-weight: bold; }
        .italic { font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <h3>{{ strtoupper($namaPemda) }}</h3>
        <h3>{{ strtoupper($namaOpd) }}</h3>
        <p>{{ $alamatOpd }}</p>
        <hr style="border: 1px solid #000; margin: 10px 0;">
        <h2>REKAPITULASI ANGGARAN MUSRENBANG</h2>
        <p>TAHUN ANGGARAN: {{ $tahun }}</p>
    </div>

    <h4>A. RINGKASAN ANGGARAN PER KATEGORI KEWENANGAN</h4>
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="35%">Kategori Kewenangan</th>
                <th width="15%">Jumlah Usulan</th>
                <th width="22%">Estimasi Anggaran (Rp)</th>
                <th width="23%">Alokasi Anggaran (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td>I. Pagu Kelurahan</td>
                <td class="text-center">{{ number_format($global['I']['jumlah']) }}</td>
                <td class="text-right">{{ number_format($global['I']['estimasi'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($global['I']['disetujui'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-center">2</td>
                <td>II.a. Kewenangan Kecamatan</td>
                <td class="text-center">{{ number_format($global['IIa']['jumlah']) }}</td>
                <td class="text-right">{{ number_format($global['IIa']['estimasi'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($global['IIa']['disetujui'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-center">3</td>
                <td>II.b. Kewenangan SKPD</td>
                <td class="text-center">{{ number_format($global['IIb']['jumlah']) }}</td>
                <td class="text-right">{{ number_format($global['IIb']['estimasi'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($global['IIb']['disetujui'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-center">4</td>
                <td>III. Luar Pagu Musrenbang</td>
                <td class="text-center">{{ number_format($global['III']['jumlah']) }}</td>
                <td class="text-right">{{ number_format($global['III']['estimasi'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($global['III']['disetujui'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-center">5</td>
                <td>IV. Luar Kamus</td>
                <td class="text-center">{{ number_format($global['IV']['jumlah']) }}</td>
                <td class="text-right">{{ number_format($global['IV']['estimasi'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($global['IV']['disetujui'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-center">6</td>
                <td>V. Rekap Kota</td>
                <td class="text-center">{{ number_format($global['V']['jumlah']) }}</td>
                <td class="text-right">{{ number_format($global['V']['estimasi'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($global['V']['disetujui'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-center">7</td>
                <td>0. Belum Diputuskan</td>
                <td class="text-center">{{ number_format($global['0']['jumlah']) }}</td>
                <td class="text-right">{{ number_format($global['0']['estimasi'], 0, ',', '.') }}</td>
                <td class="text-right">-</td>
            </tr>
            <tr class="bg-gray">
                <td colspan="2" class="text-center">TOTAL KESELURUHAN</td>
                <td class="text-center">{{ number_format($global['I']['jumlah'] + $global['IIa']['jumlah'] + $global['IIb']['jumlah'] + $global['III']['jumlah'] + $global['IV']['jumlah'] + $global['V']['jumlah'] + $global['0']['jumlah']) }}</td>
                <td class="text-right">{{ number_format($global['I']['estimasi'] + $global['IIa']['estimasi'] + $global['IIb']['estimasi'] + $global['III']['estimasi'] + $global['IV']['estimasi'] + $global['V']['estimasi'] + $global['0']['estimasi'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($global['I']['disetujui'] + $global['IIa']['disetujui'] + $global['IIb']['disetujui'] + $global['III']['disetujui'] + $global['IV']['disetujui'] + $global['V']['disetujui'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <h4>B. RINCIAN ANGGARAN PER KECAMATAN & KELURAHAN (BREAKDOWN KATEGORI)</h4>
    <table>
        <thead>
            <tr>
                <th rowspan="2" width="3%">No</th>
                <th rowspan="2" width="18%">Kecamatan / Kelurahan</th>
                <th rowspan="2" width="7%">Jml Usulan</th>
                <th rowspan="2" width="12%">Estimasi (Rp)</th>
                <th rowspan="2" width="12%">Pagu (Rp)</th>
                <th colspan="5">Breakdown Pagu Disetujui (Rp)</th>
            </tr>
            <tr>
                <th width="9%">I</th>
                <th width="9%">IIa</th>
                <th width="9%">IIb</th>
                <th width="9%">III</th>
                <th width="9%">IV</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($wilayahData as $kec)
                <tr class="bg-gray">
                    <td class="text-center">{{ $no++ }}</td>
                    <td>{{ strtoupper($kec['nama']) }}</td>
                    <td class="text-center">{{ number_format($kec['total_usulan']) }}</td>
                    <td class="text-right">{{ number_format($kec['total_estimasi'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($kec['total_disetujui'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($kec['kat']['I'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($kec['kat']['IIa'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($kec['kat']['IIb'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($kec['kat']['III'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($kec['kat']['IV'], 0, ',', '.') }}</td>
                </tr>
                @foreach($kec['kelurahans'] as $kel)
                    <tr>
                        <td class="text-center"></td>
                        <td class="italic">&nbsp;&nbsp;- {{ $kel['nama'] }}</td>
                        <td class="text-center">{{ number_format($kel['total_usulan']) }}</td>
                        <td class="text-right">{{ number_format($kel['total_estimasi'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($kel['total_disetujui'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($kel['kat']['I'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($kel['kat']['IIa'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($kel['kat']['IIb'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($kel['kat']['III'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($kel['kat']['IV'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</body>
</html>