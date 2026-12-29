<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Georgia', Times, serif; font-size: 14px; line-height: 1.5; padding: 30px;}
        .header { text-align: center; margin-bottom: 30px; padding-bottom: 10px; }
        .header h3 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .header h2 { margin: 5px 0; font-size: 16px; text-transform: uppercase; }
        .header p { margin: 0; font-size: 11px; }
        .title { text-align: center; font-size: 16px; font-weight: bold; margin-bottom: 20px; text-transform: uppercase; }
        .content p { text-indent: 30px; text-align: justify; margin-bottom: 15px; }
        .highlight { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header" style="text-align: center; margin-bottom: 20px;">
        <table width="100%" style="border-collapse: collapse; border: none;">
            <tr>
                {{-- Logo Pemda Kiri --}}
                <td width="15%" style="text-align: center; vertical-align: top; border: none;">
                    @if(!empty($kop['logo_pemda']))
                        <img src="{{ public_path('storage/' . $kop['logo_pemda']) }}" style="width: 90px; max-height: 120px;">
                    @endif
                </td>
                
                {{-- Teks Tengah --}}
                <td width="85%" style="text-align: center; border: none; padding: 0 10px;">
                    <h3 style="margin: 0; font-size: 14px; text-transform: uppercase;">Pemerintah {{ $kop['pemda'] }}</h3>
                    <h1 style="margin: 2px 0; font-size: 20px; text-transform: uppercase; font-weight: bold;">{{ $kop['opd'] }}</h1>
                    
                    {{-- Aksara Jawa --}}
                    @if(!empty($kop['aksara_jawa']))
                        <div style="margin: 6px 0;">
                            <img src="{{ public_path('storage/' . $kop['aksara_jawa']) }}" style="height: 50px;">
                        </div>
                    @endif
                    
                    {{-- Alamat --}}
                    <p style="margin: 0; font-size: 12px; line-height: 1.2;">
                        {!! nl2br(e($kop['alamat'])) !!}
                    </p>
                </td>
            </tr>
        </table>
        
        {{-- Garis Ganda Kop Surat --}}
        <div style="border-bottom: 3px solid #000; margin-top: 10px; margin-bottom: 2px;"></div>
        <div style="border-bottom: 1px solid #000;"></div>
    </div>

    <div class="title">LAPORAN EKSEKUTIF<br>PERGERAKAN USULAN MASYARAKAT TAHUN {{ $tahun }}</div>

    <div class="content">
        <p>Dalam pelaksanaan penjaringan aspirasi masyarakat tahun {{ $tahun }}, tercatat partisipasi aktif dari seluruh elemen masyarakat dengan total <span class="highlight">{{ number_format($totalKotaUsulan) }} usulan</span> yang masuk. Usulan-usulan tersebut membawa estimasi nilai anggaran sebesar <span class="highlight">Rp {{ number_format($totalKotaEstimasi, 0, ',', '.') }}</span>.</p>
        
        @if($topKecamatan)
        <p>Dari perspektif kewilayahan, <span class="highlight">{{ $topKecamatan['nama'] }}</span> menjadi wilayah dengan pergerakan usulan paling dinamis. Wilayah ini menyumbang sebanyak <span class="highlight">{{ number_format($topKecamatan['total_usulan']) }} usulan</span>, atau setara dengan <span class="highlight">{{ $topKecamatan['persentase'] }}%</span> dari total usulan se-kota. Hal ini menandakan tingginya antusiasme dan kebutuhan pembangunan di wilayah tersebut.</p>
        @endif

        @if($topKategori)
        <p>Sementara itu, jika dianalisis berdasarkan sektor (Kategori Kamus), isu <span class="highlight">{{ $topKategori['nama'] }}</span> menjadi topik yang paling banyak diangkat oleh masyarakat, dengan jumlah mencapai <span class="highlight">{{ number_format($topKategori['total_usulan']) }} usulan</span>. Hal ini mengindikasikan bahwa sektor tersebut memerlukan perhatian khusus dalam penyusunan prioritas pembangunan ke depan.</p>
        @endif

        <p>Rincian lebih lanjut mengenai sebaran usulan per kecamatan, per kelurahan, serta peringkat 10 besar kategori kamus terbanyak, dapat dilihat pada dokumen lampiran tabel yang menyertai laporan ini.</p>
        
        <p>Demikian laporan pergerakan usulan ini disusun untuk menjadi bahan masukan strategis dalam pengambilan keputusan pembangunan daerah yang lebih tepat sasaran.</p>
    </div>

    <br><br>
    <div style="text-align: right; margin-right: 50px;">
        {{-- Blok Tanda Tangan --}}
        <div style="display: inline-block; text-align: center; min-width: 200px;">
            <p style="margin: 0 0 10px 0;">{{ $kop['tempat_ttd'] }}, {{ now()->translatedFormat('d F Y') }}</p>
            <p style="margin: 0 0 70px 0;">Kepala</p> {{-- Jarak untuk tanda tangan --}}
            
            <p style="margin: 0;">
                <span style="text-decoration: underline; font-weight: bold;">{{ $kop['nama_pejabat'] ?? '( ............................................ )' }}</span><br>
                @if(!empty($kop['nip_pejabat']))
                    <span>NIP. {{ $kop['nip_pejabat'] }}</span>
                @endif
            </p>
        </div>
    </div>
</body>
</html>