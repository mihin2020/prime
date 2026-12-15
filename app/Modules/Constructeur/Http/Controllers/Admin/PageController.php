<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Admin;

use App\Core\Contracts\PublicFeeds;
use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Enums\PageStatus;
use App\Modules\Constructeur\Http\Requests\PageRequest;
use App\Modules\Constructeur\Models\Form;
use App\Modules\Constructeur\Models\Page;
use App\Modules\Constructeur\Models\PageVersion;
use App\Modules\Constructeur\Models\Template;
use App\Modules\Constructeur\Support\BlockCatalog;
use App\Modules\Constructeur\Support\PageData;
use App\Modules\Constructeur\Support\PageManager;
use App\Modules\Constructeur\Support\SystemPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function __construct(private readonly PageManager $manager) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Constructeur/Pages/Index', [
            'system' => $this->systemPages(),
            'pages' => Page::query()->free()->orderByDesc('updated_at')->get()->map(fn (Page $p) => [
                'id' => $p->ulid, 'title' => $p->title, 'slug' => $p->slug,
                'status' => $p->status->value, 'status_label' => $p->status->label(),
                'publish_at' => $p->publish_at?->toIso8601String(),
                'updated_at' => $p->updated_at?->toIso8601String(),
                'has_draft' => $p->draft_blocks !== null && $p->draft_blocks !== $p->blocks,
                'public_url' => $p->isPublic() ? route('builder.page', $p->slug) : null,
            ]),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function systemPages(): array
    {
        $saved = Page::query()->whereNotNull('system_key')->get()->keyBy('system_key');

        return collect(SystemPages::all())->map(function (array $def, string $key) use ($saved) {
            $p = $saved->get($key);

            return [
                'key' => $key, 'label' => $def['label'], 'group' => $def['group'], 'url' => $def['url'],
                'id' => $p?->ulid, 'live' => $p?->isPublic() ?? false,
                'has_draft' => $p !== null && $p->draft_blocks !== null && $p->draft_blocks !== $p->blocks,
                'updated_at' => $p?->updated_at?->toIso8601String(),
            ];
        })->values()->all();
    }

    /** Ouvre une page existante du site dans l'éditeur (la fiche de travail est créée à la première ouverture). */
    public function system(Request $request, string $key): RedirectResponse
    {
        $def = SystemPages::all()[$key] ?? abort(404);
        if ($def['url'] === null) {
            return back()->with('error', 'Publiez d’abord une fiche de ce type : elle sert d’aperçu dans l’éditeur.');
        }
        $page = Page::query()->firstOrCreate(['system_key' => $key], [
            'title' => $def['label'], 'slug' => 'site-'.Str::slug(str_replace('.', '-', $key)), 'status' => PageStatus::Draft,
            'blocks' => [], 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.builder.pages.edit', $page);
    }

    public function duplicate(Request $request, Page $page): RedirectResponse
    {
        abort_if($page->system_key !== null, 404);
        $copy = Page::query()->create([
            'title' => Str::limit($page->title, 150, '').' (copie)', 'slug' => $this->freeSlug($page->slug.'-copie'), 'status' => PageStatus::Draft,
            'blocks' => $page->workingBlocks(), 'seo_title' => $page->seo_title, 'seo_description' => $page->seo_description, 'seo_image' => $page->seo_image,
            'created_by' => $request->user()->id, 'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.builder.pages.edit', $copy);
    }

    private function freeSlug(string $base): string
    {
        $slug = $base;
        for ($i = 2; Page::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:160']], [], ['title' => 'titre']);
        $page = Page::query()->create([
            'title' => $data['title'], 'slug' => $this->freeSlug(Str::slug($data['title']) ?: 'page'), 'status' => PageStatus::Draft, 'blocks' => [],
            'created_by' => $request->user()->id, 'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.builder.pages.edit', $page);
    }

    public function edit(Request $request, Page $page, PublicFeeds $feeds): Response
    {
        $user = $request->user();
        $system = $page->system_key !== null ? (SystemPages::all()[$page->system_key] ?? abort(404)) : null;
        $region = $system ? SystemPages::region($page->system_key) : 'body';
        $canvas = $system
            ? $system['url'].'?constructeur='.$region
            : URL::temporarySignedRoute('builder.preview', now()->addDay(), ['page' => $page->ulid, 'constructeur' => 'body']);

        return Inertia::render('Admin/Constructeur/Pages/Edit', [
            'page' => [
                'id' => $page->ulid, 'title' => $page->title, 'slug' => $page->slug,
                'status' => $page->status->value, 'status_label' => $page->status->label(),
                'seo_title' => $page->seo_title, 'seo_description' => $page->seo_description, 'seo_image' => $page->seo_image,
                'publish_at' => $page->publish_at?->toIso8601String(), 'updated_at' => $page->updated_at?->toIso8601String(),
                'has_unpublished' => $page->status !== PageStatus::Draft && $page->draft_blocks !== null && $page->draft_blocks !== $page->blocks,
                'public_url' => $system ? $system['url'] : ($page->isPublic() ? route('builder.page', $page->slug) : null),
                'system' => $page->system_key, 'region' => $region,
            ],
            'canvasUrl' => $canvas,
            'templates' => Template::query()->latest()->get()->map(fn (Template $t) => ['id' => $t->ulid, 'name' => $t->name, 'blocks' => $t->blocks]),
            'blocks' => $page->workingBlocks(),
            'versions' => $page->versions()->with('user:id,name')->limit(PageManager::KEEP_VERSIONS)->get()->map(fn (PageVersion $v) => [
                'number' => $v->number, 'note' => $v->note, 'title' => $v->title, 'author' => $v->user?->name,
                'created_at' => $v->created_at?->toIso8601String(),
                'preview_url' => $system ? $system['url'].'?apercu='.$page->ulid.'-'.$v->number : URL::temporarySignedRoute('builder.preview', now()->addHours(2), ['page' => $page->ulid, 'version' => $v->number]),
            ]),
            'previewUrl' => $system ? $system['url'].'?apercu=brouillon' : URL::temporarySignedRoute('builder.preview', now()->addDay(), ['page' => $page->ulid]),
            'forms' => Form::query()->where('is_active', true)->orderBy('name')->get()->map(fn (Form $f) => PageData::present($f)),
            'feeds' => collect(BlockCatalog::FEEDS)->map(fn (string $key) => $feeds->get($key, 12)),
            'canHtml' => $user->hasRole('super-admin'),
            'canPublish' => $user->can('builder.page.publish'),
            'canManage' => $user->can('builder.page.manage'),
        ]);
    }

    /** Enregistrement manuel (avec version) ou automatique (`autosave`, copie de travail seulement). */
    public function update(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()->can('builder.page.manage'), 403);
        $autosave = $request->boolean('autosave');
        $blocks = $this->manager->sanitize($page, $request->input('blocks', []), $request->user());

        if ($autosave) {
            $this->manager->autosave($page, $blocks, $request->user());

            return back();
        }

        $meta = app(PageRequest::class)->validated();
        if ($page->system_key !== null) {
            unset($meta['title'], $meta['slug']);
        }
        $this->manager->save($page, $meta, $blocks, $request->user());

        return back()->with('success', 'Page enregistrée.');
    }

    public function publish(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate(['publish_at' => ['nullable', 'date']], [], ['publish_at' => 'date de publication']);
        $at = ! empty($data['publish_at']) ? Carbon::parse($data['publish_at'], 'Africa/Ouagadougou') : null;
        $this->manager->publish($page, $request->user(), $at);

        return back()->with('success', $at && $at->isFuture() ? 'Publication programmée.' : 'Page publiée.');
    }

    public function unpublish(Request $request, Page $page): RedirectResponse
    {
        $this->manager->unpublish($page, $request->user());

        return back()->with('success', $page->system_key ? 'L’affichage d’origine est de nouveau en ligne. Vos modifications restent en brouillon.' : 'Page dépubliée (repassée en brouillon).');
    }

    public function restore(Request $request, Page $page, int $number): RedirectResponse
    {
        $version = PageVersion::query()->where('builder_page_id', $page->id)->where('number', $number)->firstOrFail();
        $this->manager->restore($page, $version, $request->user());

        return back()->with('success', 'Version '.$number.' restaurée dans le brouillon. Publiez pour la mettre en ligne.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()->route('admin.builder.pages.index')->with('success', $page->system_key ? 'La page est revenue à son affichage d’origine.' : 'Page supprimée.');
    }
}
