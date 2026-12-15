<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Http\Controllers;

use App\Core\Settings\SettingsRepository;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Traductions anglaises ajoutées ou corrigées par l'équipe. */
class TranslationController extends Controller
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function index(): Response
    {
        $rows = collect($this->settings->get('translations_en') ?? [])->map(fn (string $en, string $fr) => ['fr' => $fr, 'en' => $en])->values();

        return Inertia::render('Admin/Translations', ['rows' => $rows]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['present', 'array', 'max:2000'],
            'rows.*.fr' => ['nullable', 'string', 'max:2000'],
            'rows.*.en' => ['nullable', 'string', 'max:2000'],
        ], [], ['rows' => 'traductions']);

        // Même normalisation des espaces que dans le navigateur ; une ligne incomplète est ignorée.
        $map = [];
        foreach ($data['rows'] as $row) {
            $fr = trim((string) preg_replace('/\s+/u', ' ', (string) ($row['fr'] ?? '')));
            $en = trim((string) ($row['en'] ?? ''));
            if ($fr !== '' && $en !== '') {
                $map[$fr] = $en;
            }
        }
        $this->settings->set('translations_en', $map, 'i18n');

        return back()->with('success', 'Traductions enregistrées.');
    }
}
