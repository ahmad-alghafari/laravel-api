<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    public const TYPE_EMAIL_VERIFICATION = 'email_verification';

    public const TYPE_PHONE_VERIFICATION = 'phone_verification';

    public const TYPE_PASSWORD_RESET = 'password_reset';

    protected $table = 'otps';

    protected $fillable = [
        'email',
        'code',
        'type',
        'expires_at',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }
}
