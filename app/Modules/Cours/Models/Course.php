<?php

declare(strict_types=1);

namespace App\Modules\Cours\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Core\Contracts\Purchasable;
use App\Models\User;
use App\Modules\Cours\Enums\CourseLanguage;
use App\Modules\Cours\Enums\CourseLevel;
use App\Modules\Cours\Enums\CourseStatus;
use App\Modules\Cours\Enums\EnrollmentStatus;
use App\Modules\Cours\Enums\Recognition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Stevebauman\Purify\Facades\Purify;

/**
 * Cours en ligne (CDC §8.2). Élément vendable de type « course » pour le module Commerce.
 *
 * @property int $id
 * @property string $ulid
 * @property string $title
 * @property string $slug
 * @property ?string $subtitle
 * @property ?string $description
 * @property ?array<int, string> $objectives
 * @property ?string $prerequisites
 * @property ?string $audience
 * @property ?string $visual_path
 * @property ?string $intro_video_url
 * @property ?int $category_id
 * @property CourseLevel $level
 * @property CourseLanguage $language
 * @property ?int $duration_minutes
 * @property int $price
 * @property ?int $compare_at_price
 * @property CourseStatus $status
 * @property bool $is_featured
 * @property ?string $cohort_ulid
 * @property ?int $access_days
 * @property bool $require_all_lessons
 * @property bool $require_quizzes
 * @property bool $require_assignments
 * @property Recognition $recognition
 * @property ?string $certificate_template_ulid
 * @property bool $is_sequential
 * @property ?array<int, array{question: string, answer: string}> $faq
 * @property ?string $review_note
 * @property ?Carbon $submitted_at
 * @property ?Carbon $published_at
 * @property ?int $created_by
 * @property ?Carbon $updated_at
 * @property ?Carbon $deleted_at
 * @property-read ?CourseCategory $category
 */
class Course extends Model implements Purchasable
{
    use HasPublicUlid, SoftDeletes;

    public const PURCHASABLE_TYPE = 'course';

    protected $fillable = [
        'title', 'slug', 'subtitle', 'description', 'objectives', 'prerequisites', 'audience',
        'visual_path', 'intro_video_url', 'category_id', 'level', 'language', 'duration_minutes',
        'price', 'compare_at_price', 'is_featured', 'cohort_ulid', 'access_days',
        'require_all_lessons', 'require_quizzes', 'require_assignments', 'recognition', 'certificate_template_ulid',
        'is_sequential', 'faq',
    ];

    protected function casts(): array
    {
        return [
            'objectives' => 'array',
            'faq' => 'array',
            'is_sequential' => 'boolean',
            'level' => CourseLevel::class,
            'language' => CourseLanguage::class,
            'status' => CourseStatus::class,
            'recognition' => Recognition::class,
            'duration_minutes' => 'integer',
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'access_days' => 'integer',
            'is_featured' => 'boolean',
            'require_all_lessons' => 'boolean',
            'require_quizzes' => 'boolean',
            'require_assignments' => 'boolean',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /** Description longue : HTML filtré par liste blanche (Purify) avant stockage. */
    protected function description(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null || trim($value) === '' ? null : Purify::clean($value));
    }

    /** @return BelongsTo<CourseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'category_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_instructor')->withPivot('is_primary')->orderByPivot('is_primary', 'desc');
    }

    /** @return HasMany<CourseChapter, $this> */
    public function chapters(): HasMany
    {
        return $this->hasMany(CourseChapter::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<CourseLesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class);
    }

    /** @return HasMany<CourseQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(CourseQuestion::class);
    }

    /** @return HasMany<CourseEnrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /** @return HasMany<CourseReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(CourseReview::class);
    }

    /** @param Builder<Course> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', CourseStatus::Published->value);
    }

    /** @param Builder<Course> $query */
    public function scopeTaughtBy(Builder $query, User $user): void
    {
        $query->whereHas('instructors', fn (Builder $q) => $q->whereKey($user->getKey()));
    }

    public function isPublished(): bool
    {
        return $this->status === CourseStatus::Published;
    }

    public function isFree(): bool
    {
        return $this->price === 0;
    }

    public function isCohortOnly(): bool
    {
        return $this->cohort_ulid !== null;
    }

    public function isTaughtBy(User $user): bool
    {
        return $this->instructors()->whereKey($user->getKey())->exists();
    }

    public function priceLabel(): string
    {
        return $this->isFree() ? 'Gratuit' : number_format($this->price, 0, ',', ' ').' FCFA';
    }

    // ---- Purchasable (module Commerce) ------------------------------------

    public function purchasableTitle(): string
    {
        return $this->title;
    }

    public function purchasablePrice(?User $buyer = null): int
    {
        return (int) $this->price;
    }

    public function isPurchasable(?User $buyer = null): bool
    {
        return $this->purchaseBlockReason($buyer) === null;
    }

    public function purchaseBlockReason(?User $buyer = null): ?string
    {
        return match (true) {
            $this->trashed() || ! $this->isPublished() => 'Ce cours n’est pas disponible à la vente.',
            $this->isCohortOnly() => 'Ce cours est réservé aux inscrits de la cohorte associée.',
            $this->isFree() => 'Ce cours est gratuit : utilisez le bouton « Commencer ».',
            $buyer !== null && CourseEnrollment::query()->where('course_id', $this->id)->where('user_id', $buyer->id)
                ->where('status', EnrollmentStatus::Active->value)->exists() => 'Vous êtes déjà inscrit à ce cours.',
            default => null,
        };
    }

    public function purchasableType(): string
    {
        return self::PURCHASABLE_TYPE;
    }

    public function purchasableUrl(): ?string
    {
        return route('cours.show', $this->slug);
    }
}
