<?php

namespace App\Http\Requests\Admin\Products;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Envio de fotos para a galeria: JPG, PNG ou WebP (tipo real conferido), até 5 MB cada.
 */
class ProductImageRequest extends FormRequest
{
    public const MAX_PER_PRODUCT = 20;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $remaining = max(0, self::MAX_PER_PRODUCT - $this->route('product')->images()->count());

        return [
            'images' => ['required', 'array', 'min:1', 'max:'.min(10, max(1, $remaining))],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                if ($this->route('product')->images()->count() >= self::MAX_PER_PRODUCT) {
                    $validator->errors()->add('images', 'Limite de '.self::MAX_PER_PRODUCT.' fotos por produto.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['images' => 'fotos', 'images.*' => 'foto'];
    }
}
