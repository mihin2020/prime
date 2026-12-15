<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Models\Menu;
use App\Modules\Constructeur\Models\Page;
use App\Modules\Constructeur\Support\BlockSanitizer;
use App\Modules\Constructeur\Support\MenuStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Menus du site sur 2 niveaux (CMS-01). */
class MenuController extends Controller
{
    public function index(): Response
    {
        $menus = [];
        foreach (Menu::LOCATIONS as $location => $label) {
            $menus[] = ['location' => $location, 'label' => $label, 'items' => MenuStore::all()[$location] ?? []];
        }

        return Inertia::render('Admin/Constructeur/Menus/Index', [
            'menus' => $menus,
            'pages' => Page::query()->public()->orderBy('title')->get(['title', 'slug'])->map(fn (Page $p) => ['title' => $p->title, 'url' => route('builder.page', $p->slug, false)]),
        ]);
    }

    public function update(Request $request, string $location): RedirectResponse
    {
        abort_unless(isset(Menu::LOCATIONS[$location]), 404);
        $request->validate([
            'items' => ['present', 'array', 'max:12'],
            'items.*.label' => ['required', 'string', 'max:60'],
            'items.*.url' => ['required', 'string', 'max:500'],
            'items.*.children' => ['nullable', 'array', 'max:10'],
            'items.*.children.*.label' => ['required', 'string', 'max:60'],
            'items.*.children.*.url' => ['required', 'string', 'max:500'],
        ], [], ['items.*.label' => 'libellé', 'items.*.url' => 'lien', 'items.*.children.*.label' => 'libellé', 'items.*.children.*.url' => 'lien']);

        $clean = fn (array $i) => [
            'label' => trim(strip_tags($i['label'])), 'url' => BlockSanitizer::safeUrl($i['url']),
            'external' => (bool) preg_match('~^https?://~i', $i['url']),
        ];
        $items = [];
        foreach ($request->input('items') as $n => $item) {
            $row = $clean($item);
            if ($row['url'] === '') {
                throw ValidationException::withMessages(["items.$n.url" => 'Lien invalide : utilisez http(s)://, mailto:, tel: ou un chemin commençant par /.']);
            }
            $row['children'] = [];
            foreach ($item['children'] ?? [] as $m => $child) {
                $c = $clean($child);
                if ($c['url'] === '') {
                    throw ValidationException::withMessages(["items.$n.children.$m.url" => 'Lien invalide.']);
                }
                $row['children'][] = $c;
            }
            $items[] = $row;
        }

        Menu::query()->updateOrCreate(['location' => $location], ['items' => $items]);
        MenuStore::forget();

        return back()->with('success', 'Menu enregistré.');
    }
}
