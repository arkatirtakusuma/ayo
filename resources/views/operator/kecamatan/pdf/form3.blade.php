<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form 3 - Rekapitulasi Prioritas Usulan Kegiatan</title>
    <style>
        @page { margin: 1cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 7px; color: #000; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 3px; vertical-align: top; word-wrap: break-word; }
        th { text-align: center; background-color: #f2f2f2; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .section-header { font-weight: bold; background-color: #e6e6e6; }
        .total-row { font-weight: bold; background-color: #f9f9f9; }
        .grand-total { font-weight: bold; background-color: #dbdbdb; }
        .title { font-size: 12px; font-weight: bold; text-align: center; margin-bottom: 5px; }
        .checkbox { text-align: center; font-weight: bold; font-size: 9px; }
    </style>
</head>
<body>

    <div class="title">
        Form 3. REKAPITULASI PRIORITAS USULAN KEGIATAN KEMANTREN {{ strtoupper($wilayah->nama) }}
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2" width="3%">No<br>Urut</th>
                <th rowspan="2" width="7%">Kode Usulan</th>
                <th rowspan="2" width="11%">Usulan Kegiatan<br>(sesuai kamus usulan)</th>
                <th rowspan="2" width="13%">Penjabaran Permasalahan<br>(jelaskan kegiatan secara rinci)</th>
                <th rowspan="2" width="9%">Manfaat yang Didapatkan Masyarakat</th>
                <th colspan="6">Kelompok Sasaran</th>
                <th rowspan="2" width="9%">Lokasi dan Contact Person</th>
                <th rowspan="2" width="5%">Volume beserta satuan</th>
                <th colspan="3">PEMBIAYAAN (Rp)</th>
                <th rowspan="2" width="7%">Nama PD/<br>Unit Kerja</th>
            </tr>
            <tr>
                <th width="8%">Uraian Kelompok Penerima Manfaat</th>
                <th width="2%">M</th>
                <th width="2%">D</th>
                <th width="2%">A</th>
                <th width="2%">P</th>
                <th width="2%">L</th>
                <th width="5%">{{ label_kelurahan() }}</th>
                <th width="5%">Perangkat Daerah</th>
                <th width="4%">Lain-lain</th>
            </tr>
            <tr>
                <th>(1)</th>
                <th>(2)</th>
                <th>(3)</th>
                <th>(4)</th>
                <th>(5)</th>
                <th>(6)</th>
                <th>(7)</th>
                <th>(8)</th>
                <th>(9)</th>
                <th>(10)</th>
                <th>(11)</th>
                <th>(12)</th>
                <th>(13)</th>
                <th>(14)</th>
                <th>(15)</th>
                <th>(16)</th>
                <th>(17)</th>
            </tr>
        </thead>
        <tbody>
            @php 
                $grandTotalKel = 0; 
                $grandTotalPd = 0; 
                $grandTotalLain = 0; 
            @endphp

            {{-- BAGIAN PER KELURAHAN --}}
            @foreach($dataKelurahan as $data)
                @if($data['usulans']->isNotEmpty() || $data['konsep'])
                    <tr class="section-header">
                        <td colspan="17">{{ label_kelurahan() }} {{ $data['kelurahan']->nama }}</td>
                    </tr>
                    <tr>
                        <td colspan="17"><b>Konsep Pembangunan Wilayah:</b> {{ strip_tags($data['konsep']?->tema_utama ?? '-') }}</td>
                    </tr>
                    
                    @php $no = 1; $totalKel = 0; $totalPd = 0; $totalLain = 0; @endphp
                    
                    @foreach($data['usulans'] as $u)
                        @php
                            $totalKel += $u->pembiayaan_kelurahan ?? 0;
                            $totalPd += $u->pembiayaan_pd ?? 0;
                            $totalLain += $u->pembiayaan_lain ?? 0;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $no++ }}</td>
                            <td class="text-center">{{ $u->kodeItemTampil() }}</td>
                            <td>{{ $u->namaItemTampil() }}</td>
                            <td>{{ $u->permasalahan }}</td>
                            <td>{{ $u->manfaat }}</td>
                            <td>{{ $u->uraian_kelompok_sasaran }}</td>
                            <td class="checkbox">{{ $u->sasaran_miskin ? 'V' : '' }}</td>
                            <td class="checkbox">{{ $u->sasaran_difabel ? 'V' : '' }}</td>
                            <td class="checkbox">{{ $u->sasaran_anak ? 'V' : '' }}</td>
                            <td class="checkbox">{{ $u->sasaran_perempuan ? 'V' : '' }}</td>
                            <td class="checkbox">{{ $u->sasaran_lansia ? 'V' : '' }}</td>
                            <td>{{ $u->lokasi_pekerjaan_teks }}</td>
                            <td class="text-center">{{ (float) $u->volume_nilai }} {{ $u->volume_satuan }}</td>
                            <td class="text-right">{{ number_format($u->pembiayaan_kelurahan ?? 0, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($u->pembiayaan_pd ?? 0, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($u->pembiayaan_lain ?? 0, 0, ',', '.') }}</td>
                            <td>{{ $u->penerusanSkpd->first()?->skpd?->nama ?? '-' }}</td>
                        </tr>
                    @endforeach
                    
                    <tr class="total-row">
                        <td colspan="13" class="text-center">TOTAL ANGGARAN</td>
                        <td class="text-right">{{ number_format($totalKel, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($totalPd, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($totalLain, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    
                    @php
                        $grandTotalKel += $totalKel;
                        $grandTotalPd += $totalPd;
                        $grandTotalLain += $totalLain;
                    @endphp
                @endif
            @endforeach

            {{-- BAGIAN KEMANTREN --}}
            @if($usulansKecamatan->isNotEmpty())
                <tr class="section-header">
                    <td colspan="17">{{ label_wilayah() }} {{ $wilayah->nama }}</td>
                </tr>
                <tr>
                    <td colspan="17"><i>(Diisikan usulan {{ label_kelurahan_lower() }} yang akan dilaksanakan pada tingkat {{ label_wilayah_lower() }})</i></td>
                </tr>
                
                @php $noKec = 1; $totKelKec = 0; $totPdKec = 0; $totLainKec = 0; @endphp
                
                @foreach($usulansKecamatan as $u)
                    @php
                        $totKelKec += $u->pembiayaan_kelurahan ?? 0;
                        $totPdKec += $u->pembiayaan_pd ?? 0;
                        $totLainKec += $u->pembiayaan_lain ?? 0;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $noKec++ }}</td>
                        <td class="text-center">{{ $u->kodeItemTampil() }}</td>
                        <td>{{ $u->namaItemTampil() }}</td>
                        <td>{{ $u->permasalahan }}</td>
                        <td>{{ $u->manfaat }}</td>
                        <td>{{ $u->uraian_kelompok_sasaran }}</td>
                        <td class="checkbox">{{ $u->sasaran_miskin ? 'V' : '' }}</td>
                        <td class="checkbox">{{ $u->sasaran_difabel ? 'V' : '' }}</td>
                        <td class="checkbox">{{ $u->sasaran_anak ? 'V' : '' }}</td>
                        <td class="checkbox">{{ $u->sasaran_perempuan ? 'V' : '' }}</td>
                        <td class="checkbox">{{ $u->sasaran_lansia ? 'V' : '' }}</td>
                        <td>{{ $u->lokasi_pekerjaan_teks }}</td>
                        <td class="text-center">{{ (float) $u->volume_nilai }} {{ $u->volume_satuan }}</td>
                        <td class="text-right">{{ number_format($u->pembiayaan_kelurahan ?? 0, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($u->pembiayaan_pd ?? 0, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($u->pembiayaan_lain ?? 0, 0, ',', '.') }}</td>
                        <td>{{ $u->penerusanSkpd->first()?->skpd?->nama ?? '-' }}</td>
                    </tr>
                @endforeach
                
                <tr class="total-row">
                    <td colspan="13" class="text-center">TOTAL ANGGARAN</td>
                    <td class="text-right">{{ number_format($totKelKec, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($totPdKec, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($totLainKec, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
                
                @php
                    $grandTotalKel += $totKelKec;
                    $grandTotalPd += $totPdKec;
                    $grandTotalLain += $totLainKec;
                @endphp
            @endif

            {{-- TOTAL KESELURUHAN --}}
            <tr class="grand-total">
                <td colspan="13" class="text-center">TOTAL KESELURUHAN ANGGARAN</td>
                <td class="text-right">{{ number_format($grandTotalKel, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($grandTotalPd, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($grandTotalLain, 0, ',', '.') }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

</body>
</html>