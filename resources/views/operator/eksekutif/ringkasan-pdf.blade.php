<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $namaAplikasi }} - {{ $tahunAktif }}</title>
    <style>
        body { font-family: 'Times New Roman', serif; line-height: 1.6; color: #333; }
        .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 24px; letter-spacing: 2px; }
        .header p { margin: 5px 0 0; font-size: 12px; font-style: italic; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .kpi-table th, .kpi-table td { border: 1px solid #999; padding: 8px; text-align: center; font-size: 12px; }
        .kpi-table th { background: #eee; font-weight: bold; }
        .narasi p { text-indent: 30px; text-align: justify; margin-bottom: 10px; font-size: 14px; }
        .footer { text-align: center; font-size: 10px; margin-top: 30px; border-top: 1px solid #999; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ strtoupper($namaAplikasi) }} INSIGHT</h1>
        <p>{{ $namaPemda }} — Laporan Ringkasan Musrenbang Tahun {{ $tahunAktif }}</p>
        @if($isArsip ?? false)
            <p style="font-weight: bold; color: #d97706;">ARSIP FINAL (Versi {{ $arsip->versi }})</p>
        @endif
    </div>

    <table class="kpi-table">
        <tr>
            <th>Total Aspirasi Masuk</th>
            <th>Estimasi Biaya Aspirasi</th>
            <th>Nilai Pembiayaan Tercatat</th>
        </tr>
        <tr>
            <td>{{ number_format($totalUsulan, 0, ',', '.') }}</td>
            <td>Rp {{ number_format($totalEstimasiWarga, 0, ',', '.') }}</td>
            <td>Rp {{ number_format($totalPaguDisetujui, 0, ',', '.') }}</td>
        </tr>
    </table>

    <p style="font-size: 10px; font-style: italic; margin-top: -10px; margin-bottom: 20px;">
        Nilai pembiayaan merupakan akumulasi nilai yang dicatat operator dalam proses Musrenbang.
        Nilai tersebut bukan bukti alokasi APBD/DPA maupun realisasi anggaran.
    </p>

    <div class="narasi">
        <p>{{ $narasi['p1'] }}</p>
        <p>{{ $narasi['p2'] }}</p>
        <p>{{ $narasi['p3'] }}</p>
        <p>{{ $narasi['p4'] }}</p>
    </div>

    <div class="footer">
        Dicetak pada {{ now()->translatedFormat('d F Y H:i') }} — Laporan Internal {{ $namaPemda }}
    </div>
</body>
</html>