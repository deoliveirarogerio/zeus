<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SaveProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Products\BulkProductRequest;
use App\Http\Requests\Admin\Products\ProductRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Product::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'featured'])],
        ]);

        $products = Product::query()
            ->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, function ($query, $id) {
                $category = ProductCategory::find($id);
                $query->whereIn('category_id', $category?->selfAndChildrenIds(onlyActive: false) ?? [0]);
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => match ($status) {
                'active' => $query->where('active', true),
                'inactive' => $query->where('active', false),
                'featured' => $query->where('featured', true),
            })
            ->with(['category', 'cover', 'updatedBy:id,name'])
            ->ordered()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'category' => $product->category->name,
                'thumb' => $product->coverUrl(400),
                'has_image' => $product->cover !== null,
                'active' => $product->active,
                'featured' => $product->featured,
                'url' => $product->url(),
                'updated_at' => $product->updated_at?->format('d/m/Y H:i'),
                'updated_by' => $product->updatedBy?->name,
            ]);

        return Inertia::render('Admin/Products/Index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Product::class);

        return Inertia::render('Admin/Products/Form', [
            'product' => null,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(ProductRequest $request, SaveProduct $save): RedirectResponse
    {
        $product = $save->handle($request->validated(), $request->user());

        return to_route('admin.products.edit', $product)->with('success', 'Produto criado. Agora você pode adicionar as fotos.');
    }

    public function edit(Product $product): Response
    {
        $this->authorize('update', $product);

        $product->load(['category', 'images', 'specs', 'downloads:id,title', 'updatedBy:id,name']);

        return Inertia::render('Admin/Products/Form', [
            'product' => [
                ...$product->only(['id', 'category_id', 'name', 'slug', 'sku', 'summary', 'description', 'featured', 'active', 'position', 'seo_title', 'seo_description', 'views_count']),
                'url' => $product->url(),
                'specs' => $product->specs->map->only(['name', 'value'])->all(),
                'images' => $product->images->map(fn ($image) => [
                    'id' => $image->id,
                    'thumb' => $image->url(400),
                    'alt' => $image->alt,
                ])->all(),
                'downloads' => $product->downloads->map->only(['id', 'title'])->all(),
                'updated_at' => $product->updated_at?->format('d/m/Y H:i'),
                'updated_by' => $product->updatedBy?->name,
            ],
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $save): RedirectResponse
    {
        $save->handle($request->validated(), $request->user(), $product);

        return back()->with('success', 'Produto atualizado.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $product->delete();

        return to_route('admin.products.index')->with('success', 'Produto excluído.');
    }

    public function bulk(BulkProductRequest $request): RedirectResponse
    {
        $ids = $request->validated('ids');
        $query = Product::query()->whereKey($ids);
        $userId = $request->user()->id;

        match ($request->validated('action')) {
            'activate' => $query->update(['active' => true, 'updated_by' => $userId]),
            'deactivate' => $query->update(['active' => false, 'updated_by' => $userId]),
            'feature' => $query->update(['featured' => true, 'updated_by' => $userId]),
            'unfeature' => $query->update(['featured' => false, 'updated_by' => $userId]),
            'delete' => $query->get()->each->delete(),
        };

        return back()->with('success', count($ids) === 1 ? '1 produto atualizado.' : count($ids).' produtos atualizados.');
    }

    /**
     * Categorias para os seletores (subcategorias recuadas sob a categoria-mãe).
     *
     * @return list<array{value: int, label: string}>
     */
    private function categoryOptions(): array
    {
        return ProductCategory::query()->roots()->ordered()->with(['children' => fn ($q) => $q->ordered()])->get()
            ->flatMap(fn (ProductCategory $root) => [
                ['value' => $root->id, 'label' => $root->name.($root->active ? '' : ' (inativa)')],
                ...$root->children->map(fn (ProductCategory $child) => [
                    'value' => $child->id,
                    'label' => '— '.$child->name.($child->active ? '' : ' (inativa)'),
                ]),
            ])
            ->values()
            ->all();
    }
}
