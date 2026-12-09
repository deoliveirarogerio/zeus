<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Services\ImageService;
use App\Services\SiteContentService;
use Database\Factories\BlogPostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * Artigo do blog (seção 10.4). Aparece no site quando não é rascunho e a data de publicação já passou.
 *
 * @property PostStatus $status
 * @property Carbon|null $published_at
 */
class BlogPost extends Model
{
    /** @use HasFactory<BlogPostFactory> */
    use HasFactory, HasSlug, SoftDeletes;

    /** Palavras por minuto usadas no tempo de leitura. */
    public const WORDS_PER_MINUTE = 200;

    protected $fillable = [
        'blog_category_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'cover_alt',
        'status',
        'published_at',
        'seo_title',
        'seo_description',
    ];

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'published_at' => 'datetime',
            'reading_time' => 'integer',
            'views_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (BlogPost $post) {
            if ($post->isDirty('content')) {
                $post->reading_time = self::readingTime((string) $post->content);
            }
        });

        // Arquivos de imagem só saem na exclusão definitiva (a lixeira mantém o artigo restaurável).
        static::forceDeleted(function (BlogPost $post) {
            app(ImageService::class)->delete($post->cover_path);
            app(ImageService::class)->delete($post->og_image_path, [1200]);
        });
    }

    public static function readingTime(string $html): int
    {
        $text = html_entity_decode(strip_tags(str_replace('>', '> ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $words = count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate()
            ->preventOverwrite()
            ->extraScope(fn ($query) => $query->withTrashed());
    }

    /** @return BelongsTo<BlogCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return BelongsToMany<BlogTag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(BlogTag::class, 'blog_post_tag')->orderBy('name');
    }

    /**
     * Visível no site: publicado ou agendado com a data já alcançada, em categoria ativa.
     *
     * @param  Builder<BlogPost>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', '!=', PostStatus::Draft->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('category', fn (Builder $q) => $q->where('active', true));
    }

    /** @param Builder<BlogPost> $query */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /** @param Builder<BlogPost> $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
        $query->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('excerpt', 'like', $like));
    }

    public function url(): string
    {
        return "/blog/{$this->slug}";
    }

    public function coverUrl(int $width = 800): string
    {
        return $this->cover_path
            ? app(ImageService::class)->url($this->cover_path, $width)
            : SiteContentService::placeholder(1200, 675, $this->title, '0B2A3F', 'E6F3FC');
    }

    public function coverSrcset(): ?string
    {
        return $this->cover_path ? app(ImageService::class)->srcset($this->cover_path) : null;
    }

    /** Imagem de compartilhamento (JPEG 1200×630): a própria para redes sociais ou a gerada da capa. */
    public function shareImageUrl(): string
    {
        $base = $this->og_image_path ?: $this->cover_path;

        return $base
            ? app(ImageService::class)->shareUrl($base)
            : SiteContentService::placeholder(ImageService::SHARE_WIDTH, ImageService::SHARE_HEIGHT, $this->title, '0B2A3F', 'E6F3FC');
    }

    /**
     * Dados do card (lista do blog, home e relacionados).
     *
     * @return array<string, mixed>
     */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'url' => $this->url(),
            'image' => $this->coverUrl(800),
            'srcset' => $this->coverSrcset(),
            'image_alt' => $this->cover_alt ?? '',
            'date' => $this->published_at?->toDateString(),
            'reading_time' => $this->reading_time,
            'category' => $this->relationLoaded('category') ? $this->category->only(['slug', 'name']) : null,
        ];
    }
}
