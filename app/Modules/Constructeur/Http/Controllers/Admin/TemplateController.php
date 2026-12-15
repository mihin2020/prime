<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Models\Template;
use App\Modules\Constructeur\Support\BlockSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Modèles enregistrés depuis l'éditeur (appels JSON). */
class TemplateController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']], [], ['name' => 'nom']);
        $blocks = (new BlockSanitizer($request->user()->hasRole('super-admin')))->clean($request->input('blocks', []));
        if ($blocks === [] || collect($blocks)->contains('type', 'page_part')) {
            throw ValidationException::withMessages(['blocks' => 'Une section d’origine ne peut pas devenir un modèle : elle dépend de sa page.']);
        }
        $template = Template::query()->create(['name' => $data['name'], 'blocks' => $blocks, 'user_id' => $request->user()->id]);

        return response()->json(['id' => $template->ulid, 'name' => $template->name, 'blocks' => $template->blocks], 201);
    }

    public function destroy(Template $template): JsonResponse
    {
        $template->delete();

        return response()->json(['ok' => true]);
    }
}
