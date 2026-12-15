<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Formateur;

use App\Models\User;
use App\Modules\Cours\Actions\DuplicateCourse;
use App\Modules\Cours\Enums\CourseLanguage;
use App\Modules\Cours\Enums\CourseLevel;
use App\Modules\Cours\Enums\CourseStatus;
use App\Modules\Cours\Enums\Recognition;
use App\Modules\Cours\Http\Requests\CourseRequest;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseCategory;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Services\CoursePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Liste « Mes cours » et assistant de création (CDC §8.2, maquettes FormateurCours et FormateurCoursEditeur). */
class CourseEditorController
{
    use AuthorizesCourse;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $tab = in_array($request->query('statut'), array_column(CourseStatus::cases(), 'value'), true) ? (string) $request->query('statut') : 'tous';
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $scope = fn () => $user->isStaff() && $user->can('lms.course.view') ? Course::query() : Course::query()->taughtBy($user);
        $courses = CoursePresenter::withStats($scope()->with('category'))
            ->when($tab !== 'tous', fn ($query) => $query->where('status', $tab))
            ->when($q !== '', fn ($query) => $query->where('title', 'like', '%'.$q.'%'))
            ->latest('updated_at')->get();

        return Inertia::render('Formateur/Cours/Index', [
            'space' => $this->space($user),
            'tab' => $tab,
            'q' => $q,
            'counts' => ['tous' => $scope()->count(), ...collect(CourseStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $scope()->where('status', $s->value)->count()])],
            'statuses' => CourseStatus::options(),
            'courses' => $courses->map(fn (Course $c) => [
                'ulid' => $c->ulid,
                'title' => $c->title,
                'category' => $c->category?->name,
                'lessons_count' => (int) $c->getAttribute('lessons_count'),
                'students_count' => (int) $c->getAttribute('students_count'),
                'price_label' => $c->priceLabel(),
                'rating' => $c->getAttribute('rating_avg') !== null ? round((float) $c->getAttribute('rating_avg'), 1) : null,
                'status' => $c->status->value,
                'status_label' => $c->status->label(),
                'status_tone' => $c->status->tone(),
                'review_note' => $c->review_note,
                'updated_at' => $c->updated_at?->toIso8601String(),
                'url' => route('cours.show', $c->slug),
            ])->values(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Formateur/Cours/Editor', [...$this->options($request->user()), 'course' => null]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('instructor') || $user->can('lms.course.manage') || $user->hasRole('super-admin'), 403);

        $course = DB::transaction(function () use ($request, $user): Course {
            $course = new Course;
            $this->fill($course, $request);
            $course->status = CourseStatus::Draft;
            $course->created_by = $user->id;
            $course->save();
            $this->syncInstructors($course, $request, $user);

            return $course;
        });

        return redirect()->route('formateur.courses.edit', $course)->with('success', 'Cours créé en brouillon. Complétez les informations, puis passez au programme.');
    }

    public function edit(Request $request, Course $course): Response
    {
        $this->authorizeCourse($request->user(), $course);
        $course->load(['category', 'instructors']);
        $chapters = $course->chapters()->count();
        $lessons = $course->lessons()->count();

        return Inertia::render('Formateur/Cours/Editor', [
            ...$this->options($request->user()),
            'course' => [
                'ulid' => $course->ulid,
                'title' => $course->title,
                'slug' => $course->slug,
                'subtitle' => $course->subtitle,
                'description' => $course->description,
                'objectives' => $course->objectives ?? [],
                'prerequisites' => $course->prerequisites,
                'audience' => $course->audience,
                'category_ulid' => $course->category?->ulid,
                'level' => $course->level->value,
                'language' => $course->language->value,
                'duration_minutes' => $course->duration_minutes,
                'price' => $course->price,
                'compare_at_price' => $course->compare_at_price,
                'intro_video_url' => $course->intro_video_url,
                'visual_url' => $course->visual_path ? Storage::disk('public')->url($course->visual_path) : null,
                'access_days' => $course->access_days,
                'cohort_ulid' => $course->cohort_ulid,
                'require_all_lessons' => $course->require_all_lessons,
                'require_quizzes' => $course->require_quizzes,
                'require_assignments' => $course->require_assignments,
                'recognition' => $course->recognition->value,
                'is_sequential' => (bool) $course->is_sequential,
                'faq' => $course->faq ?? [],
                'certificate_template_ulid' => $course->certificate_template_ulid,
                'is_featured' => $course->is_featured,
                'instructors' => $course->instructors->pluck('ulid')->values(),
                'status' => $course->status->value,
                'status_label' => $course->status->label(),
                'status_tone' => $course->status->tone(),
                'review_note' => $course->review_note,
                'public_url' => route('cours.show', $course->slug),
                'checks' => [
                    ['label' => 'Titre et résumé', 'ok' => $course->subtitle !== null],
                    ['label' => 'Au moins un module', 'ok' => $chapters > 0],
                    ['label' => 'Au moins une leçon', 'ok' => $lessons > 0],
                    ['label' => 'Catégorie choisie', 'ok' => $course->category_id !== null],
                    ['label' => 'Objectifs renseignés', 'ok' => ! empty($course->objectives)],
                ],
                'can_submit' => $chapters > 0 && $lessons > 0 && in_array($course->status, [CourseStatus::Draft, CourseStatus::Archived], true),
            ],
        ]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $course);
        DB::transaction(function () use ($request, $course): void {
            $this->fill($course, $request);
            $course->save();
            $this->syncInstructors($course, $request, $request->user());
        });

        return back()->with('success', 'Cours enregistré.');
    }

    /** Soumission pour validation (LMS-CRS-03) : au moins un module et une leçon. */
    public function submit(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $course);
        if (! CourseLesson::query()->where('course_id', $course->id)->exists()) {
            return back()->with('error', 'Ajoutez au moins un chapitre et une leçon avant de soumettre le cours.');
        }
        $course->forceFill(['status' => CourseStatus::Review, 'submitted_at' => now(), 'review_note' => null])->save();

        return back()->with('success', 'Cours soumis pour validation. L’équipe PRIME RISE vous répondra rapidement.');
    }

