<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\CatalogService;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Catálogo somente para orçamento (sem preço). Paginação de 12 (seção 10.3).
 */
class ProductController extends Controller
{
    public const PER_PAGE = 12;

    public function index(Request $request, CatalogService $catalog): Response
    {
        $q = $this->searchTerm($request);
        $categorySlug = (string) $request->query('categoria');
        $category = $categorySlug !== '' ? $this->findCategory($categorySlug) : null;

        $products = Product::query()->visible()
            ->search($q)
            ->when($category, fn ($query) => $query->whereIn('category_id', $category->selfAndChildrenIds()))
            ->with(['category', 'cover'])
            ->ordered()
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Product $p) => $p->toCard());

        return Inertia::render('Site/Products/Index', [
            'categories' => $catalog->rootCategories(),
            'products' => $products,
            'q' => $q,
            'activeCategory' => $category?->slug,
        ]);
    }

    public function category(CatalogService $catalog, string $category): Response
    {
        $model = $this->findCategory($category);
        $model->load(['parent', 'children' => fn ($q) => $q->active()->ordered()]);

        $products = Product::query()->visible()
            ->whereIn('category_id', $model->selfAndChildrenIds())
            ->with(['category', 'cover'])
            ->ordered()
            ->paginate(self::PER_PAGE)
            ->through(fn (Product $p) => $p->toCard());

        // Subcategorias: as filhas da categoria principal (também na página de uma subcategoria).
        $root = $model->parent ?? $model;
        $subcategories = $root->children()->active()->ordered()->get(['slug', 'name'])->map->only(['slug', 'name']);

        return Inertia::render('Site/Products/Category', [
            'category' => [
                'slug' => $model->slug,
                'name' => $model->name,
                'description' => $model->description,
                'seo_title' => $model->seo_title,
                'seo_description' => $model->seo_description,
                'parent' => $model->parent?->only(['slug', 'name']),
            ],
            'rootSlug' => $root->slug,
            'categories' => $catalog->rootCategories(),
            'subcategories' => $subcategories,
            'products' => $products,
        ]);
    }

    public function show(Request $request, CatalogService $catalog, SettingService $settings, string $category, string $product): Response
    {
        $model = Product::query()->visible()
            ->where('slug', $product)
            ->whereHas('category', fn ($q) => $q->where('slug', $category))
            ->with(['category.parent', 'images', 'specs', 'downloads' => fn ($q) => $q->active()->ordered()])
            ->firstOrFail();

        $this->countView($request, $model);

        $related = Product::query()->visible()
            ->where('category_id', $model->category_id)
            ->whereKeyNot($model->id)
            ->with(['category', 'cover'])
            ->ordered()
            ->limit(4)
            ->get()
            ->map->toCard();

        return Inertia::render('Site/Products/Show', [
            'product' => [
                'id' => $model->id,
                'slug' => $model->slug,
                'name' => $model->name,
                'sku' => $model->sku,
                'summary' => $model->summary,
                'description' => $model->description,
                'seo_title' => $model->seo_title,
                'seo_description' => $model->seo_description,
                'url' => $model->url(),
                'image' => $model->coverUrl(1200),
                'images' => $model->images->map->toView($model->name)->all(),
                'specs' => $model->specs->map->only(['name', 'value'])->all(),
                'downloads' => $model->downloads->map->toView()->all(),
            ],
            'category' => $model->category->only(['slug', 'name']),
            'parentCategory' => $model->category->parent?->only(['slug', 'name']),
            'related' => $related,
            'jsonLd' => $catalog->productJsonLd($model, $settings->all()['company']['name'] ?? config('app.name')),
        ]);
    }

    private function searchTerm(Request $request): string
    {
        return Str::of((string) $request->query('q'))->trim()->limit(100, '')->toString();
    }

    /**
     * Categoria ativa (e, se for subcategoria, com a categoria-mãe ativa).
     */
    private function findCategory(string $slug): ProductCategory
    {
        return ProductCategory::query()->active()
            ->where('slug', $slug)
            ->where(fn ($q) => $q->whereNull('parent_id')->orWhereHas('parent', fn ($q) => $q->where('active', true)))
            ->firstOrFail();
    }

    /**
     * Contador simples de visualizações (ignora robôs e não altera `updated_at`).
     */
    private function countView(Request $request, Product $product): void
    {
        if (preg_match('/bot|crawl|spider|slurp|preview/i', (string) $request->userAgent())) {
            return;
        }

        Product::query()->whereKey($product->id)->toBase()->increment('views_count');
    }
}
