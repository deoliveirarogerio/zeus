<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Linha da ficha técnica (nome → valor).
 */
class ProductAttribute extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'value', 'position'];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
