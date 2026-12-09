<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Slide;
use App\Services\CatalogService;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(SiteContentService $content, CatalogService $catalog): Response
    {
        return Inertia::render('Site/Home', [
            'slides' => Slide::forHome(),
            'features' => $content->features(),
            'about' => [
                ...$content->company(),
                'years' => $content->yearsOfExperience(),
            ],
            'products' => $catalog->featured(8),
            'darkBanner' => $content->darkBanner(),
            'posts' => BlogPost::query()->published()->with('category')->latestFirst()->limit(4)->get()->map->toCard(),
        ]);
    }
}
