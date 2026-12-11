<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Requests;

use App\Modules\Offres\Support\FormulaPricing;
use Illuminate\Foundation\Http\FormRequest;

/** Entrées du simulateur public (OFF-07) : aucun prix n'est accepté. */
class SimulateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'formula' => ['nullable', 'string', 'max:191'],
            'sector' => ['nullable', 'string', 'max:191'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*' => ['string', 'max:191'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:'.FormulaPricing::MAX_PARTICIPANTS],
            'establishments' => ['nullable', 'integer', 'min:1', 'max:'.FormulaPricing::MAX_ESTABLISHMENTS],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'participants' => 'nombre de participants',
            'establishments' => 'nombre d’établissements',
            'items' => 'éléments',
        ];
    }
}
