<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Slide;
use App\Services\CatalogService;
use App\Services\HomeContentService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(HomeContentService $home, CatalogService $catalog): Response
    {
        $content = $home->forSite();

        return Inertia::render('Site/Home', [
            'content' => $content,
            'slides' => Slide::forHome(),
            'products' => $content['products']['enabled'] ? $catalog->featured((int) $content['products']['limit']) : [],
            'posts' => $content['blog']['enabled']
                ? BlogPost::query()->published()->with('category')->latestFirst()->limit((int) $content['blog']['limit'])->get()->map->toCard()
                : [],
        ]);
    }
}
