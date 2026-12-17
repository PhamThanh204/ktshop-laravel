<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'short_description',
        'description',
        'warranty_months',
        'is_featured',
        'status',
        'avg_rating',
        'review_count',
        'sold_count',
    ];

    protected function casts(): array
    {
        return [
            'warranty_months' => 'integer',
            'is_featured' => 'boolean',
            'avg_rating' => 'decimal:2',
            'review_count' => 'integer',
            'sold_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id')
            ->orderByDesc('is_default')
            ->orderBy('sale_price');
    }

    public function defaultVariant(): HasOne
    {
        return $this->hasOne(ProductVariant::class, 'product_id')
            ->where('status', 'active')
            ->orderByDesc('is_default')
            ->orderBy('sale_price');
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class, 'product_id');
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductFeature::class,
            'product_feature_map',
            'product_id',
            'feature_id'
        );
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')
            ->orderByDesc('is_primary')
            ->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class, 'product_id')
            ->orderByDesc('is_primary')
            ->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }

    public function viewCounter(): HasOne
    {
        return $this->hasOne(ProductViewCounter::class, 'product_id');
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(UserWishlist::class, 'product_id');
    }
}
