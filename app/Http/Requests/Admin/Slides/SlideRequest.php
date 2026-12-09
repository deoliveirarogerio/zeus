<?php

namespace App\Http\Requests\Admin\Slides;

use App\Models\Slide;
use Illuminate\Foundation\Http\FormRequest;

class SlideRequest extends FormRequest
{
    public function authorize(): bool
    {
        $slide = $this->route('slide');

        return $slide
            ? $this->user()->can('update', $slide)
            : $this->user()->can('create', Slide::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'button_url' => trim((string) $this->input('button_url')) ?: null,
            'starts_at' => $this->input('starts_at') ?: null,
            'ends_at' => $this->input('ends_at') ?: null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $slide = $this->route('slide');
        $image = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'];

        return [
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'button_label' => ['nullable', 'required_with:button_url', 'string', 'max:60'],
            // Caminho do próprio site (/produtos) ou endereço completo (https://…).
            'button_url' => ['nullable', 'required_with:button_label', 'string', 'max:500', 'regex:#^(/(?!/)\S*|https?://\S+)$#i'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'image' => [$slide?->image_path ? 'nullable' : 'required', ...$image, 'dimensions:min_width=1200'],
            'image_mobile' => ['nullable', ...$image],
            'remove_image_mobile' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'button_url.regex' => 'Informe um caminho do site começando com / (ex.: /produtos) ou um endereço completo começando com https://.',
            'image.dimensions' => 'A imagem precisa ter pelo menos 1200 px de largura (ideal: 1920×720).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'eyebrow' => 'chamada',
            'title' => 'título',
            'subtitle' => 'subtítulo',
            'button_label' => 'texto do botão',
            'button_url' => 'link do botão',
            'starts_at' => 'início da exibição',
            'ends_at' => 'fim da exibição',
            'image' => 'imagem',
            'image_mobile' => 'imagem para celular',
        ];
    }
}
