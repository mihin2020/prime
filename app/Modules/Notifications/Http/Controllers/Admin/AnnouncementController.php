<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers\Admin;

use App\Modules\Notifications\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Stevebauman\Purify\Facades\Purify;

/** Annonces du tableau d'affichage (CDC §12.3). */
class AnnouncementController
{
    public function index(): Response
    {
        $cohorts = Schema::hasTable('cohorts') ? DB::table('cohorts')->whereNull('deleted_at')->orderByDesc('starts_on')->get(['id', 'name']) : collect();

        return Inertia::render('Admin/Notifications/Announcements', [
            'announcements' => Announcement::query()->orderByDesc('pinned')->latest('id')->get()->map(fn (Announcement $a): array => [
                'ulid' => $a->ulid, 'title' => $a->title, 'content' => $a->content, 'audience' => $a->audience, 'cohort_id' => $a->cohort_id,
                'is_published' => $a->is_published, 'pinned' => $a->pinned,
                'publish_at' => $a->publish_at?->format('Y-m-d\TH:i'), 'expires_at' => $a->expires_at?->format('Y-m-d\TH:i'),
            ]),
            'audiences' => Announcement::AUDIENCES,
            'cohorts' => $cohorts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Announcement::query()->create([...$this->data($request), 'created_by' => $request->user()->id]);

        return back()->with('success', 'Annonce enregistrée.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->data($request));

        return back()->with('success', 'Annonce mise à jour.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Annonce supprimée.');
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:10000'],
            'audience' => ['required', 'in:all,students,instructors,organizations,cohort'],
            'cohort_id' => ['nullable', 'required_if:audience,cohort', 'integer'],
            'is_published' => ['required', 'boolean'],
            'publish_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:publish_at'],
            'pinned' => ['required', 'boolean'],
        ]);
        $data['content'] = Purify::clean($data['content']);
        if ($data['audience'] !== 'cohort') {
            $data['cohort_id'] = null;
        }

        return $data;
    }
}
