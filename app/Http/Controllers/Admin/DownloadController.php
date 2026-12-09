<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DownloadType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Downloads\DownloadRequest;
use App\Models\Download;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DownloadController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Download::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(DownloadType::class)],
        ]);

        $downloads = Download::query()
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', '%'.$term.'%'))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->withCount('products')
            ->ordered()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Download $d) => [
                'id' => $d->id,
                'title' => $d->title,
                'type' => $d->type->label(),
                'active' => $d->active,
                'has_file' => $d->file_path !== null,
                'original_name' => $d->original_name,
                'size' => $d->size,
                'downloads_count' => $d->downloads_count,
                'products_count' => $d->products_count,
            ]);

        return Inertia::render('Admin/Downloads/Index', [
            'downloads' => $downloads,
            'filters' => $filters,
            'types' => DownloadType::options(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Download::class);

        return Inertia::render('Admin/Downloads/Form', $this->formProps(null));
    }

    public function store(DownloadRequest $request): RedirectResponse
    {
        $download = new Download($request->safe()->only(['title', 'description', 'type', 'active']));
        $download->position = (int) ($request->validated('position') ?? 0);
        $download->save();

        $this->saveFile($request, $download);
        $download->products()->sync($request->validated('product_ids') ?? []);

        return to_route('admin.downloads.index')->with('success', 'Download criado.');
    }

    public function edit(Download $download): Response
    {
        $this->authorize('update', $download);

        return Inertia::render('Admin/Downloads/Form', $this->formProps($download));
    }

    public function update(DownloadRequest $request, Download $download): RedirectResponse
    {
        $download->fill($request->safe()->only(['title', 'description', 'type', 'active']));
        $download->position = (int) ($request->validated('position') ?? 0);
        $download->save();

        $this->saveFile($request, $download);
        $download->products()->sync($request->validated('product_ids') ?? []);

        return to_route('admin.downloads.index')->with('success', 'Download atualizado.');
    }

    public function destroy(Download $download): RedirectResponse
    {
        $this->authorize('delete', $download);

        $download->delete();

        return back()->with('success', 'Download excluído.');
    }

    /**
     * Troca ou remove o arquivo. O nome gravado no disco é gerado (o original fica só para o download).
     */
    private function saveFile(DownloadRequest $request, Download $download): void
    {
        $file = $request->file('file');

        if (! $file instanceof UploadedFile && ! $request->boolean('remove_file')) {
            return;
        }

        $download->deleteFile();
        $download->forceFill(['file_path' => null, 'original_name' => null, 'size' => null]);

        if ($file instanceof UploadedFile) {
            $download->forceFill([
                'file_path' => $file->storeAs('downloads', Str::uuid().'.'.$file->guessExtension(), Download::disk()),
                'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                'size' => $file->getSize(),
            ]);
        }

        $download->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(?Download $download): array
    {
        return [
            'download' => $download ? [
                ...$download->only(['id', 'title', 'description', 'position', 'active', 'original_name', 'size', 'downloads_count']),
                'type' => $download->type->value,
                'product_ids' => $download->products()->pluck('products.id')->all(),
            ] : null,
            'types' => DownloadType::options(),
            'products' => Product::query()->ordered()->with('category:id,name')->get(['id', 'name', 'category_id'])
                ->map(fn (Product $p) => ['value' => $p->id, 'label' => $p->name, 'group' => $p->category->name])
                ->all(),
            'maxSizeMb' => DownloadRequest::MAX_KB / 1024,
        ];
    }
}
