<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Products\ProductCategoryRequest;
use App\Models\ProductCategory;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProductCategoryController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', ProductCategory::class);

        $row = fn (ProductCategory $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'active' => $c->active,
            'position' => $c->position,
            'products_count' => $c->products_count,
            'thumb' => $c->imageUrl(400),
        ];

        $categories = ProductCategory::query()->roots()->ordered()
            ->withCount('products')
            ->with(['children' => fn ($q) => $q->ordered()->withCount('products')])
            ->get()
            ->map(fn (ProductCategory $root) => [...$row($root), 'children' => $root->children->map($row)->all()]);

        return Inertia::render('Admin/ProductCategories/Index', ['categories' => $categories]);
    }

    public function create(): Response
    {
        $this->authorize('create', ProductCategory::class);

        return Inertia::render('Admin/ProductCategories/Form', [
            'category' => null,
            'parents' => $this->parentOptions(),
        ]);
    }

    public function store(ProductCategoryRequest $request, ImageService $images): RedirectResponse
    {
        $category = new ProductCategory($request->safe()->except(['image', 'remove_image']));
        $category->position = (int) ($request->validated('position') ?? 0);

        if ($request->hasFile('image')) {
            $category->image_path = $images->store($request->file('image'), 'categories');
        }

        $category->save();

        return to_route('admin.product-categories.index')->with('success', 'Categoria criada.');
    }

    public function edit(ProductCategory $productCategory): Response
    {
        $this->authorize('update', $productCategory);

        return Inertia::render('Admin/ProductCategories/Form', [
            'category' => [
                ...$productCategory->only(['id', 'parent_id', 'name', 'slug', 'description', 'position', 'active', 'seo_title', 'seo_description']),
                'image' => $productCategory->imageUrl(400),
                'has_children' => $productCategory->children()->exists(),
            ],
            'parents' => $this->parentOptions($productCategory),
        ]);
    }

    public function update(ProductCategoryRequest $request, ProductCategory $productCategory, ImageService $images): RedirectResponse
    {
        $productCategory->fill($request->safe()->except(['image', 'remove_image']));
        $productCategory->position = (int) ($request->validated('position') ?? 0);

        if ($request->boolean('remove_image') || $request->hasFile('image')) {
            $images->delete($productCategory->image_path);
            $productCategory->image_path = null;
        }

        if ($request->hasFile('image')) {
            $productCategory->image_path = $images->store($request->file('image'), 'categories');
        }

        $productCategory->save();

        return to_route('admin.product-categories.index')->with('success', 'Categoria atualizada.');
    }

    public function destroy(ProductCategory $productCategory, ImageService $images): RedirectResponse
    {
        $this->authorize('delete', $productCategory);

        if ($productCategory->children()->exists()) {
            return back()->with('error', 'Exclua ou mova as subcategorias antes de excluir esta categoria.');
        }

        if ($productCategory->products()->withTrashed()->exists()) {
            return back()->with('error', 'Esta categoria tem produtos (inclusive excluídos). Mova os produtos para outra categoria ou apenas desative a categoria.');
        }

        $images->delete($productCategory->image_path);
        $productCategory->delete();

        return back()->with('success', 'Categoria excluída.');
    }

    /**
     * Só categorias principais podem ser mãe (2 níveis).
     *
     * @return list<array{value: int, label: string}>
     */
    private function parentOptions(?ProductCategory $except = null): array
    {
        return ProductCategory::query()->roots()->ordered()
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->get(['id', 'name'])
            ->map(fn (ProductCategory $c) => ['value' => $c->id, 'label' => $c->name])
            ->all();
    }
}
