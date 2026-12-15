<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Enums\TemplateDesign;
use App\Modules\Certificats\Enums\TemplateOrientation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modèle de certificat ou d'attestation (CRT-01 à CRT-03).
 * Le corps accepte les variables {{nom}}, {{formation}}, {{date}}, {{heures}}, {{note}}, {{formatrice}}.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property CertificateKind $kind
 * @property TemplateOrientation $orientation
 * @property TemplateDesign $design
 * @property string $primary_color
 * @property string $accent_color
 * @property string $heading
 * @property string $body
 * @property ?string $compliance_note
 * @property ?string $signatory_name
 * @property ?string $signatory_title
 * @property ?string $signature_path
 * @property bool $is_active
 * @property bool $is_default
 */
class CertificateTemplate extends Model
{
    use HasPublicUlid;

    /** Variables reconnues dans le corps du modèle. */
    public const VARIABLES = ['nom', 'formation', 'date', 'heures', 'note', 'formatrice'];

    protected $fillable = [
        'name', 'kind', 'orientation', 'design', 'primary_color', 'accent_color', 'heading', 'body',
        'compliance_note', 'signatory_name', 'signatory_title', 'is_active', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'kind' => CertificateKind::class,
            'orientation' => TemplateOrientation::class,
            'design' => TemplateDesign::class,
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    /** @return HasMany<Certificate, $this> */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /** @param Builder<CertificateTemplate> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Modèle à utiliser pour une nature donnée : le modèle par défaut actif, sinon le premier actif. */
    public static function defaultFor(CertificateKind $kind): ?self
    {
        return static::query()->active()->where('kind', $kind->value)
            ->orderByDesc('is_default')->orderBy('id')->first();
    }

    /** Un seul modèle par défaut par nature. */
    public function makeDefault(): void
    {
        static::query()->where('kind', $this->kind->value)->whereKeyNot($this->id)->update(['is_default' => false]);
        $this->forceFill(['is_default' => true])->save();
    }
}
