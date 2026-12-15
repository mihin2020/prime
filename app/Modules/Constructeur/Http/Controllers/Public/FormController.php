<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Models\Form;
use App\Modules\Constructeur\Notifications\FormSubmissionReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

/** Soumission d'un formulaire personnalisé (FORM-02, FORM-04, FORM-05). */
class FormController extends Controller
{
    public function submit(Request $request, Form $form): RedirectResponse
    {
        abort_unless($form->is_active, 404);

        $rules = [];
        $names = [];
        foreach ($form->fields as $f) {
            $rules['fields.'.$f['key']] = $this->rule($f);
            $names['fields.'.$f['key']] = mb_strtolower($f['label']);
            if ($f['type'] === 'checkbox') {
                $rules['fields.'.$f['key'].'.*'] = ['string', 'in:'.implode(',', array_map(fn ($o) => str_replace(',', ' ', $o), $f['options'] ?? []))];
            }
        }
        $validated = Validator::make($request->all(), $rules, [], $names)->validate();

        $data = [];
        foreach ($form->fields as $f) {
            $value = $validated['fields'][$f['key']] ?? null;
            $data[] = [
                'key' => $f['key'], 'label' => $f['label'],
                'value' => is_array($value) ? implode(', ', $value) : ($f['type'] === 'consent' ? 'Oui' : (string) $value),
            ];
        }

        $submission = $form->submissions()->create(['data' => $data, 'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'))]);

        if (filled($form->notify_email)) {
            Notification::route('mail', $form->notify_email)->notify(new FormSubmissionReceived($form->name, $submission->data));
        }

        return back()->with('success', $form->success_message);
    }

    /**
     * @param  array<string, mixed>  $f
     * @return array<int, mixed>
     */
    private function rule(array $f): array
    {
        $required = ($f['required'] ?? false) || $f['type'] === 'consent';
        $base = [$required ? 'required' : 'nullable'];

        return match ($f['type']) {
            'email' => [...$base, 'email', 'max:190'],
            'phone' => [...$base, 'string', 'max:40', 'regex:/^[0-9+().\s-]{6,40}$/'],
            'textarea' => [...$base, 'string', 'max:5000'],
            'select' => [...$base, 'string', 'in:'.implode(',', array_map(fn ($o) => str_replace(',', ' ', $o), $f['options'] ?? []))],
            'checkbox' => [...$base, 'array', 'max:20'],
            'consent' => ['accepted'],
            default => [...$base, 'string', 'max:255'],
        };
    }
}
