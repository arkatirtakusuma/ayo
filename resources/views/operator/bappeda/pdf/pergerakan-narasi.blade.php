<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12px; line-height: 1.6; }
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

    <div class="title">LAPORAN EKSEKUTIF<br>PERGERAKAN USULAN MASYARAKAT TAHUN {{ $tahun }}</div>

    <div class="content">
        <p>Dalam pelaksanaan penjaringan aspirasi masyarakat tahun {{ $tahun }}, tercatat partisipasi aktif dari seluruh elemen warga dengan total <span class="highlight">{{ number_format($totalKotaUsulan) }} usulan</span> yang masuk. Usulan-usulan tersebut membawa estimasi nilai anggaran sebesar <span class="highlight">Rp {{ number_format($totalKotaEstimasi, 0, ',', '.') }}</span>.</p>
        
        @if($topKecamatan)
        <p>Dari perspektif kewilayahan, <span class="highlight">{{ $topKecamatan['nama'] }}</span> menjadi wilayah dengan pergerakan usulan paling dinamis. Wilayah ini menyumbang sebanyak <span class="highlight">{{ number_format($topKecamatan['total_usulan']) }} usulan</span>, atau setara dengan <span class="highlight">{{ $topKecamatan['persentase'] }}%</span> dari total usulan se-kota. Hal ini menandakan tingginya antusiasme dan kebutuhan pembangunan di wilayah tersebut.</p>
        @endif

        @if($topKategori)
        <p>Sementara itu, jika dianalisis berdasarkan sektor (Kategori Kamus), isu <span class="highlight">{{ $topKategori['nama'] }}</span> menjadi topik yang paling banyak diangkat oleh masyarakat, dengan jumlah mencapai <span class="highlight">{{ number_format($topKategori['total_usulan']) }} usulan</span>. Hal ini mengindikasikan bahwa sektor tersebut memerlukan perhatian khusus dalam penyusunan prioritas pembangunan ke depan.</p>
        @endif

        <p>Rincian lebih lanjut mengenai sebaran usulan per kecamatan, per kelurahan, serta peringkat 10 besar kategori kamus terbanyak, dapat dilihat pada dokumen lampiran tabel yang menyertai laporan ini.</p>
        
        <p>Demikian laporan pergerakan usulan ini disusun untuk menjadi bahan masukan strategis dalam pengambilan keputusan pembangunan daerah yang lebih tepat sasaran.</p>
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