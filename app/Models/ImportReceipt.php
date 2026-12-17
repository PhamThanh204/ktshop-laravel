<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportReceipt extends Model
{
    protected $table = 'import_receipts';

    protected $fillable = [
        'receipt_code',
        'supplier_id',
        'warehouse_id',
        'created_by',
        'import_date',
        'total_quantity',
        'total_amount',
        'status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'import_date' => 'datetime',
            'total_quantity' => 'integer',
            'total_amount' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ImportReceiptItem::class, 'import_receipt_id');
    }
}
