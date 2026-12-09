<?php

namespace App\Http\Controllers\Site;

use App\Enums\DownloadType;
use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Área de downloads (seção 10.5): lista filtrável por tipo e produto; arquivos fora de `public`.
 */
class DownloadController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tipo' => ['nullable', Rule::enum(DownloadType::class)],
            'produto' => ['nullable', 'string', 'max:255'],
        ]);

        $downloads = Download::query()->active()
            ->when($filters['tipo'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['produto'] ?? null, fn ($q, $slug) => $q->whereHas('products', fn ($q) => $q->where('slug', $slug)))
            ->ordered()
            ->get()
            ->map->toView();

        // Filtros só com tipos e produtos que têm arquivo publicado.
        $types = Download::query()->active()->distinct()->pluck('type')
            ->map(fn (DownloadType $type) => ['value' => $type->value, 'label' => $type->label()])
            ->sortBy('label')->values();

        $products = Product::query()->visible()->whereHas('downloads', fn ($q) => $q->active())->ordered()
            ->get(['slug', 'name'])->map(fn (Product $p) => ['value' => $p->slug, 'label' => $p->name]);

        return Inertia::render('Site/Downloads', [
            'downloads' => $downloads,
            'filters' => ['tipo' => $filters['tipo'] ?? '', 'produto' => $filters['produto'] ?? ''],
            'types' => $types,
            'products' => $products,
        ]);
    }

    public function show(Download $download): StreamedResponse
    {
        abort_unless($download->active && $download->hasFile(), 404);

        Download::query()->whereKey($download->id)->toBase()->increment('downloads_count');

        return Storage::disk(Download::disk())->download($download->file_path, $download->original_name);
    }
}