    /** Image insérée dans une description ou une leçon (disque public, nom aléatoire). */
    /** Fichiers ajoutés dans le contenu d'un cours (« Ajouter un média ») : images, vidéos, PDF. */
    public function media(Request $request, Course $course): JsonResponse
    {
        $this->authorizeCourse($request->user(), $course);
        $disk = Storage::disk('public');

        return response()->json(collect($disk->files('cours/contenu/'.$course->ulid))
            ->sortByDesc(fn (string $path) => $disk->lastModified($path))->values()
            ->map(fn (string $path) => $this->presentMedia($path)));
    }

    public function image(Request $request, Course $course): JsonResponse
    {
        $this->authorizeCourse($request->user(), $course);
        $file = $request->file('file');
        $max = match (true) {
            str_starts_with((string) $file?->getMimeType(), 'video/') => 512000,
            $file?->getMimeType() === 'application/pdf' => 20480,
            default => 5120,
        };
        $types = 'jpg,jpeg,png,webp,gif,mp4,webm,pdf';
        $request->validate(['file' => ['required', 'file', 'max:'.$max, 'mimes:'.$types, 'extensions:'.$types]], [
            'file.max' => 'Fichier trop lourd : 5 Mo pour une image, 20 Mo pour un PDF, 500 Mo pour une vidéo.',
            'file.mimes' => 'Formats acceptés : JPG, PNG, WebP, GIF, MP4, WebM ou PDF.',
            'file.extensions' => 'Formats acceptés : JPG, PNG, WebP, GIF, MP4, WebM ou PDF.',
            'file.uploaded' => 'Le fichier dépasse la taille acceptée par le serveur.',
        ], ['file' => 'fichier']);

        $base = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'fichier', 60, '');
        $name = $base.'-'.Str::lower(Str::random(8)).'.'.$file->extension();

