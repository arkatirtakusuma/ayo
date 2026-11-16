<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form 2.2 - Rekapitulasi Luar Pagu & Luar Kamus</title>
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
        .italic { font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <h3>FORM 2.2 REKAPITULASI USULAN KEGIATAN DI LUAR PAGU DAN KAMUS USULAN {{ label_kelurahan_upper() }} {{ strtoupper($wilayah->nama) }}</h3>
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
            {{-- BAGIAN III: USULAN DILUAR PAGU MUSRENBANG --}}
            <tr>
                <td colspan="17" class="bg-gray">III. USULAN DILUAR PAGU MUSRENBANG</td>
            </tr>
            @php 
                $totalLuarPaguKel = 0; 
                $totalLuarPaguPd = 0; 
                $totalLuarPaguLain = 0; 
            @endphp
            @forelse($usulanLuarPagu as $index => $u)
                @php
                    $totalLuarPaguKel += $u->pembiayaan_kelurahan ?? 0;
                    $totalLuarPaguPd += $u->pembiayaan_pd ?? 0;
                    $totalLuarPaguLain += $u->pembiayaan_lain ?? 0;
                    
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
                <tr><td colspan="17" class="text-center italic">Tidak ada usulan di luar pagu.</td></tr>
            @endforelse
            <tr class="bg-gray">
                <td colspan="8" class="text-right">TOTAL USULAN (III):</td>
                <td colspan="5" class="text-center">{{ $usulanLuarPagu->count() }} Usulan</td>
                <td class="text-right">{{ number_format($totalLuarPaguKel, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalLuarPaguPd, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalLuarPaguLain, 0, ',', '.') }}</td>
                <td></td>
            </tr>

            {{-- BAGIAN IV: USULAN DILUAR KAMUS --}}
            <tr>
                <td colspan="17" class="bg-gray">IV. USULAN DILUAR KAMUS</td>
            </tr>
            @php 
                $totalLuarKamusKel = 0; 
                $totalLuarKamusPd = 0; 
                $totalLuarKamusLain = 0; 
            @endphp
            @forelse($usulanLuarKamus as $index => $u)
                @php
                    $totalLuarKamusKel += $u->pembiayaan_kelurahan ?? 0;
                    $totalLuarKamusPd += $u->pembiayaan_pd ?? 0;
                    $totalLuarKamusLain += $u->pembiayaan_lain ?? 0;
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center">-</td>
                    <td>{{ $u->nama_item_manual ?? $u->namaItemTampil() }}</td>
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
                    
                    {{-- ✅ PERBAIKAN: Kosongkan Pembiayaan Kelurahan & PD untuk Luar Kamus --}}
                    <td class="text-center">-</td>
                    <td class="text-center">-</td>
                    {{-- Tampilkan nominal hanya di Lain-lain --}}
                    <td class="text-right">{{ $u->pembiayaan_lain ? number_format($u->pembiayaan_lain, 0, ',', '.') : '-' }}</td>
                    
                    {{-- ✅ PERBAIKAN: Paksa strip (-) untuk Nama PD/Unit Kerja --}}
                    <td class="text-center">-</td>
                </tr>
            @empty
                <tr><td colspan="17" class="text-center italic">Tidak ada usulan di luar kamus.</td></tr>
            @endforelse
            <tr class="bg-gray">
                <td colspan="8" class="text-right">TOTAL USULAN (IV):</td>
                <td colspan="5" class="text-center">{{ $usulanLuarKamus->count() }} Usulan</td>
                <td class="text-right">{{ number_format($totalLuarKamusKel, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalLuarKamusPd, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalLuarKamusLain, 0, ',', '.') }}</td>
                <td></td>
            </tr>

            {{-- JUMLAH TOTAL KESELURUHAN --}}
            <tr class="bg-gray" style="font-size: 9px;">
                <td colspan="8" class="text-right">JUMLAH TOTAL USULAN (III + IV)</td>
                <td colspan="5" class="text-center">{{ $usulanLuarPagu->count() + $usulanLuarKamus->count() }} Usulan</td>
                <td class="text-right">{{ number_format($totalLuarPaguKel + $totalLuarKamusKel, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalLuarPaguPd + $totalLuarKamusPd, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalLuarPaguLain + $totalLuarKamusLain, 0, ',', '.') }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
</body>
</html>