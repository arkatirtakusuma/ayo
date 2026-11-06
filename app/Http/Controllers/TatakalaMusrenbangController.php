<?php

namespace App\Http\Controllers;

use App\Models\KonfigurasiSiklus;
use Illuminate\Http\Request;

class TatakalaMusrenbangController extends Controller
{
    public function index()
    {
        $tahun = tahun_siklus_aktif();
        $konfigurasi = KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();
        $now = now();

        $phases = [];

        if ($konfigurasi) {
            // 1. Pengusulan Warga
            $p1Start = $konfigurasi->window_mulai;
            $p1End = $konfigurasi->window_akhir;
            $p1Status = $this->calculatePhase1Status($now, $p1Start, $p1End);
            
            $phases[] = [
                'no' => 1,
                'title' => 'Pengusulan Warga',
                'icon' => 'megaphone',
                'date_label' => $p1Start->format('d M Y') . ' s/d ' . $p1End->format('d M Y'),
                'description' => 'Masyarakat menyampaikan aspirasi pembangunan melalui portal AYO. Usulan dapat berupa perbaikan infrastruktur, program kesehatan, pendidikan, dan lain-lain.',
                'status' => $p1Status,
                'extra' => 'Sisa ' . max(0, $now->diffInDays($p1End, false)) . ' hari lagi',
            ];

            // 2. Verifikasi Kelurahan
            $phases[] = [
                'no' => 2,
                'title' => 'Verifikasi ' . label_kelurahan(),
                'icon' => 'shield-check',
                'date_label' => 'Maks. ' . $konfigurasi->sla_verifikasi_kelurahan . ' hari kalender',
                'description' => 'Operator '. label_kelurahan() .' memverifikasi usulan warga, melengkapi data pembiayaan, kelompok sasaran, dan menentukan alokasi kewenangan awal.',
                'status' => $this->calculatePhase2to5Status($now, $p1End, $konfigurasi->cut_off_rekap),
                'extra' => null,
            ];

            // 3. Pembahasan Kecamatan
            $phases[] = [
                'no' => 3,
                'title' => 'Pembahasan ' . label_wilayah(),
                'icon' => 'landmark',
                'date_label' => 'Maks. ' . $konfigurasi->sla_terus_kecamatan . ' hari kalender setelah verifikasi kelurahan',
                 'description' => label_wilayah() .' menelaah usulan, memutuskan kewenangan ('. label_kelurahan() .', '. label_wilayah() .', atau diteruskan ke SKPD), serta dapat mengembalikan usulan ke '. label_kelurahan() .' jika perlu perbaikan.',
                'status' => $this->calculatePhase2to5Status($now, $p1End, $konfigurasi->cut_off_rekap),
                'extra' => null,
            ];

            // 4. Tanggapan SKPD
            $phases[] = [
                'no' => 4,
                'title' => 'Penerusan & Tanggapan SKPD',
                'icon' => 'building-2',
                'date_label' => 'Penerusan: ' . $konfigurasi->sla_terus_skpd . ' hari | Tanggapan: ' . $konfigurasi->sla_tanggapan_skpd . ' hari',
                'description' => 'SKPD terkait menerima usulan dan memberikan tanggapan berupa uraian tindak lanjut, penolakan disertai alasan, atau permintaan perpanjangan waktu.',
                'status' => $this->calculatePhase2to5Status($now, $p1End, $konfigurasi->cut_off_rekap),
                'extra' => 'Perpanjangan: ' . $konfigurasi->durasi_perpanjangan . ' hari (maks ' . $konfigurasi->maks_perpanjangan . 'x)',
            ];

            // 5. Verifikasi Bappeda
            $phases[] = [
                'no' => 5,
                'title' => 'Verifikasi Bappeda',
                'icon' => 'file-check',
                'date_label' => 'Maks. ' . $konfigurasi->sla_verifikasi_bappeda . ' hari kalender',
                'description' => 'Bappeda memverifikasi bukti dukung dari SKPD dan memutuskan validitas penolakan. Jika bukti kurang, SKPD dapat diminta perbaikan.',
                'status' => $this->calculatePhase2to5Status($now, $p1End, $konfigurasi->cut_off_rekap),
                'extra' => 'Perbaikan bukti: ' . $konfigurasi->durasi_perbaikan_bukti . ' hari (maks ' . $konfigurasi->maks_perbaikan_bukti . 'x)',
            ];

            // 6. Rekap Kota & Musrenbang
            $p6Start = $konfigurasi->cut_off_rekap;
            $p6End = $konfigurasi->tanggal_musrenbang_kota;
            $phases[] = [
                'no' => 6,
                'title' => 'Rekap Kota & Musrenbang',
                'icon' => 'calendar-check',
                'date_label' => 'Cut-off: ' . $p6Start->format('d M Y') . ' | Musrenbang: ' . $p6End->format('d M Y'),
                'description' => 'Bappeda menandai usulan yang layak dibawa ke Musrenbang Kota. Usulan yang disetujui akan masuk dalam dokumen perencanaan akhir.',
                'status' => $this->calculatePhase6Status($now, $p6Start, $p6End),
                'extra' => null,
            ];
        }

        return view('shared.tatakala-musrenbang', compact('tahun', 'konfigurasi', 'phases'));
    }

    private function calculatePhase1Status($now, $start, $end)
    {
        if ($now->lt($start)) return ['label' => 'Akan Datang', 'color' => 'slate'];
        if ($now->lte($end)) return ['label' => 'Sedang Berlangsung', 'color' => 'blue'];
        return ['label' => 'Selesai', 'color' => 'emerald'];
    }

    private function calculatePhase2to5Status($now, $windowEnd, $cutoff)
    {
        if ($now->lte($windowEnd)) return ['label' => 'Akan Datang', 'color' => 'slate'];
        if ($now->lt($cutoff)) return ['label' => 'Sedang Berlangsung', 'color' => 'blue'];
        return ['label' => 'Selesai', 'color' => 'emerald'];
    }

    private function calculatePhase6Status($now, $cutoff, $musrenbang)
    {
        if ($now->lt($cutoff)) return ['label' => 'Akan Datang', 'color' => 'slate'];
        if ($now->lte($musrenbang)) return ['label' => 'Penyusunan Rekap', 'color' => 'blue'];
        return ['label' => 'Selesai', 'color' => 'emerald'];
    }
}