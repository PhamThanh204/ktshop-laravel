<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAddress extends Model
{
    protected $table = 'user_addresses';

    protected $fillable = [
        'user_id',
        'recipient_name',
        'recipient_phone',
        'province',
        'district',
        'ward',
        'street_address',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function diaChiDayDu(): string
    {
        return implode(', ', array_filter([
            $this->street_address,
            $this->ward,
            $this->district,
            $this->province,
        ]));
    }
}
