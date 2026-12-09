<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item do orçamento. Nome e código são cópias (snapshot) do produto no momento do pedido.
 */
class QuoteItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'product_name_snapshot', 'sku_snapshot', 'quantity', 'notes'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    /** @return BelongsTo<QuoteRequest, $this> */
    public function quoteRequest(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
