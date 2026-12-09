<?php

namespace App\Actions;

use App\Enums\PostStatus;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\User;
use App\Services\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mews\Purifier\Facades\Purifier;

/**
 * Grava um artigo: conteúdo sanitizado (Purifier "editor"), capa e imagem OG em WebP,
 * tags (cria as que não existem) e data de publicação coerente com a situação.
 */
class SavePost
{
    public function __construct(private ImageService $images) {}

    /**
     * @param  array<string, mixed>  $data  Dados validados por PostRequest.
     */
    public function handle(array $data, User $user, ?BlogPost $post = null, ?UploadedFile $cover = null, ?UploadedFile $ogImage = null): BlogPost
    {
        return DB::transaction(function () use ($data, $user, $post, $cover, $ogImage) {
            $post ??= new BlogPost;

            $status = PostStatus::from($data['status']);
            $publishedAt = $data['published_at'] ?? null;

            // Publicado sem data = agora. Rascunho mantém a data escolhida (ou nenhuma).
            if ($status === PostStatus::Published && ! $publishedAt) {
                $publishedAt = $post->published_at ?? now();
            }

            $post->fill([
                ...collect($data)->only(['blog_category_id', 'title', 'slug', 'excerpt', 'cover_alt', 'seo_title', 'seo_description'])->all(),
                'content' => $this->cleanHtml($data['content'] ?? null),
                'status' => $status,
                'published_at' => $publishedAt,
            ]);

            if (! $post->exists) {
                $post->author_id = $user->id;
            }
            $post->updated_by = $user->id;

            if (($data['remove_cover'] ?? false) || $cover) {
                $this->images->delete($post->cover_path);
                $post->cover_path = null;
            }
            if ($cover) {
                $post->cover_path = $this->images->store($cover, 'blog');
                $this->images->storeShare($cover, $post->cover_path);
            }

            if (($data['remove_og_image'] ?? false) || $ogImage) {
                $this->images->delete($post->og_image_path, [1200]);
                $post->og_image_path = null;
            }
            if ($ogImage) {
                $post->og_image_path = $this->images->store($ogImage, 'blog/og', [1200]);
                $this->images->storeShare($ogImage, $post->og_image_path);
            }

            $post->save();
            $post->tags()->sync($this->tagIds($data['tags'] ?? []));

            return $post;
        });
    }

    /**
     * @param  list<string>  $names
     * @return list<int>
     */
    private function tagIds(array $names): array
    {
        return collect($names)->filter(fn (string $name) => Str::slug($name) !== '')->map(function (string $name) {
            $slug = Str::slug($name);

            return BlogTag::query()->firstOrCreate(['slug' => $slug], ['name' => $name])->id;
        })->unique()->values()->all();
    }

    private function cleanHtml(?string $html): ?string
    {
        if ($html === null || trim(strip_tags($html, '<img>')) === '') {
            return null;
        }

        return Purifier::clean($html, 'editor');
    }
}
