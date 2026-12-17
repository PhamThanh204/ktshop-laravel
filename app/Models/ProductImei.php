<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductImei extends Model
{
    protected $table = 'product_imeis';

    protected $fillable = [
        'variant_id',
        'warehouse_id',
        'imei',
        'serial_number',
        'import_receipt_item_id',
        'cost_price',
        'status',
        'warranty_start_date',
        'warranty_end_date',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'warranty_start_date' => 'date',
            'warranty_end_date' => 'date',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function importReceiptItem(): BelongsTo
    {
        return $this->belongsTo(ImportReceiptItem::class, 'import_receipt_item_id');
    }

    public function exportReceiptImeis(): HasMany
    {
        return $this->hasMany(ExportReceiptImei::class, 'imei_id');
    }
}
