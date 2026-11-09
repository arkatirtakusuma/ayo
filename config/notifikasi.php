<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Template Notifikasi
    |--------------------------------------------------------------------------
    | Placeholder :nama tersedia untuk di-replace dari $data.
    | 'kanal' = default kanal. Bisa override per user (misal warga tanpa email).
    | 'target_roles' = role penerima jika memakai kirimKeRole().
    */

    'templates' => [

        'USULAN_BARU' => [
            'judul' => 'Usulan baru diterima',
            'pesan' => 'Usulan :kode_ayo dari :nama_warga telah masuk antrean verifikasi.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['OP_KELURAHAN'],
        ],

        'USULAN_DIVERIFIKASI' => [
            'judul' => 'Usulan Anda telah diverifikasi',
            'pesan' => 'Usulan :kode_ayo sudah diverifikasi dan akan diteruskan ke proses berikutnya.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['WARGA'],
        ],

        'USULAN_DITERUSKAN_KE_KECAMATAN' => [
            'judul' => 'Usulan diteruskan ke kecamatan',
            'pesan' => 'Usulan :kode_ayo telah diteruskan dari kelurahan ke kecamatan.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['OP_KECAMATAN'],
        ],

        'USULAN_DITERUSKAN_KE_SKPD' => [
            'judul' => 'Usulan diteruskan ke SKPD',
            'pesan' => 'Usulan :kode_ayo telah diteruskan ke :skpd_nama. Mohon ditanggapi dalam :sla_hari hari.',
            'kanal' => ['IN_APP', 'EMAIL'],
            'target_roles' => ['OP_SKPD'],
        ],

        'USULAN_DITOLAK' => [
            'judul' => 'Usulan ditolak',
            'pesan' => 'Usulan :kode_ayo ditolak. Alasan: :alasan',
            'kanal' => ['IN_APP'],
            'target_roles' => ['WARGA'],
        ],

        'USULAN_PENOLAKAN_DIBATALKAN' => [
            'judul' => 'Kabar Baik: Penolakan Dibatalkan',
            'pesan' => 'Penolakan usulan :kode_ayo telah dibatalkan oleh :nama_kelurahan. Usulan Anda akan diproses kembali.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['WARGA'],
        ],

        'USULAN_DIKEMBALIKAN' => [
            'judul' => 'Usulan dikembalikan ke kecamatan',
            'pesan' => 'Usulan :kode_ayo dikembalikan oleh SKPD. Alasan: :alasan',
            'kanal' => ['IN_APP'],
            'target_roles' => ['OP_KECAMATAN', 'WARGA'],
        ],

        'USULAN_DIKEMBALIKAN_KE_KELURAHAN' => [
            'judul' => 'Usulan dikembalikan ke Kelurahan',
            'pesan' => 'Usulan :kode_ayo dikembalikan oleh Kecamatan. Catatan: :catatan',
            'kanal' => ['IN_APP'],
            'target_roles' => ['OP_KELURAHAN'],
        ],

        'USULAN_DITINDAKLANJUTI' => [
            'judul' => 'Usulan ditindaklanjuti',
            'pesan' => 'Usulan :kode_ayo telah ditindaklanjuti. Silakan periksa bukti dukung.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['WARGA', 'BAPPEDA'],
        ],

        'USULAN_SELESAI' => [
            'judul' => 'Usulan selesai',
            'pesan' => 'Usulan :kode_ayo telah selesai ditindaklanjuti.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['WARGA'],
        ],

        'BUKTI_DIUNGGAH' => [
            'judul' => 'Bukti dukung menunggu verifikasi',
            'pesan' => 'Bukti dukung untuk usulan :kode_ayo telah diunggah. Mohon verifikasi dalam :sla_hari hari.',
            'kanal' => ['IN_APP', 'EMAIL'],
            'target_roles' => ['BAPPEDA'],
        ],

        'BUKTI_VALID' => [
            'judul' => 'Bukti dukung valid',
            'pesan' => 'Bukti dukung untuk usulan :kode_ayo telah diverifikasi valid.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['OP_SKPD'],
        ],

        'BUKTI_PERLU_PERBAIKAN' => [
            'judul' => 'Bukti dukung perlu perbaikan',
            'pesan' => 'Bukti dukung usulan :kode_ayo perlu diperbaiki. Catatan: :catatan',
            'kanal' => ['IN_APP', 'EMAIL'],
            'target_roles' => ['OP_SKPD'],
        ],

        'BUKTI_TIDAK_VALID' => [
            'judul' => 'Bukti dukung tidak valid',
            'pesan' => 'Bukti dukung usulan :kode_ayo dinyatakan tidak valid. Catatan: :catatan',
            'kanal' => ['IN_APP', 'EMAIL'],
            'target_roles' => ['OP_SKPD', 'BAPPEDA'],
        ],

        'PERPANJANGAN_DIAJUKAN' => [
            'judul' => 'Pengajuan perpanjangan SLA',
            'pesan' => 'SKPD mengajukan perpanjangan SLA untuk usulan :kode_ayo. Alasan: :alasan',
            'kanal' => ['IN_APP', 'EMAIL'],
            'target_roles' => ['BAPPEDA'],
        ],

        'PERPANJANGAN_DISETUJUI' => [
            'judul' => 'Perpanjangan disetujui',
            'pesan' => 'Perpanjangan SLA usulan :kode_ayo disetujui. Sisa waktu: :sla_hari hari.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['OP_SKPD'],
        ],

        'PERPANJANGAN_DITOLAK' => [
            'judul' => 'Perpanjangan ditolak',
            'pesan' => 'Perpanjangan SLA usulan :kode_ayo ditolak. Catatan: :catatan',
            'kanal' => ['IN_APP', 'EMAIL'],
            'target_roles' => ['OP_SKPD'],
        ],

        'SLA_HAMPIR_HABIS' => [
            'judul' => 'Peringatan SLA',
            'pesan' => 'Usulan :kode_ayo akan melewati SLA dalam :hari_sisa hari. Mohon segera ditindaklanjuti.',
            'kanal' => ['IN_APP', 'EMAIL'],
            'target_roles' => [],
        ],

        'SLA_LEWAT' => [
            'judul' => 'SLA terlewati',
            'pesan' => 'Usulan :kode_ayo telah melewati SLA sejak :hari_lewat hari lalu. Perlu tindakan segera.',
            'kanal' => ['IN_APP', 'EMAIL'],
            'target_roles' => ['BAPPEDA'],
        ],

        'PERTANYAAN_PROGRES' => [
            'judul' => 'Pertanyaan progres baru',
            'pesan' => 'Ada pertanyaan progres untuk usulan :kode_ayo: :pertanyaan',
            'kanal' => ['IN_APP'],
            'target_roles' => [],
        ],

        'PERTANYAAN_DIJAWAB' => [
            'judul' => 'Pertanyaan progres dijawab',
            'pesan' => 'Pertanyaan Anda tentang usulan :kode_ayo telah dijawab: :jawaban',
            'kanal' => ['IN_APP'],
            'target_roles' => ['WARGA'],
        ],

        'KONSEP_DIAJUKAN' => [
            'judul' => 'Pengajuan Konsep Kelurahan',
            'pesan' => 'Kelurahan :kelurahan telah menyepakati Konsep Pembangunan di forum. Mohon verifikasi.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['OP_KECAMATAN'],
        ],

        'USULAN_MASUK_REKAP_KOTA' => [
            'judul' => 'Usulan Masuk Rekap Kota',
            'pesan' => 'Usulan :kode_ayo telah diteruskan ke tingkat Kota/Bappeda. Mohon periksa menu Rekap Kota.',
            'kanal' => ['IN_APP'],
            'target_roles' => ['BAPPEDA'],
        ],

        'USULAN_LAYAK_MUSRENBANG_KOTA' => [
            'judul' => 'Usulan Layak ke Musrenbang Kota',
            'pesan' => 'Usulan :kode_ayo telah dinyatakan LAYAK oleh Bappeda untuk dibahas pada Forum Musrenbang Kota. Usulan akan dibahas bersama Wali Kota, TAPD, dan DPRD untuk penentuan alokasi anggaran.',
            'kanal' => ['IN_APP'],
            'target_roles' => [],
        ],

        'USULAN_HASIL_MUSRENBANG_KOTA' => [
            'judul' => 'Keputusan Forum Musrenbang Kota',
            'pesan' => 'Usulan :kode_ayo telah diputuskan dalam Forum Musrenbang Kota. Hasil: :hasil. Catatan: :catatan',
            'kanal' => ['IN_APP'],
            'target_roles' => [],
        ],

        'USULAN_SEDANG_DIBAHAS' => [
            'judul' => 'Usulan Sedang Dibahas',
            'pesan' => 'Usulan :kode_ayo saat ini sedang dalam tahap pembahasan (TAPD/Lintas Sektor) di tingkat Kota oleh Bappeda.',
            'kanal' => ['IN_APP'],
        ],
        
        'USULAN_DITOLAK_BAPPEDA' => [
            'judul' => 'Usulan Tidak Layak / Ditolak',
            'pesan' => 'Usulan :kode_ayo dinyatakan TIDAK LAYAK oleh Bappeda. Alasan: :alasan',
            'kanal' => ['IN_APP'],
        ],

        
    ],
];