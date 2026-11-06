<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form 3 - Rekap Musrenbang {{ label_wilayah() }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 8px; }
        .header { text-align: center; margin-bottom: 15px; }
        .header h3 { margin: 0; font-size: 12px; text-transform: uppercase; }
        .header h2 { margin: 3px 0; font-size: 14px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #000; padding: 4px; vertical-align: top; }
        th { background-color: #f0f0f0; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bg-gray { background-color: #e5e5e5; font-weight: bold; }
        .kelurahan-header { background-color: #d1e0f0; font-weight: bold; font-size: 10px; }
        .konsep-header { font-style: italic; background-color: #f9f9f9; }
    </style>
</head>
<body>
    <div class="header">
        <h3>FORM 3. REKAPITULASI PRIORITAS USULAN KEGIATAN {{ label_wilayah_upper() }} {{ strtoupper($user->wilayah?->nama) }}</h3>
        <h2>MUSRENBANG {{ label_wilayah_upper() }} TAHUN {{ $tahun }}</h2>
    </div>

    @foreach($dataKelurahan as $data)
        @if($data['usulans']->isNotEmpty())
            {{-- Header Kelurahan --}}
            <table>
                <thead>
                    <tr class="kelurahan-header">
                        <td colspan="17">{{ label_kelurahan() }} {{ $data['kelurahan']->nama }}</td>
                    </tr>
                    <tr class="konsep-header">
                        <td colspan="17">
                            <strong>Konsep Pembangunan Wilayah:</strong> 
                            {!! strip_tags($data['konsep']->tema_utama ?? 'Belum ada konsep utama.') !!}
                        </td>
                    </tr>
                    <tr>
                        <th rowspan="3" width="3%">No</th>
                        <th rowspan="3" width="6%">Kode Usulan</th>
                        <th rowspan="3" width="12%">Usulan Kegiatan</th>
                        <th rowspan="3" width="15%">Penjabaran Permasalahan</th>
                        <th rowspan="3" width="10%">Manfaat</th>
                        <th colspan="6" width="20%">Kelompok Sasaran</th>
                        <th rowspan="3" width="10%">Lokasi & CP</th>
                        <th rowspan="3" width="5%">Volume</th>
                        <th colspan="3" width="12%">Pembiayaan (Rp)</th>
                        <th rowspan="3" width="7%">Nama PD / Unit Kerja</th>
                    </tr>
                    <tr>
                        <th rowspan="2">Uraian</th>
                        <th>M</th><th>D</th><th>A</th><th>P</th><th>L</th>
                        <th rowspan="2">{{ label_kelurahan() }}</th>
                        <th rowspan="2">Perangkat Daerah</th>
                        <th rowspan="2">Lain-lain</th>
                    </tr>
                    <tr>
                        <th colspan="5">(centang)</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalKel = 0; $totalPd = 0; $totalLain = 0; @endphp
                    @foreach($data['usulans'] as $index => $u)
                        @php
                            $totalKel += $u->pembiayaan_kelurahan ?? 0;
                            $totalPd += $u->pembiayaan_pd ?? 0;
                            $totalLain += $u->pembiayaan_lain ?? 0;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}.0</td>
                            <td class="text-center">{{ $u->itemKamus?->kode ?? '-' }}</td>
                            <td>{{ $u->namaItemTampil() !== '—' ? $u->namaItemTampil() : $u->permasalahan }}</td>
                            <td>{{ $u->permasalahan }}</td>
                            <td>{{ $u->manfaat ?? '-' }}</td>
                            <td>{{ $u->uraian_kelompok_sasaran ?? '-' }}</td>
                            <td class="text-center">{{ $u->sasaran_miskin ? 'V' : '' }}</td>
                            <td class="text-center">{{ $u->sasaran_difabel ? 'V' : '' }}</td>
                            <td class="text-center">{{ $u->sasaran_anak ? 'V' : '' }}</td>
                            <td class="text-center">{{ $u->sasaran_perempuan ? 'V' : '' }}</td>
                            <td class="text-center">{{ $u->sasaran_lansia ? 'V' : '' }}</td>
                            <td>{{ $u->lokasi_pekerjaan_teks }}<br>CP: {{ $u->contact_person }}</td>
                            <td class="text-center">{{ $u->volume_teks ?? ($u->volume_nilai . ' ' . $u->volume_satuan) }}</td>
                            <td class="text-right">{{ $u->pembiayaan_kelurahan ? number_format($u->pembiayaan_kelurahan, 0, ',', '.') : '-' }}</td>
                            <td class="text-right">{{ $u->pembiayaan_pd ? number_format($u->pembiayaan_pd, 0, ',', '.') : '-' }}</td>
                            <td class="text-right">{{ $u->pembiayaan_lain ? number_format($u->pembiayaan_lain, 0, ',', '.') : '-' }}</td>
                            <td>{{ $u->penerusanSkpd->last()?->skpd?->nama ?? '-' }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-gray">
                        <td colspan="13" class="text-right">TOTAL ANGGARAN {{ label_kelurahan_upper() }} {{ strtoupper($data['kelurahan']->nama) }}</td>
                        <td class="text-right">{{ number_format($totalKel, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($totalPd, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($totalLain, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        @endif
    @endforeach
</body>
</html>