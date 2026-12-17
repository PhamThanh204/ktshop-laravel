<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $table = 'warehouses';

    protected $fillable = [
        'code',
        'name',
        'address',
        'phone',
        'manager_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function imeis(): HasMany
    {
        return $this->hasMany(ProductImei::class, 'warehouse_id');
    }

    public function importReceipts(): HasMany
    {
        return $this->hasMany(ImportReceipt::class, 'warehouse_id');
    }

    public function exportReceipts(): HasMany
    {
        return $this->hasMany(ExportReceipt::class, 'warehouse_id');
    }
}
