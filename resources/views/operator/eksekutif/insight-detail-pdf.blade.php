<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Laporan {{ $jenis ?? 'DETAIL' }}</title>
<style>body{font-family:'Times New Roman',serif;line-height:1.6;} h1{text-align:center;font-size:20px;} h2{font-size:16px;margin-top:20px;border-bottom:1px solid #000;} p{text-align:justify;}</style>
</head><body>
    <h1>ANALISIS MENDALAM - {{ $tahunAktif }}<br><small>{{ $namaPemda }}</small></h1>
    <h2>Ringkasan Eksekutif</h2><p>{{ $narasi['summary'] ?? '' }}</p>
    <h2>Gap RPJMD</h2><p>{{ $narasi['gap_narasi'] ?? '' }}</p>
    <h2>Anomali Wilayah</h2><p>{{ $narasi['anomali_narasi'] ?? '' }}</p>
    <h2>Rekomendasi</h2>
    <ul>@foreach($narasi['rekomendasi'] ?? [] as $rek) <li>{{ $rek }}</li> @endforeach</ul>
</body></html>