<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light">
    <title>Reset Password — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Plus Jakarta Sans','Segoe UI',Tahoma,Geneva,Verdana,sans-serif; color:#0f172a; -webkit-font-smoothing:antialiased;">
    @php
        $tenant     = $user->tenant ?? null;
        $namaPemda  = $tenant->nama_pemda ?? 'Pemerintah Kota Yogyakarta';
        $labelPemda = \Illuminate\Support\Str::startsWith($namaPemda, ['Pemerintah', 'Pemkot', 'Pemkab'])
            ? $namaPemda
            : 'Pemerintah ' . $namaPemda;

        $resetUrl  = route('password.reset', ['token' => $token, 'email' => $user->email]);
        $namaUser  = $user->name ?: 'Pengguna AYO';
        $tahunIni  = date('Y');
        $expireMin = 60;

        // Fallback hex: kalau Tailwind config Anda punya primary-600 custom, ubah di sini.
        // '#1d4ed8' = blue-700, dekat dengan primary-600 standar Laravel/Tailwind.
        $brandPrimary = '#2563EB';
    @endphp

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9; padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 4px 24px rgba(15,23,42,0.08);">

                    {{-- ============ HEADER: Gradient AYO (matches sidebar) ============ --}}
                    <tr>
                        <td style="background-color:#0A0F1E; background-image:linear-gradient(135deg, #0A0F1E 0%, #0F1E3D 50%, #1E3A8A 100%); padding:28px 32px;">
                            <div style="font-size:22px; font-weight:800; letter-spacing:2px; color:#ffffff; line-height:1.15;">AYO</div>
                            <div style="font-size:10px; letter-spacing:1.5px; text-transform:uppercase; color:rgba(255,255,255,0.6); margin-top:4px;">Aspirasi Yang Otentik</div>
                        </td>
                    </tr>

                    {{-- ============ BODY ============ --}}
                    <tr>
                        <td style="padding:36px 32px 8px;">
                            <h1 style="margin:0 0 16px; font-size:20px; font-weight:700; color:#0f172a; line-height:1.3;">
                                Halo, {{ $namaUser }}
                            </h1>
                            <p style="margin:0 0 16px; font-size:14px; line-height:1.65; color:#334155;">
                                Kami menerima permintaan untuk mereset password akun AYO Anda. Klik tombol di bawah ini untuk membuat password baru.
                            </p>

                            {{-- CTA Button — solid primary (email-safe, no shadow) --}}
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:28px 0;">
                                <tr>
                                    <td style="background-color:{{ $brandPrimary }}; border-radius:8px;">
                                        <a href="{{ $resetUrl }}" target="_blank" rel="noopener"
                                           style="display:inline-block; padding:13px 32px; color:#ffffff; font-size:14px; font-weight:600; text-decoration:none; letter-spacing:0.2px; font-family:'Plus Jakarta Sans','Segoe UI',Tahoma,sans-serif;">
                                            Reset Password
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px; font-size:13px; line-height:1.65; color:#475569;">
                                Tautan ini berlaku selama <strong style="color:#0f172a;">{{ $expireMin }} menit</strong> sejak email dikirim.
                            </p>
                            <p style="margin:0 0 24px; font-size:13px; line-height:1.65; color:#475569;">
                                Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak akan berubah.
                            </p>
                        </td>
                    </tr>

                    {{-- ============ URL FALLBACK ============ --}}
                    <tr>
                        <td style="padding:0 32px 32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;">
                                <tr>
                                    <td style="padding:14px 16px;">
                                        <div style="font-size:10px; color:#94a3b8; text-transform:uppercase; letter-spacing:0.8px; margin-bottom:6px;">Jika tombol tidak berfungsi</div>
                                        <div style="font-size:12px; color:{{ $brandPrimary }}; word-break:break-all; line-height:1.5;">
                                            <a href="{{ $resetUrl }}" style="color:{{ $brandPrimary }}; text-decoration:underline;">{{ $resetUrl }}</a>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- ============ FOOTER: Matches sidebar footer layout ============ --}}
                    <tr>
                        <td style="background-color:#f8fafc; padding:20px 32px; border-top:1px solid #e2e8f0;">
                            <p style="margin:0; font-size:11px; line-height:1.55; color:#64748b; text-align:center;">
                                &copy; {{ $tahunIni }} {{ $labelPemda }}
                            </p>
                            <p style="margin:4px 0 0; font-size:11px; line-height:1.55; color:#94a3b8; text-align:center;">
                                <strong style="color:#0f172a; font-size:12px; letter-spacing:0.5px;">AYO</strong>
                            </p>
                            <p style="margin:6px 0 0; font-size:10px; line-height:1.5; color:#94a3b8; text-align:center;">
                                Email ini dikirim otomatis. Mohon jangan membalas.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
