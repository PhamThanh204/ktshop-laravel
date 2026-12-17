<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductComparisonItem extends Model
{
    protected $table = 'product_comparison_items';

    public $timestamps = false;

    protected $fillable = [
        'comparison_id',
        'product_id',
        'variant_id',
        'sort_order',
        'added_at',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'added_at' => 'datetime',
        ];
    }

    public function comparison(): BelongsTo
    {
        return $this->belongsTo(ProductComparison::class, 'comparison_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
