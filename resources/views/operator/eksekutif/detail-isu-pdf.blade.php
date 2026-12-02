<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Detail Isu</title>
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
    <h1>DISTRIBUSI ASPIRASI ISU: {{ strtoupper($nama_isu ?? '-') }}</h1>
    <p class="sub">{{ $namaPemda }} — Tahun Anggaran {{ $tahunAktif }}</p>
    
    <table>
        <thead>
            <tr>
                <th class="center" style="width: 50px;">Rank</th>
                <th>Wilayah Administratif</th>
                <th class="center" style="width: 100px;">Usulan</th>
                <th class="center" style="width: 80px;">Proporsi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sebaran_wilayah ?? [] as $index => $w)
            <tr>
                <td class="center" style="font-weight: bold;">{{ $index + 1 }}</td>
                <td>
                    <strong>{{ $w['wilayah']['nama'] }}</strong><br>
                    <small>{{ label_wilayah() }} {{ $w['wilayah']['induk']['nama'] }}</small>
                </td>
                <td class="center">{{ number_format($w['total']) }}</td>
                <td class="center">{{ $w['persen'] }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body></html>