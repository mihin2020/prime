<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Requests;

use App\Modules\Offres\Enums\PublishStatus;
use App\Modules\Offres\Models\Sector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Création ou modification d'un secteur (OFF-01). */
class SectorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('offers.offer.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $sector = $this->route('sector');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash:ascii', Rule::unique('offer_sectors', 'slug')->ignore($sector instanceof Sector ? $sector->id : null)],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/'],
            'image' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nom', 'icon' => 'icône', 'seo_title' => 'titre SEO', 'seo_description' => 'description SEO'];
    }
}
