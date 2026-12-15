<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Http\Requests;

use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Enums\TemplateDesign;
use App\Modules\Certificats\Enums\TemplateOrientation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Création / modification d'un modèle de certificat (CRT-01 à CRT-03). */
class TemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $color = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::enum(CertificateKind::class)],
            'orientation' => ['required', Rule::enum(TemplateOrientation::class)],
            'design' => ['sometimes', Rule::enum(TemplateDesign::class)],
            'primary_color' => $color,
            'accent_color' => $color,
            'heading' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:1000'],
            'compliance_note' => ['nullable', 'string', 'max:190'],
            'signatory_name' => ['nullable', 'string', 'max:120'],
            'signatory_title' => ['nullable', 'string', 'max:120'],
            'signature' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:1024'],
            'remove_signature' => ['boolean'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ];
    }
}
