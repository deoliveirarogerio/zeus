<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Blog\PostCategoryRequest;
use App\Models\BlogCategory;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Categorias do blog (tabela `blog_categories`, separada das categorias de produtos).
 */
class PostCategoryController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', BlogCategory::class);

        return Inertia::render('Admin/PostCategories/Index', [
            'categories' => BlogCategory::query()->ordered()->withCount('posts')->get()
                ->map(fn (BlogCategory $c) => [
                    ...$c->only(['id', 'name', 'slug', 'active', 'position', 'posts_count']),
                    'url' => $c->url(),
                ]),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', BlogCategory::class);

        return Inertia::render('Admin/PostCategories/Form', ['category' => null]);
    }

    public function store(PostCategoryRequest $request): RedirectResponse
    {
        $category = new BlogCategory($request->safe()->except('position'));
        $category->position = (int) ($request->validated('position') ?? 0);
        $category->save();

        return to_route('admin.post-categories.index')->with('success', 'Categoria criada.');
    }

    public function edit(BlogCategory $blogCategory): Response
    {
        $this->authorize('update', $blogCategory);

        return Inertia::render('Admin/PostCategories/Form', [
            'category' => $blogCategory->only(['id', 'name', 'slug', 'description', 'position', 'active', 'seo_title', 'seo_description']),
        ]);
    }

    public function update(PostCategoryRequest $request, BlogCategory $blogCategory): RedirectResponse
    {
        $blogCategory->fill($request->safe()->except('position'));
        $blogCategory->position = (int) ($request->validated('position') ?? 0);
        $blogCategory->save();

        return to_route('admin.post-categories.index')->with('success', 'Categoria atualizada.');
    }

    public function destroy(BlogCategory $blogCategory): RedirectResponse
    {
        $this->authorize('delete', $blogCategory);

        if ($blogCategory->posts()->withTrashed()->exists()) {
            return back()->with('error', 'Esta categoria tem artigos (inclusive excluídos). Mova os artigos para outra categoria ou apenas desative a categoria.');
        }

        $blogCategory->delete();

        return back()->with('success', 'Categoria excluída.');
    }
}
