<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSpecification extends Model
{
    protected $table = 'product_specifications';

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'attribute_id',
        'spec_value',
        'numeric_value',
    ];

    protected function casts(): array
    {
        return [
            'numeric_value' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(SpecAttribute::class, 'attribute_id');
    }
}
