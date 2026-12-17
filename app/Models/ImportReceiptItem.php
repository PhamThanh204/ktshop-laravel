<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportReceiptItem extends Model
{
    protected $table = 'import_receipt_items';

    public $timestamps = false;

    protected $fillable = [
        'import_receipt_id',
        'variant_id',
        'quantity',
        'unit_cost',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function importReceipt(): BelongsTo
    {
        return $this->belongsTo(ImportReceipt::class, 'import_receipt_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function imeis(): HasMany
    {
        return $this->hasMany(ProductImei::class, 'import_receipt_item_id');
    }
}
