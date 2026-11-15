<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #f4f6f8; margin: 0; padding: 40px 0; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .header { background-color: #2563EB; padding: 30px; text-align: center; color: white; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { padding: 40px 30px; text-align: center; color: #334155; }
        .otp-box { background-color: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 20px; margin: 20px 0; font-size: 32px; font-weight: bold; letter-spacing: 10px; color: #1e293b; }
        .footer { background-color: #f1f5f9; padding: 20px; text-align: center; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>AYO - Aspirasi Yang Otentik</h1>
        </div>
        <div class="content">
            <h2>Kode Verifikasi Anda</h2>
            <p>Gunakan kode OTP di bawah ini untuk melanjutkan proses Anda. Kode ini hanya berlaku selama 5 menit.</p>
            <div class="otp-box">{{ $kode }}</div>
            <p>Jangan bagikan kode ini kepada siapa pun.</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} AYO. All rights reserved.
        </div>
    </div>
</body>
</html>