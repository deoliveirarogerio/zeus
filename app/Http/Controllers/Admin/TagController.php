<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tags do blog. São criadas no formulário do artigo; aqui dá para renomear e excluir.
 */
class TagController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', BlogTag::class);

        return Inertia::render('Admin/Tags/Index', [
            'tags' => BlogTag::query()->withCount('posts')->orderBy('name')->get()
                ->map(fn (BlogTag $tag) => [...$tag->only(['id', 'name', 'slug', 'posts_count']), 'url' => $tag->url()]),
        ]);
    }

    public function update(Request $request, BlogTag $tag): RedirectResponse
    {
        $this->authorize('update', $tag);

        $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:60',
                function (string $attribute, string $value, \Closure $fail) use ($tag) {
                    $slug = Str::slug($value);
                    if ($slug === '') {
                        $fail('Use letras ou números no nome da tag.');
                    } elseif (BlogTag::query()->where('slug', $slug)->whereKeyNot($tag->id)->exists()) {
                        $fail('Já existe uma tag com esse nome.');
                    }
                },
            ],
        ]);
        $data['slug'] = Str::slug($data['name']);

        $tag->forceFill($data)->save();

        return back()->with('success', 'Tag renomeada.');
    }

    public function destroy(BlogTag $tag): RedirectResponse
    {
        $this->authorize('delete', $tag);

        $tag->delete();

        return back()->with('success', 'Tag excluída (os artigos continuam publicados, só sem essa tag).');
    }
}
