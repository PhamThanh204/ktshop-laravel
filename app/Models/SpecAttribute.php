<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpecAttribute extends Model
{
    protected $table = 'spec_attributes';

    public $timestamps = false;

    protected $fillable = [
        'group_name',
        'name',
        'unit',
        'data_type',
        'is_filterable',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_filterable' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class, 'attribute_id');
    }
}
