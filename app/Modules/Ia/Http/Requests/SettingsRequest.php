<?php

declare(strict_types=1);

namespace App\Modules\Ia\Http\Requests;

use App\Modules\Ia\Services\Features;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('ia.settings.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'driver' => ['required', 'in:simulated,anthropic,openai_compatible'],
            'anthropic_key' => ['nullable', 'string', 'max:300'],
            'anthropic_model' => ['nullable', 'string', 'max:100'],
            'openai_url' => ['nullable', 'url:https', 'max:250', function (string $attr, mixed $value, \Closure $fail): void {
                $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                if ($host === 'localhost' || preg_match('/^(127\.|10\.|192\.168\.|169\.254\.|172\.(1[6-9]|2\d|3[01])\.|0\.|\[)/', $host) === 1 || ! str_contains($host, '.')) {
                    $fail('Cette adresse n’est pas autorisée (adresse interne).');
                }
            }],
            'openai_key' => ['nullable', 'string', 'max:300'],
            'openai_model' => ['nullable', 'string', 'max:100'],
            'limit_student' => ['required', 'integer', 'min:1', 'max:10000'],
            'limit_instructor' => ['required', 'integer', 'min:1', 'max:10000'],
            'limit_staff' => ['required', 'integer', 'min:1', 'max:10000'],
            'max_input' => ['required', 'integer', 'min:200', 'max:60000'],
            'max_output' => ['required', 'integer', 'min:100', 'max:8000'],
            'cost_in' => ['required', 'numeric', 'min:0', 'max:100000'],
            'cost_out' => ['required', 'numeric', 'min:0', 'max:100000'],
            'features' => ['present', 'array'],
            'features.*' => ['string', 'in:'.implode(',', array_keys(Features::LABELS))],
        ];
    }
}
