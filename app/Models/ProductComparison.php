<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductComparison extends Model
{
    protected $table = 'product_comparisons';

    protected $fillable = [
        'user_id',
        'session_key',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductComparisonItem::class, 'comparison_id')->orderBy('sort_order');
    }
}
