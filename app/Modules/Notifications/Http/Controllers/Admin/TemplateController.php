<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers\Admin;

use App\Modules\Notifications\Models\MailLog;
use App\Modules\Notifications\Models\MailTemplate;
use App\Modules\Notifications\Services\DefaultTemplates;
use App\Modules\Notifications\Services\MailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Modèles d'e-mails éditables, aperçu et journal des envois (CDC §12.2). */
class TemplateController
{
    public function index(): Response
    {
        return Inertia::render('Admin/Notifications/Index', [
            'templates' => MailTemplate::query()->orderBy('name')->get()->map(fn (MailTemplate $t): array => [
                'id' => $t->id, 'key' => $t->key, 'name' => $t->name, 'subject' => $t->subject, 'body' => $t->body,
                'active' => $t->active, 'variables' => $t->variables ?? [],
            ]),
            'variables' => DefaultTemplates::VARIABLES,
            'logs' => MailLog::query()->latest('id')->limit(100)->get(['id', 'to', 'template_key', 'subject', 'status', 'created_at'])
                ->map(fn (MailLog $l): array => [...$l->only(['id', 'to', 'template_key', 'subject', 'status']), 'created_at' => $l->created_at?->toIso8601String()]),
        ]);
    }

    public function update(Request $request, MailTemplate $template): RedirectResponse
    {
        $template->update($request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
            'active' => ['required', 'boolean'],
        ]));

        return back()->with('success', 'Modèle enregistré.');
    }

    public function preview(Request $request, MailTemplate $template, MailService $mail): JsonResponse
    {
        $data = $request->validate(['subject' => ['nullable', 'string', 'max:200'], 'body' => ['nullable', 'string', 'max:10000']]);
        $sample = [
            'prenom' => 'Awa', 'nom' => 'Awa Ouédraogo', 'programme' => 'Créer et faire agréer une mutuelle sociale',
            'cohorte' => 'Cohorte janvier 2027', 'seance' => 'Séance 3', 'date' => 'lundi 11 janvier 2027', 'heure' => '19:00',
            'ancienne_date' => 'lundi 4 janvier 2027', 'lien_whatsapp' => '', 'sujet' => 'Accès à mon cours',
        ];
        $clone = $template->replicate()->forceFill(['subject' => $data['subject'] ?? $template->subject, 'body' => $data['body'] ?? $template->body, 'active' => true]);
        $replace = fn (string $text): string => (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn (array $m): string => ($sample + ['site' => config('app.name'), 'lien_espace' => url('/apprenant')])[$m[1]] ?? '', $text);

        return response()->json(['subject' => $replace($clone->subject), 'body' => $replace($clone->body)]);
    }
}
