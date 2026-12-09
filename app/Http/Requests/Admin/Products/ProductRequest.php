<?php

namespace App\Http\Requests\Admin\Products;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Criação e edição de produto (sem campos de preço: catálogo somente para orçamento).
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', Product::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = Str::slug((string) $this->input('slug'));

        // Na edição, slug apagado volta a ser gerado pelo nome; na criação, o model gera um slug único.
        if ($slug === '' && $this->route('product')) {
            $slug = Str::slug((string) $this->input('name'));
        }

        $this->merge([
            'slug' => $slug !== '' ? $slug : null,
            'specs' => collect($this->input('specs', []))
                ->filter(fn ($row) => is_array($row) && (filled($row['name'] ?? null) || filled($row['value'] ?? null)))
                ->values()
                ->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'category_id' => ['required', 'integer', Rule::exists('product_categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', Rule::unique('products', 'slug')->ignore($product?->id)],
            'sku' => ['nullable', 'string', 'max:60'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:100000'],
            'featured' => ['boolean'],
            'active' => ['boolean'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'specs' => ['array', 'max:60'],
            'specs.*.name' => ['required', 'string', 'max:255'],
            'specs.*.value' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'categoria',
            'slug' => 'endereço (slug)',
            'sku' => 'código (SKU)',
            'summary' => 'resumo',
            'description' => 'descrição',
            'seo_title' => 'título para buscadores',
            'seo_description' => 'descrição para buscadores',
            'specs.*.name' => 'nome do item da ficha técnica',
            'specs.*.value' => 'valor do item da ficha técnica',
        ];
    }
}
