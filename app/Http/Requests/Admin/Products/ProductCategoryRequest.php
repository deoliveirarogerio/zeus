<?php

namespace App\Http\Requests\Admin\Products;

use App\Models\ProductCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Categorias em 2 níveis: a categoria-mãe precisa ser uma categoria principal,
 * e uma categoria com subcategorias não pode virar subcategoria.
 */
class ProductCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('product_category');

        return $category
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', ProductCategory::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = Str::slug((string) $this->input('slug'));

        if ($slug === '' && $this->route('product_category')) {
            $slug = Str::slug((string) $this->input('name'));
        }

        $this->merge([
            'slug' => $slug !== '' ? $slug : null,
            'parent_id' => $this->input('parent_id') ?: null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ProductCategory|null $category */
        $category = $this->route('product_category');

        return [
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('product_categories', 'id')->whereNull('parent_id'),
                Rule::notIn(array_filter([$category?->id])),
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', Rule::unique('product_categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'active' => ['boolean'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
            'remove_image' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $category = $this->route('product_category');

                if ($category && $this->input('parent_id') && $category->children()->exists()) {
                    $validator->errors()->add('parent_id', 'Esta categoria tem subcategorias e não pode virar subcategoria.');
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
            'parent_id' => 'categoria-mãe',
            'slug' => 'endereço (slug)',
            'image' => 'imagem',
            'seo_title' => 'título para buscadores',
            'seo_description' => 'descrição para buscadores',
        ];
    }
}
