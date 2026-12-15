<?php

declare(strict_types=1);

namespace App\Modules\Cours\Services;

use App\Core\Modules\ModuleRegistry;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\LiveClass\Models\LiveMeeting;
use App\Modules\LiveClass\Services\LiveSettings;
use App\Modules\LiveClass\Services\MeetingService;
use App\Modules\LiveClass\Services\VideoProviderRegistry;
use Illuminate\Support\Facades\Schema;

/**
 * Passerelle vers le module LiveClass pour les classes en direct des cours : réunion créée
 * automatiquement (Zoom, Google Meet) avec relevé de présence, ou lien collé à la main.
 * Sans LiveClass (module absent ou désactivé), seul le lien manuel reste possible.
 */
class LessonMeetings
{
    public function available(): bool
    {
        return class_exists(MeetingService::class) && app(ModuleRegistry::class)->enabled('liveclass') && Schema::hasTable('live_meetings');
    }

    /** Libellé du pilote actif (« Zoom », « Google Meet », « Simulateur (démonstration) »). */
    public function providerLabel(): ?string
    {
        return $this->available() ? app(VideoProviderRegistry::class)->active()->label() : null;
    }

    /** Seuil de présence (% de la durée) appliqué par LiveClass. */
    public function threshold(): ?int
    {
        return $this->available() ? app(LiveSettings::class)->thresholdPercent() : null;
    }

    public function isTracked(CourseLesson $lesson): bool
    {
        return $lesson->type === LessonType::Live && $this->available() && LiveMeeting::query()->where('course_lesson_id', $lesson->id)->exists();
    }

    /** @param  iterable<int>  $lessonIds @return list<int> */
    public function trackedIds(iterable $lessonIds): array
    {
        $ids = collect($lessonIds)->all();

        return $this->available() && $ids !== [] ? LiveMeeting::query()->whereIn('course_lesson_id', $ids)->pluck('course_lesson_id')->map(fn ($i) => (int) $i)->all() : [];
    }

    /**
     * Aligne la réunion sur l'état de la leçon : créée ou mise à jour si « automatique », annulée sinon.
     *
     * @return ?string message d'erreur si la réunion automatique n'a pas pu être créée
     */
    public function sync(CourseLesson $lesson, bool $auto): ?string
    {
        if (! $this->available()) {
            return null;
        }
        $service = app(MeetingService::class);
        if ($lesson->type !== LessonType::Live || ! $auto) {
            $service->cancelLesson($lesson);

            return null;
        }
        try {
            if (LiveMeeting::query()->where('course_lesson_id', $lesson->id)->exists()) {
                $service->rescheduleLesson($lesson);
            } else {
                $service->createForLesson($lesson);
            }
        } catch (\Throwable $e) {
            report($e);

            return 'La réunion automatique n’a pas pu être créée. Vérifiez la configuration dans « Classes en direct », ou collez un lien de réunion.';
        }

        return null;
    }

    /** Annule la réunion avant la suppression de la leçon. */
    public function forget(CourseLesson $lesson): void
    {
        if ($this->available()) {
            app(MeetingService::class)->cancelLesson($lesson);
        }
    }
}
