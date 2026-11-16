<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form 2.1 - Rekapitulasi Prioritas Usulan</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 7.5px; }
        .header { text-align: center; margin-bottom: 10px; }
        .header h3 { margin: 0; font-size: 12px; text-transform: uppercase; }
        .header h2 { margin: 3px 0; font-size: 13px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 3px; vertical-align: top; }
        th { background-color: #f0f0f0; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bg-gray { background-color: #e5e5e5; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h3>FORM 2.1 REKAPITULASI PRIORITAS USULAN KEGIATAN {{ label_kelurahan_upper() }} {{ strtoupper($wilayah->nama) }}</h3>
        <p>{{ label_wilayah_upper() }} {{ strtoupper($wilayah->induk?->nama ?? '-') }}<br>Tahun Perencanaan {{ tahun_siklus_aktif() }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="3" width="3%">No</th>
                <th rowspan="3" width="8%">Kode Usulan</th>
                <th rowspan="3" width="12%">Usulan Kegiatan</th>
                <th rowspan="3" width="15%">Permasalahan</th>
                <th rowspan="3" width="10%">Manfaat</th>
                <th colspan="6" width="18%">Kelompok Sasaran</th>
                <th rowspan="3" width="10%">Lokasi & Contact Person</th>
                <th rowspan="3" width="5%">Volume</th>
                <th colspan="3" width="12%">Pembiayaan (Rp)</th>
                <th rowspan="3" width="7%">Nama PD / Unit Kerja</th>
            </tr>
            <tr>
                <th rowspan="2">Uraian</th>
                <th>M</th>
                <th>D</th>
                <th>A</th>
                <th>P</th>
                <th>L</th>
                <th rowspan="2">{{ label_kelurahan() }}</th>
                <th rowspan="2">Perangkat Daerah</th>
                <th rowspan="2">Lain-lain</th>
            </tr>
            <tr>
                <th colspan="5">(centang)</th>
            </tr>
            <tr class="bg-gray text-center" style="font-size: 6.5px;">
                <td>(1)</td><td>(2)</td><td>(3)</td><td>(4)</td><td>(5)</td>
                <td>(6)</td><td>(7)</td><td>(8)</td><td>(9)</td><td>(10)</td><td>(11)</td>
                <td>(12)</td><td>(13)</td><td>(14)</td><td>(15)</td><td>(16)</td><td>(17)</td>
            </tr>
        </thead>
        <tbody>
            {{-- SECTION I: USULAN WILAYAH --}}
            <tr>
                <td colspan="17" class="bg-gray">I. USULAN WILAYAH (SESUAI PAGU {{ label_kelurahan_upper() }})</td>
            </tr>
            @php $totalKel = 0; $totalPd = 0; $totalLain = 0; @endphp
            @forelse($usulanWilayah as $index => $u)
                @php
                    $totalKel += $u->pembiayaan_kelurahan ?? 0;
                    $totalPd += $u->pembiayaan_pd ?? 0;
                    $totalLain += $u->pembiayaan_lain ?? 0;
                    
                    // Format Kode Usulan: [Kode] . [Kemantren] [Nama]
                    $kodeUsulan = '-';
                    if ($u->itemKamus?->kode) {
                        $kecName = $u->wilayah?->induk?->nama ?? $wilayah->induk?->nama ?? '-';
                        $kodeUsulan = $u->itemKamus->kode . '. ' . label_wilayah() . ' ' . $kecName;
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center">{{ $kodeUsulan }}</td>
                    <td>{{ $u->namaItemTampil() !== '—' ? $u->namaItemTampil() : $u->permasalahan }}</td>
                    <td>{{ $u->permasalahan }}</td>
                    <td>{{ $u->manfaat ?? '-' }}</td>
                    <td>{{ $u->uraian_kelompok_sasaran ?? '-' }}</td>
                    <td class="text-center">{{ $u->sasaran_miskin ? 'V' : '' }}</td>
                    <td class="text-center">{{ $u->sasaran_difabel ? 'V' : '' }}</td>
                    <td class="text-center">{{ $u->sasaran_anak ? 'V' : '' }}</td>
                    <td class="text-center">{{ $u->sasaran_perempuan ? 'V' : '' }}</td>
                    <td class="text-center">{{ $u->sasaran_lansia ? 'V' : '' }}</td>
                    <td>{{ $u->lokasi_pekerjaan_teks }}<br>CP: {{ $u->contact_person }} ({{ $u->contact_hp }})</td>
                    <td class="text-center">{{ $u->volume_teks ?? ($u->volume_nilai . ' ' . $u->volume_satuan) }}</td>
                    <td class="text-right">{{ $u->pembiayaan_kelurahan ? number_format($u->pembiayaan_kelurahan, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $u->pembiayaan_pd ? number_format($u->pembiayaan_pd, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $u->pembiayaan_lain ? number_format($u->pembiayaan_lain, 0, ',', '.') : '-' }}</td>
                    <td>{{ $u->penerusanSkpd->last()?->skpd?->nama ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="17" class="text-center">Tidak ada usulan wilayah.</td></tr>
            @endforelse
            <tr class="bg-gray">
                <td colspan="13" class="text-right">TOTAL USULAN WILAYAH</td>
                <td class="text-right">{{ number_format($totalKel, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalPd, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalLain, 0, ',', '.') }}</td>
                <td></td>
            </tr>

            {{-- SECTION II: USULAN PERANGKAT DAERAH --}}
            <tr>
                <td colspan="17" class="bg-gray">II. USULAN KE PERANGKAT DAERAH (TERMASUK KEMANTREN)</td>
            </tr>
            @php $totalKelPd = 0; $totalPdPd = 0; $totalLainPd = 0; @endphp
            @forelse($usulanPd as $index => $u)
                @php
                    $totalKelPd += $u->pembiayaan_kelurahan ?? 0;
                    $totalPdPd += $u->pembiayaan_pd ?? 0;
                    $totalLainPd += $u->pembiayaan_lain ?? 0;
                    
                    $kodeUsulan = '-';
                    if ($u->itemKamus?->kode) {
                        $kecName = $u->wilayah?->induk?->nama ?? $wilayah->induk?->nama ?? '-';
                        $kodeUsulan = $u->itemKamus->kode . '. ' . label_wilayah() . ' ' . $kecName;
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center">{{ $kodeUsulan }}</td>
                    <td>{{ $u->namaItemTampil() !== '—' ? $u->namaItemTampil() : $u->permasalahan }}</td>
                    <td>{{ $u->permasalahan }}</td>
                    <td>{{ $u->manfaat ?? '-' }}</td>
                    <td>{{ $u->uraian_kelompok_sasaran ?? '-' }}</td>
                    <td class="text-center">{{ $u->sasaran_miskin ? 'V' : '' }}</td>
                    <td class="text-center">{{ $u->sasaran_difabel ? 'V' : '' }}</td>
                    <td class="text-center">{{ $u->sasaran_anak ? 'V' : '' }}</td>
                    <td class="text-center">{{ $u->sasaran_perempuan ? 'V' : '' }}</td>
                    <td class="text-center">{{ $u->sasaran_lansia ? 'V' : '' }}</td>
                    <td>{{ $u->lokasi_pekerjaan_teks }}<br>CP: {{ $u->contact_person }} ({{ $u->contact_hp }})</td>
                    <td class="text-center">{{ $u->volume_teks ?? ($u->volume_nilai . ' ' . $u->volume_satuan) }}</td>
                    <td class="text-right">{{ $u->pembiayaan_kelurahan ? number_format($u->pembiayaan_kelurahan, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $u->pembiayaan_pd ? number_format($u->pembiayaan_pd, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $u->pembiayaan_lain ? number_format($u->pembiayaan_lain, 0, ',', '.') : '-' }}</td>
                    <td>{{ $u->penerusanSkpd->last()?->skpd?->nama ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="17" class="text-center">Tidak ada usulan ke Perangkat Daerah.</td></tr>
            @endforelse
            <tr class="bg-gray">
                <td colspan="13" class="text-right">TOTAL USULAN PERANGKAT DAERAH</td>
                <td class="text-right">{{ number_format($totalKelPd, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalPdPd, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalLainPd, 0, ',', '.') }}</td>
                <td></td>
            </tr>

            {{-- JUMLAH TOTAL KESELURUHAN --}}
            <tr class="bg-gray" style="font-size: 9px;">
                <td colspan="13" class="text-right">JUMLAH TOTAL USULAN KESELURUHAN</td>
                <td class="text-right">{{ number_format($totalKel + $totalKelPd, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalPd + $totalPdPd, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalLain + $totalLainPd, 0, ',', '.') }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
</body>
</html>