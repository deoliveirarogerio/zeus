<?php

namespace App\Http\Requests\Admin\Products;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Ações em lote na lista de produtos.
 */
class BulkProductRequest extends FormRequest
{
    public const ACTIONS = ['activate', 'deactivate', 'feature', 'unfeature', 'delete'];

    public function authorize(): bool
    {
        return $this->user()->can($this->input('action') === 'delete' ? 'delete' : 'update', Product::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(self::ACTIONS)],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
        ];
    }
}
