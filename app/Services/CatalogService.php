<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Facades\Cache;

/**
 * Consultas do catálogo usadas pelo site (menu, abas de categoria, destaques e JSON-LD).
 */
class CatalogService
{
    /**
     * Categorias do submenu Produtos e do rodapé (em cache até alguma categoria mudar).
     *
     * @return list<array{name: string, href: string, children: list<array{name: string, href: string}>}>
     */
    public function navCategories(): array
    {
        return Cache::rememberForever(ProductCategory::NAV_CACHE_KEY, fn () => ProductCategory::query()
            ->roots()->active()->ordered()
            ->with(['children' => fn ($q) => $q->active()->ordered()])
            ->get()
            ->map(fn (ProductCategory $c) => [
                'name' => $c->name,
                'href' => "/produtos/{$c->slug}",
                'children' => $c->children->map(fn (ProductCategory $child) => [
                    'name' => $child->name,
                    'href' => "/produtos/{$child->slug}",
                ])->values()->all(),
            ])
            ->values()
            ->all());
    }

    /**
     * Categorias principais ativas (abas da listagem).
     *
     * @return list<array{slug: string, name: string}>
     */
    public function rootCategories(): array
    {
        return ProductCategory::query()->roots()->active()->ordered()->get(['slug', 'name'])
            ->map(fn (ProductCategory $c) => $c->only(['slug', 'name']))
            ->all();
    }

    /**
     * Produtos em destaque na home.
     *
     * @return list<array<string, mixed>>
     */
    public function featured(int $limit = 8): array
    {
        return Product::query()->visible()->where('featured', true)->ordered()
            ->with(['category', 'cover'])
            ->limit($limit)
            ->get()
            ->map->toCard()
            ->all();
    }

    /**
     * JSON-LD `Product` (sem `offers`: o catálogo não tem preço) + `BreadcrumbList`.
     *
     * @return array<string, mixed>
     */
    public function productJsonLd(Product $product, string $brand): array
    {
        $url = url($product->url());
        $category = $product->category;

        $breadcrumbs = [
            ['name' => 'Início', 'url' => url('/')],
            ['name' => 'Produtos', 'url' => url('/produtos')],
            ['name' => $category->name, 'url' => url("/produtos/{$category->slug}")],
            ['name' => $product->name, 'url' => $url],
        ];

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Product',
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'description' => $product->seo_description ?: $product->summary,
                    'image' => $product->images->map(fn ($image) => $image->url(1200))->all() ?: null,
                    'category' => $category->name,
                    'brand' => ['@type' => 'Brand', 'name' => $brand],
                    'url' => $url,
                    'additionalProperty' => $product->specs->map(fn ($spec) => [
                        '@type' => 'PropertyValue',
                        'name' => $spec->name,
                        'value' => $spec->value,
                    ])->all() ?: null,
                ]),
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => collect($breadcrumbs)->map(fn (array $item, int $i) => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'name' => $item['name'],
                        'item' => $item['url'],
                    ])->all(),
                ],
            ],
        ];
    }
}
