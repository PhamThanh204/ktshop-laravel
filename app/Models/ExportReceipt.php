<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExportReceipt extends Model
{
    protected $table = 'export_receipts';

    protected $fillable = [
        'receipt_code',
        'warehouse_id',
        'order_id',
        'export_type',
        'created_by',
        'export_date',
        'total_quantity',
        'total_amount',
        'status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'export_date' => 'datetime',
            'total_quantity' => 'integer',
            'total_amount' => 'decimal:2',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExportReceiptItem::class, 'export_receipt_id');
    }
}
