<?php

namespace App\Models;

use App\Services\ImageService;
use Database\Factories\ProductCategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * Categoria de produtos em até 2 níveis (categoria → subcategoria).
 *
 * @property bool $active
 */
class ProductCategory extends Model
{
    /** @use HasFactory<ProductCategoryFactory> */
    use HasFactory, HasSlug;

    /** Cache do submenu Produtos (limpo ao salvar ou excluir uma categoria). */
    public const NAV_CACHE_KEY = 'site.nav_categories';

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'image_path',
        'position',
        'active',
        'seo_title',
        'seo_description',
    ];

    protected $attributes = [
        'active' => true,
        'position' => 0,
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $forget = fn () => Cache::forget(self::NAV_CACHE_KEY);
        static::saved($forget);
        static::deleted($forget);
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate()
            ->preventOverwrite();
    }

    /** @return BelongsTo<ProductCategory, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<ProductCategory, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    /** @param Builder<ProductCategory> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /** @param Builder<ProductCategory> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('name');
    }

    /** @param Builder<ProductCategory> $query */
    public function scopeRoots(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * IDs desta categoria e das subcategorias (a página da categoria lista os produtos de ambas).
     *
     * @return list<int>
     */
    public function selfAndChildrenIds(bool $onlyActive = true): array
    {
        $children = $this->children()->when($onlyActive, fn ($q) => $q->active())->pluck('id')->all();

        return [$this->id, ...$children];
    }

    public function imageUrl(int $width = 800): ?string
    {
        return $this->image_path ? app(ImageService::class)->url($this->image_path, $width) : null;
    }
}
