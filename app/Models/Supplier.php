<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $table = 'suppliers';

    protected $fillable = [
        'code',
        'name',
        'contact_person',
        'phone',
        'email',
        'tax_code',
        'address',
        'status',
    ];

    public function importReceipts(): HasMany
    {
        return $this->hasMany(ImportReceipt::class, 'supplier_id');
    }
}
