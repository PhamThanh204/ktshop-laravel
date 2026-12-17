<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExportReceiptItem extends Model
{
    protected $table = 'export_receipt_items';

    public $timestamps = false;

    protected $fillable = [
        'export_receipt_id',
        'variant_id',
        'order_item_id',
        'quantity',
        'unit_price',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function exportReceipt(): BelongsTo
    {
        return $this->belongsTo(ExportReceipt::class, 'export_receipt_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function exportImeis(): HasMany
    {
        return $this->hasMany(ExportReceiptImei::class, 'export_receipt_item_id');
    }
}
