<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers\Apprenant;

use App\Modules\Notifications\Models\Announcement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Annonces visibles par l'utilisateur connecté (tableau d'affichage, CDC §12.3). */
class AnnouncementController
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(['announcements' => self::payload(Announcement::query()->visibleTo($request->user()))]);
    }

    /** @return list<array<string, mixed>> */
    public static function payload(Builder $query): array
    {
        return $query->orderByDesc('pinned')->orderByDesc('publish_at')->orderByDesc('id')->limit(20)->get()
            ->map(fn (Announcement $a): array => [
                'ulid' => $a->ulid, 'title' => $a->title, 'content' => $a->content, 'pinned' => $a->pinned,
                'published_at' => ($a->publish_at ?? $a->created_at)?->toIso8601String(),
            ])->all();
    }
}
