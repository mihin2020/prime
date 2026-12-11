<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Report d'une séance : nouvelle date et heure de début, en GMT. */
class RescheduleSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('programmes.programme.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ];
    }

    public function attributes(): array
    {
        return ['date' => 'nouvelle date', 'time' => 'nouvelle heure'];
    }
}
