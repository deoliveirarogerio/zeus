<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(SiteContentService $content): Response
    {
        $featured = array_filter($content->products(), fn (array $p) => $p['featured'] ?? false);

        return Inertia::render('Site/Home', [
            'slides' => $content->slides(),
            'features' => $content->features(),
            'about' => [
                ...$content->company(),
                'years' => $content->yearsOfExperience(),
            ],
            'products' => array_map($content->productCard(...), array_slice(array_values($featured), 0, 8)),
            'darkBanner' => $content->darkBanner(),
        ]);
    }
}
