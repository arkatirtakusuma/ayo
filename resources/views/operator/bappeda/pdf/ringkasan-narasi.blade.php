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