        return response()->json($this->presentMedia($file->storeAs('cours/contenu/'.$course->ulid, $name, 'public')));
    }

    /** @return array{id: string, url: string, name: string, mime: string, alt: null} */
    private function presentMedia(string $path): array
    {
        $mimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'pdf' => 'application/pdf'];
        $ext = pathinfo($path, PATHINFO_EXTENSION);

        return [
            'id' => $path,
            // Adresse relative : le contenu reste valable si le nom de domaine change.
            'url' => '/storage/'.$path,
            'name' => preg_replace('/-[a-z0-9]{8}$/', '', pathinfo($path, PATHINFO_FILENAME)).'.'.$ext,
            'mime' => $mimes[$ext] ?? 'application/octet-stream',
            'alt' => null,
        ];
    }

    public function duplicate(Request $request, Course $course, DuplicateCourse $action): RedirectResponse
    {
        $this->authorizeCourse($request->user(), $course);
        $copy = $action->handle($course);

        return redirect()->route('formateur.courses.edit', $copy)->with('success', 'Cours dupliqué en brouillon.');
    }

    // ------------------------------------------------------------------------

    private function fill(Course $course, CourseRequest $request): void
    {
        $data = $request->validated();
        $category = isset($data['category_ulid']) ? CourseCategory::query()->where('ulid', $data['category_ulid'])->value('id') : null;
        $staff = $request->user()->isStaff();

        $course->fill([
            ...collect($data)->only([
                'title', 'slug', 'subtitle', 'description', 'objectives', 'prerequisites', 'audience', 'level', 'language',
                'duration_minutes', 'price', 'compare_at_price', 'intro_video_url', 'access_days',
                'require_all_lessons', 'require_quizzes', 'require_assignments', 'recognition', 'certificate_template_ulid',
                'is_sequential', 'faq',
            ])->all(),
            'category_id' => $category,
            // Lien de cohorte et mise en avant : réservés à l'équipe.
            ...($staff ? ['cohort_ulid' => $data['cohort_ulid'] ?? null, 'is_featured' => (bool) ($data['is_featured'] ?? false)] : []),
        ]);

        if ($request->hasFile('visual')) {
            if ($course->visual_path) {
                Storage::disk('public')->delete($course->visual_path);
            }
            $course->visual_path = $request->file('visual')->store('cours', 'public');
        }
    }

    private function syncInstructors(Course $course, CourseRequest $request, User $user): void
    {
        $ids = User::query()->whereIn('ulid', $request->validated('instructors', []))->role('instructor')->pluck('id')->all();
        if (! $user->isStaff() && ! in_array($user->id, $ids, true)) {
            array_unshift($ids, $user->id); // Un formateur reste toujours rattaché à son propre cours.
        }
        $course->instructors()->sync(collect($ids)->unique()->values()->mapWithKeys(fn ($id, $i) => [$id => ['is_primary' => $i === 0]])->all());
    }

    /** @return array<string, mixed> */
    private function options(User $user): array
    {
        $cohorts = Schema::hasTable('cohorts') && $user->isStaff()
            ? DB::table('cohorts')->whereNull('deleted_at')->orderByDesc('starts_on')->limit(50)->get(['ulid', 'name'])
                ->map(fn ($c) => ['value' => $c->ulid, 'label' => $c->name])->values()
            : [];

        return [
            'space' => $this->space($user),
            'isStaff' => $user->isStaff(),
            'categories' => CourseCategory::query()->where('is_active', true)->with('parent')->orderBy('position')->get()
                ->map(fn (CourseCategory $c) => ['value' => $c->ulid, 'label' => ($c->parent ? $c->parent->name.' › ' : '').$c->name])->values(),
            'levels' => CourseLevel::options(),
            'languages' => CourseLanguage::options(),
            'recognitions' => collect(Recognition::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()])->values(),
            'instructorOptions' => User::query()->role('instructor')->orderBy('name')->get(['ulid', 'name'])
                ->map(fn ($u) => ['value' => $u->ulid, 'label' => $u->name])->values(),
            'cohortOptions' => $cohorts,
            'templateOptions' => Schema::hasTable('certificate_templates')
                ? DB::table('certificate_templates')->where('is_active', true)->orderBy('kind')->orderBy('name')->get(['ulid', 'name', 'kind'])
                    ->map(fn ($t) => ['value' => $t->ulid, 'label' => $t->name, 'kind' => $t->kind])->values()
                : [],
            'canPublish' => $user->can('lms.course.manage') && $user->can('lms.course.publish'),
        ];
    }
}
