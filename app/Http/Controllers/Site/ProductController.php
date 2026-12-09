<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SiteContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Catálogo somente para orçamento (sem preço). Na Etapa 4 passa a ler do banco.
 */
class ProductController extends Controller
{
    public function index(Request $request, SiteContentService $content): Response
    {
        $q = Str::of((string) $request->query('q'))->trim()->limit(100, '')->toString();

        $products = collect($content->products())
            ->when($q !== '', fn ($c) => $c->filter(fn (array $p) => Str::contains(Str::ascii($p['name'].' '.$p['summary']), Str::ascii($q), ignoreCase: true)))
            ->map($content->productCard(...))
            ->values();

        return Inertia::render('Site/Products/Index', [
            'categories' => $content->categories(),
            'products' => $products,
            'q' => $q,
        ]);
    }

    public function category(SiteContentService $content, string $category): Response
    {
        $data = $content->category($category) ?? abort(404);

        return Inertia::render('Site/Products/Category', [
            'category' => $data,
            'categories' => $content->categories(),
            'products' => array_map($content->productCard(...), $content->productsInCategory($category)),
        ]);
    }

    public function show(SiteContentService $content, string $category, string $product): Response
    {
        $data = $content->product($category, $product) ?? abort(404);
        $related = array_filter($content->productsInCategory($category), fn (array $p) => $p['slug'] !== $product);

        return Inertia::render('Site/Products/Show', [
            'product' => $data,
            'category' => $content->category($category),
            'related' => array_map($content->productCard(...), array_slice(array_values($related), 0, 4)),
        ]);
    }
}
