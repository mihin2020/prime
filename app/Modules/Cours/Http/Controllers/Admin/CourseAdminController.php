<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Cours\Enums\BundleStatus;
use App\Modules\Cours\Enums\CourseStatus;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Enums\EnrollmentStatus;
use App\Modules\Cours\Enums\ReviewStatus;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseBundle;
use App\Modules\Cours\Models\CourseCategory;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseReview;
use App\Modules\Cours\Services\CoursePresenter;
use App\Modules\Cours\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Administration des cours (maquette AdminCours) : validation, référentiels, packs, inscriptions, avis, corbeille. */
class CourseAdminController
{
    public const TABS = ['tous', 'validation', 'packs', 'referentiels', 'avis', 'corbeille'];

    public function index(Request $request): Response
    {
        $tab = in_array($request->query('onglet'), self::TABS, true) ? (string) $request->query('onglet') : 'tous';
        $row = fn (Course $c) => [
            'ulid' => $c->ulid,
            'title' => $c->title,
            'slug' => $c->slug,
            'category' => $c->category?->name,
            'instructors' => $c->instructors->pluck('name')->implode(', '),
            'lessons_count' => (int) $c->getAttribute('lessons_count'),
            'students_count' => (int) $c->getAttribute('students_count'),
            'price_label' => $c->priceLabel(),
            'status' => $c->status->value,
            'status_label' => $c->status->label(),
            'status_tone' => $c->status->tone(),
            'is_featured' => $c->is_featured,
            'cohort_only' => $c->isCohortOnly(),
            'submitted_at' => $c->submitted_at?->toIso8601String(),
            'deleted_at' => $c->deleted_at?->toIso8601String(),
            'url' => route('cours.show', $c->slug),
        ];
        $courses = fn ($q) => CoursePresenter::withStats($q->with(['category', 'instructors']))->latest('updated_at')->get()->map($row)->values();

        return Inertia::render('Admin/Cours/Index', [
            'tab' => $tab,
            'counts' => [
                'tous' => Course::query()->count(),
                'validation' => Course::query()->where('status', CourseStatus::Review->value)->count(),
                'packs' => CourseBundle::query()->count(),
                'avis' => CourseReview::query()->where('status', ReviewStatus::Pending->value)->count(),
                'corbeille' => Course::onlyTrashed()->count(),
            ],
            'courses' => match ($tab) {
                'tous' => $courses(Course::query()),
                'validation' => $courses(Course::query()->where('status', CourseStatus::Review->value)),
                'corbeille' => $courses(Course::onlyTrashed()),
                default => [],
            },
            'categories' => $tab === 'referentiels' ? CourseCategory::query()->with('parent')->withCount('courses')->orderBy('parent_id')->orderBy('position')->get()
                ->map(fn (CourseCategory $c) => [
                    'ulid' => $c->ulid, 'name' => $c->name, 'slug' => $c->slug, 'description' => $c->description,
                    'parent' => $c->parent?->ulid, 'parent_name' => $c->parent?->name, 'position' => $c->position,
                    'is_active' => $c->is_active, 'courses_count' => (int) $c->getAttribute('courses_count'),
                ])->values() : [],
            'bundles' => $tab === 'packs' ? CourseBundle::query()->with('courses')->latest()->get()->map(fn (CourseBundle $b) => [
                'ulid' => $b->ulid, 'title' => $b->title, 'slug' => $b->slug, 'description' => $b->description, 'price' => $b->price,
                'status' => $b->status->value, 'status_label' => $b->status->label(),
                'courses' => $b->courses->pluck('ulid')->values(), 'course_titles' => $b->courses->pluck('title')->values(),
                'total' => (int) $b->courses->sum('price'), 'url' => route('cours.bundles.show', $b->slug),
            ])->values() : [],
            'courseOptions' => $tab === 'packs' ? Course::query()->published()->where('price', '>', 0)->orderBy('title')->get(['ulid', 'title', 'price'])
                ->map(fn ($c) => ['value' => $c->ulid, 'label' => $c->title.' ('.$c->priceLabel().')'])->values() : [],
            'reviews' => $tab === 'avis' ? CourseReview::query()->with(['user', 'course'])->orderByRaw("status = 'pending' desc")->latest()->limit(100)->get()
                ->map(fn (CourseReview $r) => [
                    'ulid' => $r->ulid, 'rating' => $r->rating, 'comment' => $r->comment, 'author' => $r->user->name,
                    'course' => $r->course?->title, 'status' => $r->status->value, 'status_label' => $r->status->label(),
                    'status_tone' => $r->status->tone(), 'date' => $r->created_at?->toIso8601String(),
                ])->values() : [],
        ]);
    }

