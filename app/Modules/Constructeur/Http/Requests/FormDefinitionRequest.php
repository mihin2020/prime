<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class FormDefinitionRequest extends FormRequest
{
    public const TYPES = ['text', 'email', 'phone', 'textarea', 'select', 'checkbox', 'consent'];

    public function authorize(): bool
    {
        return $this->user()?->can('builder.form.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'notify_email' => ['nullable', 'email', 'max:190'],
            'submit_label' => ['required', 'string', 'max:60'],
            'success_message' => ['required', 'string', 'max:300'],
            'is_active' => ['boolean'],
            'fields' => ['required', 'array', 'min:1', 'max:30'],
            'fields.*.label' => ['required', 'string', 'max:160'],
            'fields.*.type' => ['required', 'in:'.implode(',', self::TYPES)],
            'fields.*.required' => ['boolean'],
            'fields.*.help' => ['nullable', 'string', 'max:200'],
            'fields.*.options' => ['nullable', 'array', 'max:20'],
            'fields.*.options.*' => ['string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nom', 'notify_email' => 'adresse de notification', 'fields' => 'champs', 'fields.*.label' => 'libellé du champ', 'fields.*.type' => 'type de champ'];
    }

    /**
     * Champs normalisés : clé stable, listes d'options propres, balises retirées.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $data = $this->validated();
        $fields = [];
        foreach (array_values($data['fields']) as $i => $f) {
            $options = in_array($f['type'], ['select', 'checkbox'], true)
                ? array_values(array_filter(array_map(fn ($o) => trim(strip_tags((string) $o)), $f['options'] ?? []), fn ($o) => $o !== ''))
                : [];
            if (in_array($f['type'], ['select', 'checkbox'], true) && $options === []) {
                abort(422, 'Les champs liste et cases à cocher exigent au moins une option.');
            }
            $fields[] = [
                'key' => 'f'.($i + 1).'_'.Str::lower(Str::random(3)),
                'label' => trim(strip_tags($f['label'])),
                'type' => $f['type'],
                'required' => $f['type'] === 'consent' ? true : (bool) ($f['required'] ?? false),
                'help' => isset($f['help']) ? trim(strip_tags($f['help'])) : null,
                'options' => $options,
            ];
        }

        return [
            'name' => trim(strip_tags($data['name'])), 'notify_email' => $data['notify_email'] ?? null,
            'submit_label' => trim(strip_tags($data['submit_label'])), 'success_message' => trim(strip_tags($data['success_message'])),
            'is_active' => (bool) ($data['is_active'] ?? true), 'fields' => $fields,
        ];
    }
}
