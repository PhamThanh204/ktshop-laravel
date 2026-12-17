<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportReceiptImei extends Model
{
    protected $table = 'export_receipt_imeis';

    public const UPDATED_AT = null;

    protected $fillable = [
        'export_receipt_item_id',
        'imei_id',
    ];

    public function exportReceiptItem(): BelongsTo
    {
        return $this->belongsTo(ExportReceiptItem::class, 'export_receipt_item_id');
    }

    public function imei(): BelongsTo
    {
        return $this->belongsTo(ProductImei::class, 'imei_id');
    }
}
