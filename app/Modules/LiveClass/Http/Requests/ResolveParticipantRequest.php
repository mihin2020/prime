<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('live.session.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['user' => ['nullable', 'string', 'size:26']];
    }
}
