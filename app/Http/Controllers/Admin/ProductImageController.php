<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Products\ProductImageRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Galeria do produto: envio (convertido para WebP), texto alternativo, ordem e exclusão.
 * A primeira imagem da ordem é a capa.
 */
class ProductImageController extends Controller
{
    public function store(ProductImageRequest $request, Product $product, ImageService $images): RedirectResponse
    {
        $position = (int) $product->images()->max('position');

        foreach ($request->file('images') as $file) {
            $product->images()->create([
                'path' => $images->store($file, "products/{$product->id}"),
                'alt' => null,
                'position' => ++$position,
            ]);
        }

        $product->touch();

        return back()->with('success', 'Fotos enviadas.');
    }

    public function update(Request $request, ProductImage $image): RedirectResponse
    {
        $this->authorize('update', $image->product);

        $image->update($request->validate(['alt' => ['nullable', 'string', 'max:255']]));

        return back()->with('success', 'Texto alternativo salvo.');
    }

    public function reorder(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $ids = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', Rule::exists('product_images', 'id')->where('product_id', $product->id)],
        ])['ids'];

        foreach (array_values($ids) as $index => $id) {
            ProductImage::query()->whereKey($id)->update(['position' => $index + 1]);
        }

        return back()->with('success', 'Ordem das fotos salva.');
    }

    public function destroy(ProductImage $image): RedirectResponse
    {
        $this->authorize('update', $image->product);

        $image->delete();

        return back()->with('success', 'Foto excluída.');
    }
}
