<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class EmailOtp extends Model
{
    public const ACTION_REGISTER = 'register';
    public const ACTION_PASSWORD_RESET = 'password_reset';

    public const MAX_ATTEMPTS = 5;
    public const EXPIRY_MINUTES = 10;

    protected $fillable = [
        'email',
        'otp_hash',
        'action',
        'payload',
        'attempts',
        'expires_at',
    ];

    protected $casts = [
        'payload'    => 'array',
        'expires_at' => 'datetime',
        'attempts'   => 'integer',
    ];

    /**
     * Create and return a 6-digit plain OTP code for the given email and action.
     */
    public static function generate(string $email, string $action, ?array $payload = null): string
    {
        $normalizedEmail = mb_strtolower(trim($email));

        // Invalidate any existing pending OTPs for this email and action
        static::query()
            ->where('email', $normalizedEmail)
            ->where('action', $action)
            ->delete();

        $code = (string) random_int(100000, 999999);

        static::create([
            'email'      => $normalizedEmail,
            'otp_hash'   => Hash::make($code),
            'action'     => $action,
            'payload'    => $payload,
            'attempts'   => 0,
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
        ]);

        return $code;
    }

    /**
     * Verify an OTP code. Returns the record on success, null on failure.
     */
    public static function verify(string $email, string $action, string $code): ?self
    {
        $normalizedEmail = mb_strtolower(trim($email));

        $record = static::query()
            ->where('email', $normalizedEmail)
            ->where('action', $action)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $record) {
            return null;
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            $record->delete();

            return null;
        }

        $record->increment('attempts');

        if (! Hash::check($code, $record->otp_hash)) {
            return null;
        }

        return $record;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
