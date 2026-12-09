<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

class DownloadController extends Controller
{
    public function index(SiteContentService $content): Response
    {
        return Inertia::render('Site/Downloads', [
            'downloads' => $content->downloads(),
        ]);
    }
}
