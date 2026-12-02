<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Indeks Isu</title>
<style>
    body { font-family: 'Times New Roman', serif; line-height: 1.4; color: #333; }
    h1 { text-align: center; font-size: 20px; margin-bottom: 5px; }
    p.sub { text-align: center; font-style: italic; margin-top: 0; margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { border-bottom: 1px solid #999; padding: 8px; text-align: left; }
    th { border-top: 2px solid #000; border-bottom: 2px solid #000; font-size: 12px; text-transform: uppercase; }
    td { font-size: 12px; }
    .center { text-align: center; }
</style>
</head><body>
    <h1>INDEKS ISU PRIORITAS WARGA</h1>
    <p class="sub">{{ $namaPemda }} — Tahun Anggaran {{ $tahunAktif }}</p>
    
    <table>
        <thead>
            <tr>
                <th class="center" style="width: 50px;">Rank</th>
                <th>Nama Isu / Kategori</th>
                <th class="center" style="width: 100px;">Jumlah Usulan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['data'] ?? [] as $index => $isu)
            <tr>
                <td class="center" style="font-weight: bold;">{{ $index + 1 }}</td>
                <td>{{ $isu['nama'] }}</td>
                <td class="center">{{ number_format($isu['total']) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body></html>