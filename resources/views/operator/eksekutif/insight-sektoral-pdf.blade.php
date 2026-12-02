<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Insight Sektoral - {{ $tahunAktif }}</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; color: #000; line-height: 1.5; }
        .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 15px; margin-bottom: 20px; }
        .header h1 { font-size: 24pt; margin: 0; text-transform: uppercase; }
        .header p { font-size: 10pt; margin: 5px 0; font-style: italic; }
        .section-title { font-size: 14pt; font-weight: bold; border-bottom: 1px solid #000; padding-bottom: 3px; margin-top: 20px; margin-bottom: 10px; text-transform: uppercase; }
        .content { text-align: justify; margin-bottom: 15px; }
        .anomali-box { border: 1px solid #000; padding: 10px; margin-bottom: 15px; background: #f9f9f9; }
        .anomali-box h4 { margin: 0 0 5px 0; font-size: 12pt; }
        .anomali-box p { margin: 0 0 5px 0; font-size: 10pt; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 9pt; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; }
        th { background-color: #eee; font-weight: bold; }
        ul { margin-top: 5px; padding-left: 20px; }
        li { margin-bottom: 5px; }
    </style>
</head>
<body>

    <div class="header">
        <p>{{ $namaPemda }}</p>
        <h1>Insight Sektoral</h1>
        <p>Analisis Korelasi Usulan Warga vs Indikator Makro Satu Data Jogja</p>
        <p><strong>Tahun Anggaran {{ $tahunAktif }}</strong></p>
    </div>

    <div class="section-title">Analisis Korelasi</div>
    <div class="content">
        {!! nl2br(e($insight['analisis_korelasi'])) !!}
    </div>

    <div class="section-title">Ketimpangan Wilayah</div>
    <div class="content">
        {!! nl2br(e($insight['ketimpangan_wilayah'])) !!}
    </div>

    <div class="section-title">Anomali Data</div>
    @forelse($insight['anomali'] as $anomali)
        <div class="anomali-box">
            @if(is_array($anomali))
                <h4>{{ $anomali['wilayah'] ?? 'Global' }} ({{ $anomali['tahun'] ?? $tahunAktif }})</h4>
                <p>{{ $anomali['fenomena'] ?? '-' }}</p>
                @if(!empty($anomali['hipotesis']) && $anomali['hipotesis'] != '-')
                    <p><em>Hipotesis: {{ $anomali['hipotesis'] }}</em></p>
                @endif
            @else
                <p>{{ $anomali }}</p>
            @endif
        </div>
    @empty
        <p><em>Tidak ada anomali signifikan.</em></p>
    @endforelse

    <div class="section-title">Rekomendasi Kebijakan</div>
    <ul>
        @php
            $rekList = is_array($insight['rekomendasi']) ? $insight['rekomendasi'] : [$insight['rekomendasi']];
        @endphp
        @foreach($rekList as $rek)
            <li>{!! nl2br(e($rek)) !!}</li>
        @endforeach
    </ul>

    <div style="page-break-before: always;"></div> {{-- Pindah Halaman untuk Tabel --}}

    <div class="section-title">Tabel Data Pendukung</div>
    
    <h4>Data A: Usulan Warga per Kategori</h4>
    <table>
        <thead><tr><th>Kategori Item</th><th style="text-align: right;">Jumlah Usulan</th></tr></thead>
        <tbody>
            @foreach($usulanPerKategori as $u)
            <tr><td>{{ $u['kategori'] }}</td><td style="text-align: right;">{{ $u['total'] }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h4>Data B: Nilai Indikator Makro</h4>
    <table>
        <thead><tr><th>Dataset</th><th>Satuan</th><th>Data Tahunan</th></tr></thead>
        <tbody>
            @foreach($sektoralData as $sd)
            <tr>
                <td>{{ $sd['dataset'] }}</td>
                <td>{{ $sd['satuan'] }}</td>
                <td>{{ collect($sd['nilai_tahunan'])->map(fn($n) => "{$n['tahun']}: {$n['nilai']}")->implode(' | ') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h4>Data C: Pemetaan Relevansi</h4>
    <table>
        <thead><tr><th>Kategori</th><th>Dataset</th><th style="text-align: center;">Relevansi</th><th>Catatan</th></tr></thead>
        <tbody>
            @foreach($mappings as $m)
            <tr>
                <td>{{ $m['kategori'] }}</td>
                <td>{{ $m['dataset'] }}</td>
                <td style="text-align: center;">{{ $m['relevansi'] }}%</td>
                <td><em>{{ $m['catatan'] }}</em></td>
            </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>