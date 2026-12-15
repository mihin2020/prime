<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Http\Requests\FormDefinitionRequest;
use App\Modules\Constructeur\Models\Form;
use App\Modules\Constructeur\Models\FormSubmission;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Constructeur/Forms/Index', [
            'forms' => Form::query()->withCount('submissions')->orderBy('name')->get()->map(fn (Form $f) => [
                'id' => $f->ulid, 'name' => $f->name, 'fields' => count($f->fields), 'submissions' => $f->submissions_count,
                'is_active' => $f->is_active, 'notify_email' => $f->notify_email,
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Constructeur/Forms/Edit', ['form' => null]);
    }

    public function store(FormDefinitionRequest $request): RedirectResponse
    {
        $form = Form::query()->create($request->definition());

        return redirect()->route('admin.builder.forms.edit', $form)->with('success', 'Formulaire créé.');
    }

    public function edit(Form $form): Response
    {
        return Inertia::render('Admin/Constructeur/Forms/Edit', ['form' => [
            'id' => $form->ulid, 'name' => $form->name, 'fields' => $form->fields, 'notify_email' => $form->notify_email,
            'submit_label' => $form->submit_label, 'success_message' => $form->success_message, 'is_active' => $form->is_active,
        ]]);
    }

    public function update(FormDefinitionRequest $request, Form $form): RedirectResponse
    {
        $def = $request->definition();
        // Conserve la clé des champs inchangés (même position et même libellé) pour garder la cohérence des exports.
        foreach ($def['fields'] as $i => $f) {
            $old = $form->fields[$i] ?? null;
            if ($old && $old['label'] === $f['label'] && $old['type'] === $f['type']) {
                $def['fields'][$i]['key'] = $old['key'];
            }
        }
        $form->update($def);

        return back()->with('success', 'Formulaire enregistré.');
    }

    public function destroy(Form $form): RedirectResponse
    {
        $form->delete();

        return redirect()->route('admin.builder.forms.index')->with('success', 'Formulaire supprimé.');
    }

    public function submissions(Form $form): Response
    {
        $rows = $form->submissions()->latest('created_at')->paginate(25)->through(fn (FormSubmission $s) => [
            'id' => $s->id, 'created_at' => $s->created_at?->toIso8601String(), 'data' => $s->data,
        ]);

        return Inertia::render('Admin/Constructeur/Forms/Submissions', [
            'form' => ['id' => $form->ulid, 'name' => $form->name], 'submissions' => $rows,
        ]);
    }

    public function export(Form $form): StreamedResponse
    {
        $labels = collect($form->fields)->pluck('label', 'key');

        return response()->streamDownload(function () use ($form, $labels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', ...$labels->values()->all()], ';');
            $form->submissions()->orderBy('id')->each(function (FormSubmission $s) use ($out, $labels) {
                $values = collect($s->data)->pluck('value', 'key');
                // Neutralise l'injection de formules dans les tableurs.
                $cell = fn (string $v) => preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
                fputcsv($out, [$s->created_at?->format('Y-m-d H:i'), ...$labels->keys()->map(fn ($k) => $cell((string) ($values[$k] ?? '')))->all()], ';');
            });
            fclose($out);
        }, 'reponses-'.$form->ulid.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroySubmission(Form $form, int $submission): RedirectResponse
    {
        $form->submissions()->whereKey($submission)->delete();

        return back()->with('success', 'Réponse supprimée.');
    }
}
