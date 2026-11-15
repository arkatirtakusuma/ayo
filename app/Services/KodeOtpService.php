<?php

namespace App\Services;

use App\Enums\PurposeOtp;
use App\Models\OtpCode;
use App\Services\Otp\OtpSender;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\OtpMail;

class KodeOtpService
{
    public function __construct(
        private OtpSender $sender,
    ) {}

    /**
     * Generate dan kirim OTP.
     * Return OtpCode jika berhasil, atau array error jika ada yang mencegah.
     */
    public function kirim(
        string $identifier,
        string $channel,
        PurposeOtp $purpose,
    ): array {
        $identifier = trim($identifier);

        // Validasi format
        $this->validasiFormat($identifier, $channel);

        // Rate limit: cek OTP terakhir dalam cooldown
        $cooldown = (int) config('otp.cooldown_seconds', 60);
        $otpBaru = OtpCode::where('identifier', $identifier)
            ->where('purpose', $purpose->value)
            ->where('created_at', '>', now()->subSeconds($cooldown))
            ->first();

        if ($otpBaru) {
            $sisaDetik = $cooldown - (int) $otpBaru->created_at->diffInSeconds(now());
            return [
                'success' => false,
                'message' => "Mohon tunggu {$sisaDetik} detik sebelum meminta kode baru.",
                'retry_after' => $sisaDetik,
            ];
        }

        // Hapus OTP lama yang belum diverifikasi untuk identifier+purpose ini
        OtpCode::where('identifier', $identifier)
            ->where('purpose', $purpose->value)
            ->whereNull('verified_at')
            ->delete();

        // Generate kode
        $panjang = (int) config('otp.length', 6);
        $kode = str_pad((string) random_int(0, 999999), $panjang, '0', STR_PAD_LEFT);

        // Simpan (hash)
        $otp = OtpCode::create([
            'identifier' => $identifier,
            'channel' => $channel,
            'purpose' => $purpose->value,
            'code_hash' => Hash::make($kode),
            'expires_at' => now()->addMinutes((int) config('otp.ttl_minutes', 5)),
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 255),
        ]);

        // Kirim
        if ($channel === 'EMAIL') {
            try {
                Mail::to($identifier)->send(new OtpMail($kode, $purpose->value));
                $terkirim = true;
            } catch (\Throwable $e) {
                \Log::error('Gagal kirim OTP via Email: ' . $e->getMessage());
                $terkirim = false;
            }
        } else {
            // Kirim via WA/SMS (Handler lama)
            $terkirim = $this->sender->send($identifier, $channel, $kode, $purpose->value);
        }

        return [
            'success' => true,
            'message' => 'Kode OTP telah dikirim.',
            'otp_id' => $otp->id,
            'channel' => $this->sender->channelName(),
            'expires_at' => $otp->expires_at->toIso8601String(),
            'cooldown_seconds' => $cooldown,
        ];
    }

    /**
     * Verifikasi kode OTP.
     *
     * DEV BYPASS: Jika config('app.otp_bypass') === true, SEMUA kode 6 digit
     * dianggap valid. Berguna untuk testing. Setiap bypass dicatat di log.
     */
    public function verifikasi(
        string $identifier,
        string $kode,
        PurposeOtp $purpose,
    ): array {
        $identifier = trim($identifier);

        // ============================================================
        // DEV BYPASS — aktif hanya jika OTP_BYPASS=true di .env
        // ============================================================
        if (config('app.otp_bypass', false)) {
            Log::warning('[OTP_BYPASS] Verifikasi OTP DILEWATI — mode testing aktif', [
                'identifier' => $identifier,
                'purpose' => $purpose->value,
                'kode_input_prefix' => substr((string) $kode, 0, 2) . '****',
                'ip' => Request::ip(),
                'timestamp' => now()->toIso8601String(),
            ]);

            return [
                'success' => true,
                'message' => '[BYPASS] Mode testing aktif — OTP dianggap valid.',
                'identifier' => $identifier,
            ];
        }

        $otp = OtpCode::where('identifier', $identifier)
            ->where('purpose', $purpose->value)
            ->whereNull('verified_at')
            ->orderByDesc('created_at')
            ->first();

        if (! $otp) {
            return ['success' => false, 'message' => 'Kode OTP tidak ditemukan atau sudah digunakan.'];
        }

        if ($otp->sudahKedaluwarsa()) {
            return ['success' => false, 'message' => 'Kode OTP sudah kedaluwarsa. Minta kode baru.'];
        }

        if ($otp->sudahMelebihiAttempt()) {
            return ['success' => false, 'message' => 'Terlalu banyak percobaan. Minta kode baru.'];
        }

        if (! Hash::check($kode, $otp->code_hash)) {
            $otp->increment('attempts');
            $sisa = (int) config('otp.max_attempts', 3) - $otp->attempts;
            return [
                'success' => false,
                'message' => $sisa > 0
                    ? "Kode OTP salah. Sisa percobaan: {$sisa}."
                    : 'Kode OTP salah. Minta kode baru.',
            ];
        }

        $otp->forceFill(['verified_at' => now()])->save();

        return [
            'success' => true,
            'message' => 'Kode OTP valid.',
            'otp_id' => $otp->id,
            'identifier' => $identifier,
        ];
    }

    private function validasiFormat(string $identifier, string $channel): void
    {
        if ($channel === 'NIK') {
            if (! preg_match('/^\d{16}$/', $identifier)) {
                throw new \InvalidArgumentException('NIK harus 16 digit angka.');
            }
        } elseif ($channel === 'HP') {
            $clean = preg_replace('/[^0-9]/', '', $identifier);
            if (strlen($clean) < 10 || strlen($clean) > 15) {
                throw new \InvalidArgumentException('Nomor HP tidak valid (10-15 digit).');
            }
        } elseif ($channel === 'EMAIL') { // <-- TAMBAHKAN INI
            if (! filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('Format email tidak valid.');
            }
        } else {
            throw new \InvalidArgumentException("Channel tidak dikenali.");
        }
    }
}