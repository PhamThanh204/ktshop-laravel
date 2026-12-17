<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductViewCounter extends Model
{
    protected $table = 'product_view_counters';

    protected $primaryKey = 'product_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'view_count',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'view_count' => 'integer',
            'updated_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
