<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $table = 'payments';

    protected $fillable = [
        'order_id',
        'transaction_code',
        'payos_order_code',
        'payos_payment_link_id',
        'checkout_url',
        'qr_code',
        'payment_method',
        'amount',
        'status',
        'webhook_verified',
        'expires_at',
        'paid_at',
        'gateway_response',
    ];

    protected function casts(): array
    {
        return [
            'payos_order_code' => 'integer',
            'amount' => 'decimal:2',
            'webhook_verified' => 'boolean',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
