<?php

namespace App\Http\Requests\Admin\Home;

use App\Enums\AdminModule;
use App\Services\HomeContentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateHomeContentRequest extends FormRequest
{
    /** Caminho do site (/produtos) ou endereço http(s) completo, como nos slides. */
    private const LINK = 'regex:#^(/(?!/)\S*|https?://\S+)$#i';

    /** Campo de imagem no formulário => campo em HomeContentService::IMAGES. */
    public const UPLOADS = [
        'about_image' => 'about.image',
        'banner_background' => 'banner.background',
        'banner_thumb1' => 'banner.thumb1',
        'banner_thumb2' => 'banner.thumb2',
    ];

    public function authorize(): bool
    {
        return $this->user()->can(AdminModule::Pages->gate());
    }

    /**
     * Tira parágrafos vazios do texto "Sobre".
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'about' => [
                ...(array) $this->input('about', []),
                'paragraphs' => array_values(array_filter(array_map('trim', (array) $this->input('about.paragraphs', [])), 'filled')),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        $link = ['nullable', 'string', 'max:500', self::LINK];

        return [
            'seo.title' => ['required', 'string', 'max:70'],
            'seo.description' => ['nullable', 'string', 'max:160'],

            'features.enabled' => ['boolean'],
            'features.eyebrow' => ['nullable', 'string', 'max:120'],
            'features.title' => ['required', 'string', 'max:120'],
            'features.items' => ['required', 'array', 'size:4'],
            'features.items.*.icon' => ['required', Rule::in(array_keys(HomeContentService::ICONS))],
            'features.items.*.title' => ['required', 'string', 'max:60'],
            'features.items.*.text' => ['required', 'string', 'max:200'],

            'about.enabled' => ['boolean'],
            'about.title' => ['required', 'string', 'max:120'],
            'about.paragraphs' => ['required', 'array', 'min:1', 'max:3'],
            'about.paragraphs.*' => ['string', 'max:700'],
            'about.founded_year' => ['required', 'integer', 'min:1900', 'max:'.now()->year],
            'about.counter_value' => ['nullable', 'string', 'max:20'],
            'about.counter_label' => ['nullable', 'required_with:about.counter_value', 'string', 'max:60'],
            'about.button_label' => ['nullable', 'required_with:about.button_url', 'string', 'max:40'],
            'about.button_url' => [...$link, 'required_with:about.button_label'],
            'about.image_alt' => ['nullable', 'string', 'max:255'],
            'about_image' => [...$image, 'dimensions:min_width=800'],
            'remove_about_image' => ['boolean'],

            'cta.enabled' => ['boolean'],
            'cta.text' => ['required', 'string', 'max:120'],
            'cta.button_label' => ['required', 'string', 'max:40'],
            'cta.button_url' => ['required', ...array_slice($link, 1)],

            'products.enabled' => ['boolean'],
            'products.eyebrow' => ['nullable', 'string', 'max:60'],
            'products.title' => ['required', 'string', 'max:120'],
            'products.limit' => ['required', 'integer', Rule::in([4, 8])],

            'banner.enabled' => ['boolean'],
            'banner.eyebrow' => ['nullable', 'string', 'max:60'],
            'banner.title' => ['required', 'string', 'max:120'],
            'banner.text' => ['nullable', 'string', 'max:400'],
            'banner.button_label' => ['nullable', 'required_with:banner.button_url', 'string', 'max:40'],
            'banner.button_url' => [...$link, 'required_with:banner.button_label'],
            'banner.thumb1_alt' => ['nullable', 'string', 'max:255'],
            'banner.thumb2_alt' => ['nullable', 'string', 'max:255'],
            'banner_background' => [...$image, 'dimensions:min_width=1280'],
            'banner_thumb1' => [...$image, 'dimensions:min_width=320'],
            'banner_thumb2' => [...$image, 'dimensions:min_width=320'],
            'remove_banner_background' => ['boolean'],
            'remove_banner_thumb1' => ['boolean'],
            'remove_banner_thumb2' => ['boolean'],

            'blog.enabled' => ['boolean'],
            'blog.eyebrow' => ['nullable', 'string', 'max:60'],
            'blog.title' => ['required', 'string', 'max:120'],
            'blog.limit' => ['required', 'integer', Rule::in([4, 8])],
        ];
    }

    /**
     * Imagem nova sem texto alternativo: pede a descrição (a do fundo do banner é decorativa).
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach (['about_image' => 'about.image_alt', 'banner_thumb1' => 'banner.thumb1_alt', 'banner_thumb2' => 'banner.thumb2_alt'] as $file => $alt) {
                    if ($this->hasFile($file) && blank($this->input($alt))) {
                        $validator->errors()->add($alt, 'Descreva a imagem nova para quem usa leitor de tela.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'seo.title' => 'título da página',
            'seo.description' => 'descrição da página',
            'features.title' => 'título',
            'features.items.*.title' => 'título do card',
            'features.items.*.text' => 'texto do card',
            'features.items.*.icon' => 'ícone',
            'about.title' => 'título',
            'about.paragraphs' => 'texto',
            'about.paragraphs.*' => 'parágrafo',
            'about.founded_year' => 'ano de fundação',
            'about.counter_value' => 'número de destaque',
            'about.counter_label' => 'legenda do número',
            'about.button_label' => 'texto do botão',
            'about.button_url' => 'link do botão',
            'about_image' => 'foto',
            'cta.text' => 'frase',
            'cta.button_label' => 'texto do botão',
            'cta.button_url' => 'link do botão',
            'products.title' => 'título',
            'products.limit' => 'quantidade',
            'banner.title' => 'título',
            'banner.text' => 'texto',
            'banner.button_label' => 'texto do botão',
            'banner.button_url' => 'link do botão',
            'banner_background' => 'imagem de fundo',
            'banner_thumb1' => 'miniatura 1',
            'banner_thumb2' => 'miniatura 2',
            'blog.title' => 'título',
            'blog.limit' => 'quantidade',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'regex' => 'Use um caminho do site (ex.: /produtos) ou um endereço completo com https://.',
            'features.items.size' => 'A faixa tem exatamente 4 cards.',
        ];
    }

    /**
     * Textos validados, sem os campos de imagem.
     *
     * @return array<string, array<string, mixed>>
     */
    public function sections(): array
    {
        // O formulário envia "1"/"0" e números como texto; grava com o tipo certo.
        return collect($this->validated())
            ->only(array_keys(HomeContentService::defaults()))
            ->map(function (array $section) {
                foreach (['enabled' => 'bool', 'limit' => 'int', 'founded_year' => 'int'] as $key => $type) {
                    if (array_key_exists($key, $section)) {
                        settype($section[$key], $type);
                    }
                }

                return $section;
            })
            ->all();
    }

    /**
     * @return array<string, UploadedFile|null>
     */
    public function uploads(): array
    {
        return collect(self::UPLOADS)->mapWithKeys(fn (string $field, string $input) => [$field => $this->file($input)])->all();
    }

    /**
     * @return list<string>
     */
    public function removals(): array
    {
        return collect(self::UPLOADS)->filter(fn (string $field, string $input) => $this->boolean("remove_{$input}"))->values()->all();
    }
}
