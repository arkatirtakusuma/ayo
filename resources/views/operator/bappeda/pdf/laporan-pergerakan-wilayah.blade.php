<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pergerakan Usulan per Wilayah</title>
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
        .italic { font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <h3>{{ strtoupper($namaPemda) }}</h3>
        <h3>{{ strtoupper($namaOpd) }}</h3>
        <p>{{ $alamatOpd }}</p>
        <hr style="border: 1px solid #000; margin: 10px 0;">
        <h2>LAPORAN PERGERAKAN USULAN PER WILAYAH</h2>
        <p>TAHUN ANGGARAN: {{ $tahun }}</p>
    </div>

    <h4>A. PERGERAKAN USULAN PER KECAMATAN</h4>
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="35%">Kecamatan</th>
                <th width="15%">Jumlah Usulan</th>
                <th width="20%">Estimasi Anggaran (Rp)</th>
                <th width="20%">Alokasi Anggaran (Rp)</th>
                <th width="10%">% Total</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($wilayahData as $kec)
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td>{{ $kec['nama'] }}</td>
                    <td class="text-center">{{ number_format($kec['total_usulan']) }}</td>
                    <td class="text-right">{{ number_format($kec['total_estimasi'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($kec['total_disetujui'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ $kec['persentase'] }}%</td>
                </tr>
            @endforeach
            <tr class="bg-gray">
                <td colspan="2" class="text-center">TOTAL KOTA</td>
                <td class="text-center">{{ number_format($totalKotaUsulan) }}</td>
                <td class="text-right">{{ number_format($totalKotaEstimasi, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalKotaDisetujui, 0, ',', '.') }}</td>
                <td class="text-center">100%</td>
            </tr>
        </tbody>
    </table>

    <h4>B. RINCIAN USULAN PER KELURAHAN</h4>
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="45%">Kelurahan</th>
                <th width="15%">Jumlah Usulan</th>
                <th width="20%">Estimasi Anggaran (Rp)</th>
                <th width="20%">Alokasi Anggaran (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($wilayahData as $kec)
                <tr class="bg-gray">
                    <td class="text-center"></td>
                    <td>{{ strtoupper($kec['nama']) }}</td>
                    <td class="text-center">{{ number_format($kec['total_usulan']) }}</td>
                    <td class="text-right">{{ number_format($kec['total_estimasi'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($kec['total_disetujui'], 0, ',', '.') }}</td>
                </tr>
                @foreach($kec['kelurahans'] as $kel)
                    <tr>
                        <td class="text-center">{{ $no++ }}</td>
                        <td class="italic">&nbsp;&nbsp;- {{ $kel['nama'] }}</td>
                        <td class="text-center">{{ number_format($kel['total_usulan']) }}</td>
                        <td class="text-right">{{ number_format($kel['total_estimasi'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($kel['total_disetujui'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <h4>C. TOP 10 KATEGORI KAMUS DENGAN USULAN TERBANYAK (SE-KOTA)</h4>
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="45%">Kategori Kamus</th>
                <th width="15%">Jumlah Usulan</th>
                <th width="17%">Estimasi Warga (Rp)</th>
                <th width="18%">Pagu Disetujui (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($kategoriStats as $kat)
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td>{{ $kat['nama'] }}</td>
                    <td class="text-center">{{ number_format($kat['total_usulan']) }}</td>
                    <td class="text-right">{{ number_format($kat['total_estimasi'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($kat['total_disetujui'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>