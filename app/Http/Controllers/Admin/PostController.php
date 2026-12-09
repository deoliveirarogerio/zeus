<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SavePost;
use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Blog\PostRequest;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Artigos do blog no painel (seção 10.4).
 */
class PostController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', BlogPost::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(PostStatus::class)],
        ]);

        $posts = BlogPost::query()
            ->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('blog_category_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->with(['category:id,name,active', 'author:id,name'])
            ->orderByRaw('published_at is null desc')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (BlogPost $post) => [
                'id' => $post->id,
                'title' => $post->title,
                'category' => $post->category->name,
                'thumb' => $post->cover_path ? $post->coverUrl(400) : null,
                'status' => $post->status->value,
                'status_label' => $this->statusLabel($post),
                'published_at' => $post->published_at?->format('d/m/Y H:i'),
                'author' => $post->author?->name,
                'views' => $post->views_count,
                'url' => $post->url(),
                'visible' => $this->isVisible($post),
            ]);

        return Inertia::render('Admin/Posts/Index', [
            'posts' => $posts,
            'filters' => $filters,
            'categories' => $this->categoryOptions(),
            'statuses' => PostStatus::options(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', BlogPost::class);

        return Inertia::render('Admin/Posts/Form', $this->formProps(null));
    }

    public function store(PostRequest $request, SavePost $save): RedirectResponse
    {
        $post = $save->handle($request->validated(), $request->user(), null, $request->file('cover'), $request->file('og_image'));

        return to_route('admin.posts.edit', $post)->with('success', 'Artigo criado.');
    }

    public function edit(BlogPost $post): Response
    {
        $this->authorize('update', $post);

        return Inertia::render('Admin/Posts/Form', $this->formProps($post));
    }

    public function update(PostRequest $request, BlogPost $post, SavePost $save): RedirectResponse
    {
        $save->handle($request->validated(), $request->user(), $post, $request->file('cover'), $request->file('og_image'));

        return to_route('admin.posts.edit', $post)->with('success', 'Artigo salvo.');
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        $post->delete();

        return to_route('admin.posts.index')->with('success', 'Artigo excluído.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(?BlogPost $post): array
    {
        $post?->load(['category:id,active', 'tags', 'author:id,name', 'updatedBy:id,name']);

        return [
            'post' => $post ? [
                ...$post->only(['id', 'blog_category_id', 'title', 'slug', 'excerpt', 'content', 'cover_alt', 'seo_title', 'seo_description', 'views_count', 'reading_time']),
                'status' => $post->status->value,
                'published_at' => $post->published_at?->format('Y-m-d\TH:i'),
                'cover' => $post->cover_path ? $post->coverUrl(800) : null,
                'og_image' => $post->og_image_path ? $post->shareImageUrl() : null,
                'tags' => $post->tags->pluck('name')->all(),
                'url' => $post->url(),
                'visible' => $this->isVisible($post),
                'author' => $post->author?->name,
                'updated_at' => $post->updated_at?->format('d/m/Y H:i'),
                'updated_by' => $post->updatedBy?->name,
            ] : null,
            'categories' => $this->categoryOptions(),
            'statuses' => PostStatus::options(),
            'tagSuggestions' => BlogTag::query()->orderBy('name')->pluck('name'),
        ];
    }

    private function isVisible(BlogPost $post): bool
    {
        return $post->status !== PostStatus::Draft
            && $post->published_at?->lte(now())
            && $post->category?->active;
    }

    /** Situação exibida: agendado com a data já passada aparece como publicado. */
    private function statusLabel(BlogPost $post): string
    {
        if ($post->status === PostStatus::Scheduled && $post->published_at?->isPast()) {
            return PostStatus::Published->label();
        }

        return $post->status->label();
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function categoryOptions(): array
    {
        return BlogCategory::query()->ordered()->get(['id', 'name', 'active'])
            ->map(fn (BlogCategory $c) => ['value' => $c->id, 'label' => $c->name.($c->active ? '' : ' (inativa)')])
            ->all();
    }
}
