<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailNotification extends Model
{
    protected $table = 'email_notifications';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'order_id',
        'otp_id',
        'recipient_email',
        'template_type',
        'subject',
        'body_preview',
        'status',
        'error_message',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function otp(): BelongsTo
    {
        return $this->belongsTo(EmailOtpVerification::class, 'otp_id');
    }
}
