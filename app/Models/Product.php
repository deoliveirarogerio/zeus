<?php

namespace App\Models;

use App\Services\SiteContentService;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * Produto do catálogo (somente orçamento: sem preço).
 *
 * @property bool $active
 * @property bool $featured
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasSlug, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'summary',
        'description',
        'featured',
        'active',
        'position',
        'seo_title',
        'seo_description',
    ];

    protected $attributes = [
        'active' => true,
        'featured' => false,
        'position' => 0,
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'featured' => 'boolean',
            'position' => 'integer',
            'views_count' => 'integer',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate()
            ->preventOverwrite()
            ->extraScope(fn ($query) => $query->withTrashed());
    }

    /** @return BelongsTo<ProductCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Capa = primeira imagem da galeria (seção 10.3).
     *
     * @return HasOne<ProductImage, $this>
     */
    public function cover(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['position' => 'min', 'id' => 'min']);
    }

    /**
     * Ficha técnica. (O nome `attributes` não é usado porque colide com a propriedade do Eloquent.)
     *
     * @return HasMany<ProductAttribute, $this>
     */
    public function specs(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('position');
    }

    /** @return BelongsToMany<Download, $this> */
    public function downloads(): BelongsToMany
    {
        return $this->belongsToMany(Download::class, 'product_files');
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Visível no site: ativo e com categoria (e categoria-mãe) ativa.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('active', true)->whereHas('category', fn ($q) => $q
            ->where('active', true)
            ->where(fn ($q) => $q->whereNull('parent_id')->orWhereHas('parent', fn ($q) => $q->where('active', true))));
    }

    /**
     * Ordem do catálogo: pela ordem da categoria, depois pela ordem do produto e pelo nome.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy(ProductCategory::query()->select('position')->whereColumn('product_categories.id', 'products.category_id'))
            ->orderBy('products.position')
            ->orderBy('products.name');
    }

    /**
     * Busca por nome, SKU ou resumo.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $query->where(fn ($q) => $q
            ->where('name', 'like', $like)
            ->orWhere('sku', 'like', $like)
            ->orWhere('summary', 'like', $like));
    }

    public function url(): string
    {
        return "/produtos/{$this->category->slug}/{$this->slug}";
    }

    public function coverUrl(int $width = 800): string
    {
        return $this->cover?->url($width)
            ?? SiteContentService::placeholder(600, 600, $this->sku ?: $this->name, 'E6F3FC', '0670B4');
    }

    /**
     * Dados para os cards do site (ProductCard.vue).
     *
     * @return array<string, mixed>
     */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'sku' => $this->sku,
            'summary' => $this->summary,
            'image' => $this->coverUrl(400),
            'url' => $this->url(),
            'category' => $this->category->name,
        ];
    }
}
