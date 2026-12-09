<?php

namespace App\Models;

use App\Services\ImageService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $fillable = ['path', 'alt', 'position', 'is_cover'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_cover' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (ProductImage $image) => app(ImageService::class)->delete($image->path));
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function url(int $width = 800): string
    {
        return app(ImageService::class)->url($this->path, $width);
    }

    /**
     * @return array{id: int, url: string, thumb: string, srcset: string, alt: string}
     */
    public function toView(string $fallbackAlt = ''): array
    {
        $images = app(ImageService::class);

        return [
            'id' => $this->id,
            'url' => $images->url($this->path, 1200),
            'thumb' => $images->url($this->path, 400),
            'srcset' => $images->srcset($this->path),
            'alt' => $this->alt ?: $fallbackAlt,
        ];
    }
}
