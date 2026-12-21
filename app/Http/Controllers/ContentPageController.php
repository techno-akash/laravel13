<?php

namespace App\Http\Controllers;

use App\Models\ContentPage;
use App\Services\SeoService;
use Illuminate\Contracts\View\View;

class ContentPageController extends Controller
{
    public function __invoke(ContentPage $page, SeoService $seo): View
    {
        abort_unless($page->is_published, 404);

        return view('content-page', [
            'page' => $page,
            'seo' => [
                'title' => $page->seo_title ?? $page->title,
                'description' => $seo->description($page->seo_description ?? $page->body),
                'canonical' => $seo->route('pages.show', ['page' => $page->slug]),
                'og_type' => 'article',
            ],
        ]);
    }
}
