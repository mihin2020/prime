<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Site\Models\Page;
use App\Modules\Site\Support\SiteContent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function about(SiteContent $content): Response
    {
        return Inertia::render('Public/About', ['figures' => $content->figures()]);
    }

    /** Pages légales : le slug est fixé par la route (mentions-legales, confidentialite, cgv, cookies). */
    public function legal(Request $request): Response
    {
        $slug = (string) $request->route()?->defaults['slug'];
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        return Inertia::render('Public/Legal', [
            'page' => [
                'slug' => $page->slug,
                'title' => $page->title,
                'summary' => $page->summary,
                'body' => $page->body,
                'needs_legal_review' => $page->needs_legal_review,
                'updated_at' => $page->updated_at?->toIso8601String(),
            ],
            'isCookies' => $slug === 'cookies',
        ]);
    }
}
