<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas institucionais. Conteúdo editável pelo painel na Etapa 8 (tabela `pages`).
 */
class PageController extends Controller
{
    public function about(SiteContentService $content): Response
    {
        return Inertia::render('Site/About', [
            'company' => [...$content->company(), 'years' => $content->yearsOfExperience()],
        ]);
    }

    public function services(SiteContentService $content): Response
    {
        return Inertia::render('Site/Services/Index', [
            'services' => $content->services(),
        ]);
    }

    public function service(SiteContentService $content, string $slug): Response
    {
        $service = $content->service($slug) ?? abort(404);

        return Inertia::render('Site/Services/Show', [
            'service' => $service,
            'others' => array_values(array_filter($content->services(), fn (array $s) => $s['slug'] !== $slug)),
        ]);
    }
}
