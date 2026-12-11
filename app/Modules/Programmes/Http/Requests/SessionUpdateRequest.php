<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Requests;

use App\Modules\Programmes\Enums\SessionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Lien de réunion, enregistrement, thème et statut d'une séance (COH-05, COH-06). */
class SessionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('programmes.programme.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'meeting_url' => ['nullable', 'url:https', 'max:500'],
            'recording_url' => ['nullable', 'url:https', 'max:500'],
            'status' => ['required', Rule::enum(SessionStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return ['meeting_url' => 'lien de réunion', 'recording_url' => 'lien d’enregistrement', 'title' => 'thème'];
    }
}