    public function approve(Course $course): RedirectResponse
    {
        $course->forceFill(['status' => CourseStatus::Published, 'published_at' => $course->published_at ?? now(), 'review_note' => null])->save();
        activity()->performedOn($course)->log('Cours approuvé et publié');

        return back()->with('success', 'Cours publié.');
    }

    public function reject(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $course->forceFill(['status' => CourseStatus::Draft, 'review_note' => $data['reason']])->save();

        return back()->with('success', 'Cours renvoyé au formateur avec votre motif.');
    }

    /** Statut (publier, archiver, repasser en brouillon) et mise en avant. */
    public function status(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate(['status' => ['nullable', Rule::enum(CourseStatus::class)], 'is_featured' => ['nullable', 'boolean']]);
        if (isset($data['status'])) {
            abort_if($data['status'] === CourseStatus::Published->value && ! $request->user()->can('lms.course.publish') && ! $request->user()->hasRole('super-admin'), 403);
            $course->status = CourseStatus::from($data['status']);
            if ($course->status === CourseStatus::Published) {
                $course->published_at ??= now();
            }
        }
        if (array_key_exists('is_featured', $data) && $data['is_featured'] !== null) {
            $course->is_featured = (bool) $data['is_featured'];
        }
        $course->save();

        return back()->with('success', 'Cours mis à jour.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $course->delete();

        return back()->with('success', 'Cours mis à la corbeille.');
    }

    public function restore(Course $course): RedirectResponse
    {
        $course->restore();

        return back()->with('success', 'Cours restauré.');
    }

    public function forceDelete(Course $course): RedirectResponse
    {
        abort_unless($course->trashed(), 422);
        $disk = Storage::disk('local');
        foreach ($course->lessons()->with('assignment')->get() as $lesson) {
            if ($lesson->file_path) {
                $disk->delete($lesson->file_path);
            }
            $disk->delete(array_column($lesson->assignment?->attachments ?? [], 'path'));
        }
        if ($course->visual_path) {
            Storage::disk('public')->delete($course->visual_path);
        }
        $course->forceDelete();

        return redirect()->route('admin.courses.index', ['onglet' => 'corbeille'])->with('success', 'Cours supprimé définitivement.');
    }

    // ---- Inscriptions (LMS-ENR-01, LMS-ENR-06) -------------------------------

    public function enrollments(Course $course): Response
    {
        return Inertia::render('Admin/Cours/Enrollments', [
            'course' => ['ulid' => $course->ulid, 'title' => $course->title, 'url' => route('cours.show', $course->slug)],
            'enrollments' => CourseEnrollment::query()->where('course_id', $course->id)->with('user')->latest('enrolled_at')->get()
                ->map(fn (CourseEnrollment $e) => [
                    'ulid' => $e->ulid, 'name' => $e->user->name, 'email' => $e->user->email,
                    'source_label' => $e->source->label(), 'source_tone' => $e->source->tone(),
                    'status' => $e->status->value, 'status_label' => $e->status->label(),
                    'progress' => $e->progress_percent, 'completed_at' => $e->completed_at?->toIso8601String(),
                    'enrolled_at' => $e->enrolled_at->toIso8601String(), 'expires_at' => $e->expires_at?->toIso8601String(),
                ])->values(),
        ]);
    }

    public function enroll(Request $request, Course $course, EnrollmentService $service): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', Rule::exists('users', 'email')]], ['email.exists' => 'Aucun compte avec cette adresse e-mail.']);
        $service->enroll($course, User::query()->where('email', $data['email'])->firstOrFail(), EnrollmentSource::Manual);

        return back()->with('success', 'Apprenant inscrit au cours.');
    }

