<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Site\Http\Requests\Admin\PageRequest;
use App\Modules\Site\Models\Page;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Pages légales et pages de contenu simples (CNT-02, en attendant le constructeur de pages). */
class PageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Site/Pages/Index', [
            'pages' => Page::query()->orderBy('title')->get()->map(fn (Page $p) => [
                'id' => $p->ulid,
                'title' => $p->title,
                'slug' => $p->slug,
                'needs_legal_review' => $p->needs_legal_review,
                'updated_at' => $p->updated_at?->toIso8601String(),
                'public_url' => isset(Page::LEGAL[$p->slug]) ? route(Page::LEGAL[$p->slug]) : null,
                'locked' => isset(Page::LEGAL[$p->slug]),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Site/Pages/Form', ['page' => null]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $page = Page::query()->create($request->validated());

        return redirect()->route('admin.pages.legal.edit', $page)->with('success', 'Page enregistrée.');
    }

    public function edit(Page $page): Response
    {
        return Inertia::render('Admin/Site/Pages/Form', [
            'page' => [
                'id' => $page->ulid,
                'title' => $page->title,
                'slug' => $page->slug,
                'summary' => $page->summary,
                'body' => $page->body,
                'needs_legal_review' => $page->needs_legal_review,
                'public_url' => isset(Page::LEGAL[$page->slug]) ? route(Page::LEGAL[$page->slug]) : null,
            ],
        ]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $page->update($request->validated());

        return back()->with('success', 'Page mise à jour.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        if (isset(Page::LEGAL[$page->slug])) {
            return back()->with('error', 'Cette page légale est liée au pied de page : elle peut être modifiée mais pas supprimée.');
        }
        $page->delete();

        return redirect()->route('admin.pages.legal.index')->with('success', 'Page placée dans la corbeille.');
    }
}
