<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Services\SettingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Blog público (seção 10.4): lista com busca, filtros por categoria e tag, artigo e RSS.
 */
class BlogController extends Controller
{
    public const PER_PAGE = 9;

    public function index(Request $request): Response
    {
        $q = Str::of((string) $request->query('q'))->trim()->limit(100, '')->toString();

        return $this->list([
            'posts' => $this->paginate(BlogPost::query()->search($q)),
            'q' => $q,
        ]);
    }

    public function category(string $slug): Response
    {
        $category = BlogCategory::query()->active()->where('slug', $slug)->firstOrFail();

        return $this->list([
            'posts' => $this->paginate(BlogPost::query()->where('blog_category_id', $category->id)),
            'category' => $category->only(['slug', 'name', 'description', 'seo_title', 'seo_description']),
        ]);
    }

    public function tag(string $slug): Response
    {
        $tag = BlogTag::query()->where('slug', $slug)->firstOrFail();

        return $this->list([
            'posts' => $this->paginate(BlogPost::query()->whereHas('tags', fn ($q) => $q->whereKey($tag->id))),
            'tag' => $tag->only(['slug', 'name']),
        ]);
    }

    public function show(Request $request, SettingService $settings, string $slug): Response
    {
        $post = BlogPost::query()->published()
            ->where('slug', $slug)
            ->with(['category', 'tags', 'author'])
            ->firstOrFail();

        $this->countView($request, $post);

        $tagIds = $post->tags->pluck('id');
        $related = BlogPost::query()->published()
            ->whereKeyNot($post->id)
            ->where(fn ($q) => $q->where('blog_category_id', $post->blog_category_id)
                ->orWhereHas('tags', fn ($q) => $q->whereIn('blog_tags.id', $tagIds)))
            ->with('category')
            ->latestFirst()
            ->limit(3)
            ->get()
            ->map->toCard();

        $company = $settings->all()['company']['name'] ?? config('app.name');

        return Inertia::render('Site/Blog/Show', [
            'post' => [
                ...$post->toCard(),
                'content' => $post->content,
                'image' => $post->coverUrl(1200),
                'share_image' => $post->shareImageUrl(),
                'seo_title' => $post->seo_title,
                'seo_description' => $post->seo_description,
                'published_at' => $post->published_at?->toIso8601String(),
                'updated_at' => $post->updated_at?->toIso8601String(),
                'author' => $post->author?->name ?? $company,
                'tags' => $post->tags->map->only(['slug', 'name'])->all(),
            ],
            'related' => $related,
            'jsonLd' => $this->jsonLd($post, $company),
        ]);
    }

    public function feed(SettingService $settings): \Illuminate\Http\Response
    {
        $posts = BlogPost::query()->published()->with('category')->latestFirst()->limit(20)->get();

        return response()
            ->view('blog.feed', [
                'posts' => $posts,
                'company' => $settings->all()['company']['name'] ?? config('app.name'),
            ])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function list(array $props): Response
    {
        return Inertia::render('Site/Blog/Index', [
            'categories' => BlogCategory::query()->active()->ordered()
                ->whereHas('posts', fn ($q) => $q->published())
                ->get(['slug', 'name'])
                ->map->only(['slug', 'name']),
            'q' => '',
            'category' => null,
            'tag' => null,
            ...$props,
        ]);
    }

    /**
     * @param  Builder<BlogPost>  $query
     */
    private function paginate($query): LengthAwarePaginator
    {
        return $query->published()
            ->with('category')
            ->latestFirst()
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (BlogPost $post) => $post->toCard());
    }

    /**
     * Contador de leituras (ignora robôs e não altera `updated_at`).
     */
    private function countView(Request $request, BlogPost $post): void
    {
        if (preg_match('/bot|crawl|spider|slurp|preview/i', (string) $request->userAgent())) {
            return;
        }

        BlogPost::query()->whereKey($post->id)->toBase()->increment('views_count');
    }

    /**
     * JSON-LD `Article` + `BreadcrumbList` (seção 10.4).
     *
     * @return array<string, mixed>
     */
    private function jsonLd(BlogPost $post, string $company): array
    {
        $url = url($post->url());
        $breadcrumbs = [
            ['name' => 'Início', 'url' => url('/')],
            ['name' => 'Blog', 'url' => url('/blog')],
            ['name' => $post->category->name, 'url' => url($post->category->url())],
            ['name' => $post->title, 'url' => $url],
        ];

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Article',
                    'headline' => $post->title,
                    'description' => $post->seo_description ?: $post->excerpt,
                    'image' => [$post->shareImageUrl()],
                    'datePublished' => $post->published_at?->toIso8601String(),
                    'dateModified' => $post->updated_at?->toIso8601String(),
                    'author' => $post->author
                        ? ['@type' => 'Person', 'name' => $post->author->name]
                        : ['@type' => 'Organization', 'name' => $company],
                    'publisher' => ['@type' => 'Organization', 'name' => $company],
                    'articleSection' => $post->category->name,
                    'keywords' => $post->tags->pluck('name')->implode(', ') ?: null,
                    'mainEntityOfPage' => $url,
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
