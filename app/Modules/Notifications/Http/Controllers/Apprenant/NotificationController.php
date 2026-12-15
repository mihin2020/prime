<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers\Apprenant;

use App\Modules\Notifications\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/** Notifications internes de l'utilisateur connecté (CDC §12.1). */
class NotificationController
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Apprenant/Notifications', [
            'notifications' => $user->notifications()->latest()->limit(100)->get()->map(fn (DatabaseNotification $n): array => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? '',
                'body' => $n->data['body'] ?? '',
                'url' => $n->data['url'] ?? null,
                'kind' => $n->data['kind'] ?? 'info',
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at?->toIso8601String(),
            ]),
            'unread' => $user->unreadNotifications()->count(),
            'announcements' => AnnouncementController::payload(Announcement::query()->visibleTo($user)),
        ]);
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Toutes les notifications sont marquées comme lues.');
    }
}
