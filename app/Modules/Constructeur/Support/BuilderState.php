<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Support;

use App\Modules\Constructeur\Models\Page;
use App\Modules\Constructeur\Models\PageVersion;
use Illuminate\Http\Request;

/**
 * Personnalisations à appliquer à la page publique affichée (prop Inertia `builder`) :
 * contenu, en-tête et pied de page publiés, ou copie de travail dans l'éditeur et en aperçu.
 */
class BuilderState
{
    public function __construct(private readonly PageData $data) {}

    /** Zone en cours d'édition (`?constructeur=body|header|footer`), réservée au personnel autorisé. */
    public static function editing(Request $request): ?string
    {
        $region = $request->query('constructeur');

        return in_array($region, ['body', ...SystemPages::REGIONS], true) && $request->user()?->can('builder.page.view') ? $region : null;
    }

    /** @return array<string, mixed>|null */
    public function for(Request $request): ?array
    {
        if ($request->is('admin', 'admin/*')) {
            return null;
        }
        $editing = self::editing($request);
        $preview = $request->query('apercu');
        $preview = is_string($preview) && $preview !== '' && $request->user()?->can('builder.page.view') ? $preview : null;

        $key = SystemPages::keyFor($request);
        $pages = Page::query()->whereIn('system_key', array_filter([$key, ...SystemPages::REGIONS]))->get()->keyBy('system_key');

        $regions = [];
        foreach (['body' => $key, 'header' => 'header', 'footer' => 'footer'] as $region => $k) {
            $page = $k !== null ? $pages->get($k) : null;
            $regions[$region] = $page ? $this->region($page, $editing === $region, $preview) : null;
        }

        return ['editing' => $editing, ...$regions];
    }

    /** @return array<string, mixed>|null */
    private function region(Page $page, bool $editing, ?string $preview): ?array
    {
        if ($editing || $preview === 'brouillon') {
            $blocks = $page->workingBlocks();
        } elseif ($preview !== null && preg_match('/^([0-9a-z]{26})-(\d+)$/i', $preview, $m) && $page->ulid === $m[1]) {
            $blocks = PageVersion::query()->where('builder_page_id', $page->id)->where('number', (int) $m[2])->firstOrFail()->blocks;
        } elseif ($page->isPublic()) {
            $blocks = $page->blocks;
        } else {
            return null;
        }
        if ($blocks === [] && ! $editing) {
            return null;
        }

        return [
            'blocks' => $blocks,
            ...$this->data->forBlocks($blocks),
            'seo' => array_filter(['title' => $page->seo_title, 'description' => $page->seo_description, 'image' => $page->seo_image]),
        ];
    }
}
