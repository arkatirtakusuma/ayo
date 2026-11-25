<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Georgia', Times, serif; font-size: 12px; line-height: 1.6; padding: 30px;}
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .header h3 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .header h2 { margin: 5px 0; font-size: 16px; text-transform: uppercase; }
        .header p { margin: 0; font-size: 11px; }
        .title { text-align: center; font-size: 14px; font-weight: bold; text-decoration: underline; margin-bottom: 20px; text-transform: uppercase; }
        .content p { text-indent: 30px; text-align: justify; margin-bottom: 15px; }
        .highlight { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h3>{{ strtoupper($kop['pemda']) }}</h3>
        <h3>{{ strtoupper($kop['opd']) }}</h3>
        <p>{{ $kop['alamat'] }}</p>
    </div>

    <div class="title">LAPORAN REKAPITULASI ANGGARAN<br>MUSRENBANG UNTUK PERENCANAAN TAHUN {{ $tahun }}</div>

    <div class="content">
        <p>Berdasarkan hasil penjaringan aspirasi masyarakat melalui Musyawarah Perencanaan Pembangunan (Musrenbang) Tahun {{ $tahun }}, telah terhimpun sebanyak <span class="highlight">{{ number_format($totalUsulan) }} usulan</span> dari seluruh wilayah. Dari jumlah tersebut, total pagu anggaran yang disetujui untuk dialokasikan adalah sebesar <span class="highlight">Rp {{ number_format($totalDisetujui, 0, ',', '.') }}</span>.</p>
        
        <p>Ditinjau dari sisi kewenangan pelaksana, alokasi anggaran terbesar berada pada kategori <span class="highlight">{{ $namaTopKategori }}</span>. Hal ini menunjukkan bahwa penanganan pada sektor tersebut menjadi prioritas utama dalam perencanaan pembangunan tahun ini.</p>

        @if($topKecamatan)
        <p>Adapun jika dilihat dari sebaran kewilayahan, <span class="highlight">{{ $topKecamatan['nama'] }}</span> merupakan wilayah dengan tingkat partisipasi usulan tertinggi, yaitu mencapai <span class="highlight">{{ number_format($topKecamatan['total_usulan']) }} usulan</span> dengan total pagu disetujui sebesar Rp {{ number_format($topKecamatan['total_disetujui'], 0, ',', '.') }}.</p>
        @endif

        <p>Rincian lengkap mengenai rekapitulasi anggaran per kategori kewenangan, serta breakdown per kecamatan dan kelurahan, disajikan secara terperinci dalam dokumen lampiran tabel yang menyertai laporan ini.</p>
        
        <p>Demikian laporan eksekutif ini disusun sebagai dasar pengambilan kebijakan dan tindak lanjut dalam proses perencanaan pembangunan daerah.</p>
    </div>

    <br><br><br>
    <div style="text-align: right; margin-right: 50px;">
        <p>Yogyakarta, {{ now()->translatedFormat('d F Y') }}</p>
        <p>Kepala {{ $kop['opd'] }}</p>
        <br><br><br>
        <p style="text-decoration: underline; font-weight: bold;">( ............................................ )</p>
    </div>
</body>
</html>