<?php

namespace App\Http\Requests\Admin\Blog;

use App\Enums\PostStatus;
use App\Models\BlogPost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Artigo do blog. Para sair do rascunho é preciso capa com texto alternativo (seção 10.4);
 * agendado exige data futura.
 */
class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $post
            ? $this->user()->can('update', $post)
            : $this->user()->can('create', BlogPost::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = Str::slug((string) $this->input('slug'));

        if ($slug === '' && $this->route('post')) {
            $slug = Str::slug((string) $this->input('title'));
        }

        $this->merge([
            'slug' => $slug !== '' ? $slug : null,
            'published_at' => $this->input('published_at') ?: null,
            'tags' => collect($this->input('tags', []))
                ->map(fn ($tag) => trim(preg_replace('/\s+/', ' ', (string) $tag)))
                ->filter()
                ->unique(fn ($tag) => mb_strtolower($tag))
                ->values()
                ->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var BlogPost|null $post */
        $post = $this->route('post');
        $image = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'];

        return [
            'blog_category_id' => ['required', 'integer', Rule::exists('blog_categories', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', Rule::unique('blog_posts', 'slug')->ignore($post?->id)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:200000'],
            'status' => ['required', Rule::enum(PostStatus::class)],
            'published_at' => ['nullable', 'date', Rule::requiredIf($this->input('status') === PostStatus::Scheduled->value)],
            'cover' => ['nullable', ...$image, 'dimensions:min_width=800'],
            'cover_alt' => ['nullable', 'string', 'max:255'],
            'remove_cover' => ['boolean'],
            'og_image' => ['nullable', ...$image, 'dimensions:min_width=600'],
            'remove_og_image' => ['boolean'],
            'tags' => ['array', 'max:15'],
            'tags.*' => ['string', 'max:60'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->input('status') === PostStatus::Draft->value) {
                    return;
                }

                /** @var BlogPost|null $post */
                $post = $this->route('post');
                $hasCover = $this->hasFile('cover') || ($post?->cover_path && ! $this->boolean('remove_cover'));

                if (! $hasCover) {
                    $validator->errors()->add('cover', 'Para publicar ou agendar, envie a imagem de capa.');
                }

                if (blank($this->input('cover_alt'))) {
                    $validator->errors()->add('cover_alt', 'Descreva a imagem de capa (texto alternativo) para publicar ou agendar.');
                }

                if ($this->input('status') === PostStatus::Scheduled->value && $this->date('published_at')?->isPast()) {
                    $validator->errors()->add('published_at', 'Para agendar, escolha uma data futura. Para publicar agora, use "Publicado".');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'published_at.required' => 'Informe a data e a hora da publicação agendada.',
            'cover.dimensions' => 'A capa precisa ter pelo menos 800 px de largura (ideal: 1200×675).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'blog_category_id' => 'categoria',
            'title' => 'título',
            'slug' => 'endereço (slug)',
            'excerpt' => 'resumo',
            'content' => 'conteúdo',
            'status' => 'situação',
            'published_at' => 'data de publicação',
            'cover' => 'imagem de capa',
            'cover_alt' => 'texto alternativo da capa',
            'og_image' => 'imagem para redes sociais',
            'tags.*' => 'tag',
            'seo_title' => 'título para buscadores',
            'seo_description' => 'descrição para buscadores',
        ];
    }
}
