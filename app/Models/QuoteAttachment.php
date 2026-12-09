<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Foto ou PDF enviado com o pedido. Fica no disco privado; só o painel baixa.
 */
class QuoteAttachment extends Model
{
    public const DISK = 'local';

    protected $fillable = ['path', 'original_name', 'mime', 'size'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (QuoteAttachment $a) => Storage::disk(self::DISK)->delete($a->path));
    }

    /** @return BelongsTo<QuoteRequest, $this> */
    public function quoteRequest(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class);
    }
}
