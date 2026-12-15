<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('live.session.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'driver' => ['required', 'in:zoom,google_meet,simulated'],
            'zoom_account_id' => ['nullable', 'string', 'max:100'],
            'zoom_client_id' => ['nullable', 'string', 'max:100'],
            'zoom_client_secret' => ['nullable', 'string', 'max:200'],
            'zoom_webhook_secret' => ['nullable', 'string', 'max:200'],
            'google_client_id' => ['nullable', 'string', 'max:200'],
            'google_client_secret' => ['nullable', 'string', 'max:200'],
            'google_refresh_token' => ['nullable', 'string', 'max:600'],
            'presence_threshold' => ['required', 'integer', 'min:1', 'max:100'],
            'auto_create' => ['required', 'boolean'],
        ];
    }
}
