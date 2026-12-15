<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Enums\CertificateStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Certificat ou attestation délivré (CRT-04 à CRT-06). Les données imprimées
 * (intitulé, nom du titulaire, heures, note) sont figées à la délivrance.
 *
 * @property int $id
 * @property string $ulid
 * @property string $number
 * @property int $year
 * @property int $sequence
 * @property string $verification_code
 * @property ?int $user_id
 * @property ?int $certificate_template_id
 * @property string $subject_type
 * @property string $subject_ulid
 * @property string $title
 * @property string $holder_name
 * @property ?string $instructor_name
 * @property ?float $hours
 * @property ?float $score
 * @property CertificateKind $kind
 * @property ?string $compliance_note
 * @property Carbon $issued_at
 * @property CertificateStatus $status
 * @property ?Carbon $revoked_at
 * @property ?string $revocation_reason
 * @property ?int $revoked_by
 * @property ?int $issued_by
 * @property ?string $pdf_path
 * @property-read ?User $user
 * @property-read ?CertificateTemplate $template
 */
class Certificate extends Model
{
    use HasPublicUlid;

    /** Délivrance manuelle par l'administration (pas de parcours associé). */
    public const SUBJECT_MANUAL = 'manual';

    /** Alphabet du code de vérification : sans 0/O, 1/I/L pour éviter les erreurs de saisie. */
    public const CODE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public const CODE_LENGTH = 10;

    protected $fillable = [
        'number', 'year', 'sequence', 'verification_code', 'user_id', 'certificate_template_id',
        'subject_type', 'subject_ulid', 'title', 'holder_name', 'instructor_name', 'hours', 'score',
        'kind', 'compliance_note', 'issued_at', 'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'kind' => CertificateKind::class,
            'status' => CertificateStatus::class,
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
            'hours' => 'float',
            'score' => 'float',
            'year' => 'integer',
            'sequence' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<CertificateTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    /** @param Builder<Certificate> $query */
    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where('user_id', $user->getKey());
    }

    public function isValid(): bool
    {
        return $this->status === CertificateStatus::Valid;
    }

    /** Code aléatoire cryptographiquement sûr (31^10 ≈ 8·10^14 combinaisons : pas d'énumération possible). */
    public static function generateCode(): string
    {
        do {
            $code = '';
            $max = strlen(self::CODE_ALPHABET) - 1;
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, $max)];
            }
        } while (static::query()->where('verification_code', $code)->exists());

        return $code;
    }

    /** Normalise une saisie (espaces, tirets, minuscules) ; null si le format est impossible. */
    public static function normalizeCode(?string $input): ?string
    {
        $code = strtoupper((string) preg_replace('/[\s\-]+/', '', (string) $input));

        return preg_match('/^['.self::CODE_ALPHABET.']{'.self::CODE_LENGTH.'}$/', $code) === 1 ? $code : null;
    }

    /** Code lisible : 7Q4KM-9XD2P. */
    public function formattedCode(): string
    {
        return substr($this->verification_code, 0, 5).'-'.substr($this->verification_code, 5);
    }

    public function verificationUrl(): string
    {
        return route('certificates.verify', ['code' => $this->verification_code]);
    }

    public function pdfPath(): string
    {
        return $this->pdf_path ?? 'certificats/'.$this->year.'/'.$this->number.'.pdf';
    }

    public function fileName(): string
    {
        return Str::slug($this->kind->label()).'-'.$this->number.'.pdf';
    }

    /**
     * Lien officiel « Ajouter à mon profil » de LinkedIn (CRT-08, section Licences et certifications).
     */
    public function linkedinUrl(string $organizationName): string
    {
        return 'https://www.linkedin.com/profile/add?'.http_build_query([
            'startTask' => 'CERTIFICATION_NAME',
            'name' => $this->title,
            'organizationName' => $organizationName,
            'issueYear' => $this->issued_at->year,
            'issueMonth' => $this->issued_at->month,
            'certUrl' => $this->verificationUrl(),
            'certId' => $this->number,
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
