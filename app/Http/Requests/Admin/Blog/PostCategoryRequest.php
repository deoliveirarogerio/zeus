<?php

namespace App\Http\Requests\Admin\Blog;

use App\Models\BlogCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('blog_category');

        return $category
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', BlogCategory::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = Str::slug((string) $this->input('slug'));

        if ($slug === '' && $this->route('blog_category')) {
            $slug = Str::slug((string) $this->input('name'));
        }

        $this->merge(['slug' => $slug !== '' ? $slug : null]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $category = $this->route('blog_category');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', Rule::unique('blog_categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'active' => ['boolean'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'slug' => 'endereço (slug)',
            'seo_title' => 'título para buscadores',
            'seo_description' => 'descrição para buscadores',
        ];
    }
}
