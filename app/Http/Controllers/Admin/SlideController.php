<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Slides\SlideRequest;
use App\Models\Slide;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Slides do HeroSlider da home (seção 6): cadastro, período de exibição e ordem.
 */
class SlideController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Slide::class);

        $slides = Slide::query()->ordered()->get()->map(fn (Slide $slide) => [
            'id' => $slide->id,
            'title' => $slide->title,
            'eyebrow' => $slide->eyebrow,
            'thumb' => $slide->imageUrl(768),
            'status' => $slide->status(),
            'starts_at' => $slide->starts_at?->format('d/m/Y H:i'),
            'ends_at' => $slide->ends_at?->format('d/m/Y H:i'),
        ]);

        return Inertia::render('Admin/Slides/Index', ['slides' => $slides]);
    }

    public function create(): Response
    {
        $this->authorize('create', Slide::class);

        return Inertia::render('Admin/Slides/Form', ['slide' => null]);
    }

    public function store(SlideRequest $request, ImageService $images): RedirectResponse
    {
        $slide = new Slide($this->attributes($request));
        $slide->position = $request->filled('position')
            ? (int) $request->validated('position')
            : (int) Slide::query()->max('position') + 1;
        $slide->image_path = $images->store($request->file('image'), 'slides', Slide::WIDTHS);

        if ($request->hasFile('image_mobile')) {
            $slide->image_mobile_path = $images->store($request->file('image_mobile'), 'slides', Slide::MOBILE_WIDTHS);
        }

        $slide->updated_by = $request->user()->id;
        $slide->save();

        return to_route('admin.slides.index')->with('success', 'Slide criado.');
    }

    public function edit(Slide $slide): Response
    {
        $this->authorize('update', $slide);

        return Inertia::render('Admin/Slides/Form', [
            'slide' => [
                ...$slide->only(['id', 'eyebrow', 'title', 'subtitle', 'button_label', 'button_url', 'position', 'active']),
                'starts_at' => $slide->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $slide->ends_at?->format('Y-m-d\TH:i'),
                'image' => $slide->image_path ? $slide->imageUrl(768) : null,
                'image_mobile' => $slide->mobileImageUrl(480),
            ],
        ]);
    }

    public function update(SlideRequest $request, Slide $slide, ImageService $images): RedirectResponse
    {
        $slide->fill($this->attributes($request));
        $slide->position = (int) ($request->validated('position') ?? $slide->position);

        if ($request->hasFile('image')) {
            $images->delete($slide->image_path, Slide::WIDTHS);
            $slide->image_path = $images->store($request->file('image'), 'slides', Slide::WIDTHS);
        }

        if ($request->boolean('remove_image_mobile') || $request->hasFile('image_mobile')) {
            $images->delete($slide->image_mobile_path, Slide::MOBILE_WIDTHS);
            $slide->image_mobile_path = null;
        }

        if ($request->hasFile('image_mobile')) {
            $slide->image_mobile_path = $images->store($request->file('image_mobile'), 'slides', Slide::MOBILE_WIDTHS);
        }

        $slide->updated_by = $request->user()->id;
        $slide->save();

        return to_route('admin.slides.index')->with('success', 'Slide atualizado.');
    }

    public function destroy(Slide $slide): RedirectResponse
    {
        $this->authorize('delete', $slide);

        $slide->delete();

        return back()->with('success', 'Slide excluído.');
    }

    /**
     * Grava a nova ordem (lista de ids na ordem desejada).
     */
    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('update', Slide::class);

        $ids = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer', 'distinct', Rule::exists('slides', 'id')],
        ])['ids'];

        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $index => $id) {
                Slide::query()->whereKey($id)->update(['position' => $index + 1]);
            }
        });

        Slide::flushHomeCache();

        return back()->with('success', 'Ordem dos slides salva.');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SlideRequest $request): array
    {
        return $request->safe()->except(['image', 'image_mobile', 'remove_image_mobile', 'position']);
    }
}
