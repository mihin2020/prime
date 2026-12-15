<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Http\Requests;

use App\Modules\Certificats\Enums\CertificateKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Délivrance manuelle par l'administration. */
class IssueCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', Rule::exists('users', 'email')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'min:3', 'max:250'],
            'kind' => ['required', Rule::enum(CertificateKind::class)],
            'template' => ['nullable', 'string', Rule::exists('certificate_templates', 'ulid')],
            'hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'instructor' => ['nullable', 'string', 'max:190'],
        ];
    }

    public function messages(): array
    {
        return ['email.exists' => 'Aucun compte ne correspond à cette adresse e-mail.'];
    }
}
