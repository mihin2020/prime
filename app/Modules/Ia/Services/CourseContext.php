<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lecture seule des tables du module Cours (facultatif : tout est vide si elles n'existent pas). */
class CourseContext
{
    public const MAX_CHARS = 12000;

    public function available(): bool
    {
        return Schema::hasTable('courses') && Schema::hasTable('course_enrollments') && Schema::hasTable('course_lessons');
    }

    /** @return list<array{ulid: string, title: string, progress: int}> */
    public function enrolled(User $user): array
    {
        if (! $this->available()) {
            return [];
        }

        return DB::table('course_enrollments as e')->join('courses as c', 'c.id', '=', 'e.course_id')
            ->where('e.user_id', $user->id)->where('e.status', 'active')
            ->where(fn ($q) => $q->whereNull('e.expires_at')->orWhere('e.expires_at', '>', now()))
            ->whereNull('c.deleted_at')->orderBy('c.title')->get(['c.ulid', 'c.title', 'e.progress_percent'])
            ->map(fn ($r) => ['ulid' => $r->ulid, 'title' => $r->title, 'progress' => (int) $r->progress_percent])->all();
    }

    /** @return list<string> titres des cours terminés */
    public function completedTitles(User $user): array
    {
        return array_values(array_map(fn ($c) => $c['title'], array_filter($this->enrolled($user), fn ($c) => $c['progress'] >= 100)));
    }

    /** @return list<string> titres des cours publiés du catalogue */
    public function catalogueTitles(): array
    {
        if (! $this->available()) {
            return [];
        }

        return DB::table('courses')->where('status', 'published')->whereNull('deleted_at')->orderBy('title')->limit(60)->pluck('title')->all();
    }

    /** Texte des leçons d'un cours auquel l'utilisateur est inscrit ; null si non inscrit. */
    public function text(User $user, string $courseUlid): ?array
    {
        $course = collect($this->enrolled($user))->firstWhere('ulid', $courseUlid);
        if ($course === null) {
            return null;
        }
        $lessons = DB::table('course_lessons as l')->join('course_chapters as ch', 'ch.id', '=', 'l.chapter_id')
            ->join('courses as c', 'c.id', '=', 'l.course_id')->where('c.ulid', $courseUlid)
            ->orderBy('ch.position')->orderBy('l.position')->get(['l.title', 'l.summary', 'l.content']);

        $out = '';
        foreach ($lessons as $l) {
            $body = html_entity_decode(strip_tags((string) preg_replace('/<(br|\/p|\/li|\/h\d)[^>]*>/i', "\n", (string) $l->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $out .= "## {$l->title}\n".trim((string) $l->summary."\n".$body)."\n\n";
            if (mb_strlen($out) >= self::MAX_CHARS) {
                break;
            }
        }

        return ['title' => $course['title'], 'text' => mb_substr(trim((string) preg_replace('/[ \t]+/', ' ', $out)), 0, self::MAX_CHARS)];
    }
}
