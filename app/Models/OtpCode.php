<?php

namespace App\Models;

use App\Enums\PurposeOtp;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    use BelongsToTenant;

    protected $table = 'otp_codes';

    protected $fillable = [
        'identifier', 'channel', 'purpose', 'code_hash',
        'attempts', 'expires_at', 'verified_at',
        'ip_address', 'user_agent',
    ];

    protected $casts = [
        'purpose' => PurposeOtp::class,
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function sudahKedaluwarsa(): bool
    {
        return $this->expires_at->isPast();
    }

    public function sudahDiverifikasi(): bool
    {
        return $this->verified_at !== null;
    }

    public function sudahMelebihiAttempt(): bool
    {
        return $this->attempts >= 3;
    }
}