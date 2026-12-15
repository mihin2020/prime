<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Models\Page;
use App\Modules\Constructeur\Models\PageVersion;
use App\Modules\Constructeur\Support\PageData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Rendu public des pages du constructeur : publiées via /p/{slug}, brouillons via un lien d'aperçu signé. */
class PageController extends Controller
{
    public function __construct(private readonly PageData $data) {}

    public function show(string $slug): Response
    {
        $page = Page::query()->free()->public()->where('slug', $slug)->firstOrFail();

        return $this->render($page, $page->blocks, false);
    }

    /** Aperçu du brouillon (ou d'une version) : lien signé à durée limitée. */
    public function preview(Request $request, Page $page): Response
    {
        abort_if($page->system_key !== null, 404);
        $blocks = $page->workingBlocks();
        if ($request->query('version') !== null) {
            $blocks = PageVersion::query()->where('builder_page_id', $page->id)
                ->where('number', (int) $request->query('version'))->firstOrFail()->blocks;
        }

        return $this->render($page, $blocks, true);
    }

    /** @param  array<int, array<string, mixed>>  $blocks */
    private function render(Page $page, array $blocks, bool $preview): Response
    {
        $title = $page->seo_title ?: $page->title;
        $canonical = route('builder.page', $page->slug);
        $image = $page->seo_image ?: null;

        $response = Inertia::render('Public/Constructeur/Page', [
            'page' => ['title' => $page->title, 'seo_title' => $title, 'seo_description' => $page->seo_description, 'seo_image' => $image, 'canonical' => $canonical, 'noindex' => $preview],
            'blocks' => $blocks,
            'preview' => $preview,
            ...$this->data->forBlocks($blocks),
        ]);

        return $response->withViewData(['og' => ['title' => $title, 'description' => $page->seo_description ?? '']]);
    }
}
