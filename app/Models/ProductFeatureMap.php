<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductFeatureMap extends Model
{
    protected $table = 'product_feature_map';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'product_id',
        'feature_id',
    ];
}
