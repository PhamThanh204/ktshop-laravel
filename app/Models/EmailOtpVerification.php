<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailOtpVerification extends Model
{
    protected $table = 'email_otp_verifications';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'email',
        'purpose',
        'otp_code',
        'attempt_count',
        'max_attempts',
        'expires_at',
        'verified_at',
        'is_used',
        'ip_address',
    ];

    protected $hidden = [
        'otp_code',
    ];

    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'max_attempts' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'is_used' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
