<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminModule;
use App\Http\Controllers\Controller;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Imagens inseridas no texto pelo editor (TipTap). Convertidas para WebP; devolve a URL de 1200 px.
 */
class UploadController extends Controller
{
    public const WIDTHS = [800, 1200];

    public function store(Request $request, ImageService $images): JsonResponse
    {
        abort_unless(
            $request->user()->canAccessModule(AdminModule::Blog) || $request->user()->canAccessModule(AdminModule::Products),
            403,
        );

        $request->validate(
            ['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000']],
            [],
            ['image' => 'imagem'],
        );

        $base = $images->store($request->file('image'), 'editor/'.now()->format('Y/m'), self::WIDTHS);

        return response()->json(['url' => $images->url($base, 1200)], 201);
    }
}
