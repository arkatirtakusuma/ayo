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
</head>
    @php
    $rowsPdf = [];
    if (isset($data) && is_array($data)) {
        $rowsPdf = $data;
    } elseif (isset($listIsu) && is_array($listIsu)) {
        $rowsPdf = $listIsu;
    }

    $rowsPdf = [];
    if (isset($data) && is_array($data)) {
        $rowsPdf = $data;
    } elseif (isset($listIsu) && is_array($listIsu)) {
        $rowsPdf = $listIsu;
    }

    $totalPenyebut = (int) ($total_usulan ?? array_sum(array_map(
        fn($row) => (int) (is_array($row) ? ($row['total'] ?? 0) : ($row->total ?? 0)),
        $rowsPdf
    )))
    @endphp

    <body>
        <h1>INDEKS ISU PRIORITAS WARGA</h1>
        <p class="sub">{{ $namaPemda }} — Tahun Anggaran {{ $tahunAktif }}</p>
        
        <table>
            <thead>
                <tr>
                    <th class="center" style="width: 50px;">Rank</th>
                    <th>Nama Isu / Kategori</th>
                    <th class="center" style="width: 100px;">Jumlah Usulan</th>
                    <th class="center" style="width: 90px;">Proporsi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rowsPdf as $index => $isu)
                    @php
                        $namaIsu = is_array($isu) ? ($isu['nama'] ?? '-') : ($isu->nama ?? '-');
                        $jumlahIsu = (int) (is_array($isu) ? ($isu['total'] ?? 0) : ($isu->total ?? 0));
                        $persen = $totalPenyebut > 0 ? round(($jumlahIsu / $totalPenyebut) * 100, 1) : 0;
                    @endphp
                    <tr>
                        <td class="center" style="font-weight: bold;">{{ $index + 1 }}</td>
                        <td>{{ $namaIsu }}</td>
                        <td class="center">{{ number_format($jumlahIsu) }}</td>
                        <td class="center">{{ $persen }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="center"><em>Tidak ada data isu untuk tahun ini.</em></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </body>
</html>