    public function unenroll(CourseEnrollment $enrollment): RedirectResponse
    {
        $enrollment->forceFill(['status' => EnrollmentStatus::Cancelled, 'cancelled_at' => now()])->save();

        return back()->with('success', 'Inscription annulée.');
    }

    // ---- Référentiel : catégories (LMS-REF-01, LMS-REF-05) -------------------

    public function storeCategory(Request $request): RedirectResponse
    {
        $category = new CourseCategory;
        $category->fill($this->categoryData($request))->save();

        return back()->with('success', 'Catégorie ajoutée.');
    }

    public function updateCategory(Request $request, CourseCategory $category): RedirectResponse
    {
        $category->update($this->categoryData($request, $category));

        return back()->with('success', 'Catégorie modifiée.');
    }

    public function destroyCategory(CourseCategory $category): RedirectResponse
    {
        if ($category->courses()->withTrashed()->exists() || CourseCategory::query()->where('parent_id', $category->id)->exists()) {
            return back()->with('error', 'Catégorie utilisée : réaffectez ses cours et sous-catégories avant de la supprimer.');
        }
        $category->delete();

        return back()->with('success', 'Catégorie supprimée.');
    }

    /** @return array<string, mixed> */
    private function categoryData(Request $request, ?CourseCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'parent' => ['nullable', 'string', Rule::exists('course_categories', 'ulid')->whereNull('parent_id')],
            'position' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['boolean'],
        ]);
        $parentId = isset($data['parent']) ? CourseCategory::query()->where('ulid', $data['parent'])->value('id') : null;
        abort_if($category !== null && $parentId === $category->id, 422);
        $slug = Str::slug($data['name']);
        $base = $slug;
        $i = 2;
        while (CourseCategory::query()->where('slug', $slug)->when($category, fn ($q) => $q->whereKeyNot($category->id))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return [
            'name' => $data['name'], 'slug' => $slug, 'description' => $data['description'] ?? null,
            'parent_id' => $parentId, 'position' => $data['position'] ?? 0, 'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    // ---- Packs (LMS-BDL-01) ---------------------------------------------------

    public function storeBundle(Request $request): RedirectResponse
    {
        $bundle = new CourseBundle;
        $this->saveBundle($request, $bundle);

        return back()->with('success', 'Pack créé.');
    }

    public function updateBundle(Request $request, CourseBundle $bundle): RedirectResponse
    {
        $this->saveBundle($request, $bundle);

        return back()->with('success', 'Pack enregistré.');
    }

    public function destroyBundle(CourseBundle $bundle): RedirectResponse
    {
        $bundle->delete();

        return back()->with('success', 'Pack supprimé.');
    }

    private function saveBundle(Request $request, CourseBundle $bundle): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'price' => ['required', 'integer', 'min:1', 'max:50000000'],
            'status' => ['required', Rule::enum(BundleStatus::class)],
            'courses' => ['required', 'array', 'min:2'],
            'courses.*' => ['string', Rule::exists('courses', 'ulid')],
        ]);
        $ids = Course::query()->whereIn('ulid', $data['courses'])->pluck('id');
        $total = (int) Course::query()->whereIn('id', $ids)->sum('price');
        if ($data['price'] >= $total) {
            throw ValidationException::withMessages(['price' => 'Le prix du pack doit être inférieur à la somme des cours ('.number_format($total, 0, ',', ' ').' FCFA).']);
        }
        $slug = $bundle->exists ? $bundle->slug : Str::slug($data['title']);
        if (! $bundle->exists && CourseBundle::withTrashed()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }
        $bundle->fill(['title' => $data['title'], 'slug' => $slug, 'description' => $data['description'] ?? null, 'price' => $data['price'], 'status' => $data['status']])->save();
        $bundle->courses()->sync($ids->all());
    }

    // ---- Modération des avis (LMS-REV-02) -------------------------------------

    public function moderate(Request $request, CourseReview $review): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in([ReviewStatus::Approved->value, ReviewStatus::Rejected->value])]]);
        $review->forceFill(['status' => $data['status']])->save();

        return back()->with('success', $data['status'] === ReviewStatus::Approved->value ? 'Avis publié.' : 'Avis refusé.');
    }
}
