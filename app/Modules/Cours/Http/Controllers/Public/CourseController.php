<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Public;

use App\Models\User;
use App\Modules\Cours\Enums\ReviewStatus;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseBundle;
use App\Modules\Cours\Models\CourseReview;
use App\Modules\Cours\Services\CohortAccess;
use App\Modules\Cours\Services\CourseAccess;
use App\Modules\Cours\Services\CoursePresenter;
use App\Modules\Cours\Services\VideoEmbed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Fiche publique d'un cours (CDC §8.5) et d'un pack (LMS-BDL-03). */
class CourseController
{
    public function __construct(
        private readonly CoursePresenter $presenter,
        private readonly CourseAccess $access,
    ) {}

    public function show(Request $request, Course $course, CohortAccess $cohorts): Response
    {
        $user = $request->user();
        $staff = $this->access->isStaffViewer($user, $course);
        abort_unless($course->isPublished() || $staff, 404);

        $course = CoursePresenter::withStats(Course::query()->whereKey($course->id)->with(['category', 'instructors']))->firstOrFail();
        $enrollment = $this->access->enrollmentFor($user, $course);

        $reviews = CourseReview::query()->where('course_id', $course->id)->where('status', ReviewStatus::Approved->value)
            ->with('user')->latest()->limit(20)->get();
        $distribution = CourseReview::query()->where('course_id', $course->id)->where('status', ReviewStatus::Approved->value)
            ->select('rating', DB::raw('count(*) as n'))->groupBy('rating')->pluck('n', 'rating');
        $myReview = $user ? CourseReview::query()->where('course_id', $course->id)->where('user_id', $user->id)->first() : null;

        return Inertia::render('Public/Cours/Show', [
            'course' => [
                ...$this->presenter->card($course),
                'description' => $course->description,
                'objectives' => $course->objectives ?? [],
                'prerequisites' => $course->prerequisites,
                'audience' => $course->audience,
                'faq' => $course->faq ?? [],
                'language' => $course->language->label(),
                'intro_embed' => VideoEmbed::embedUrl($course->intro_video_url),
                'access_days' => $course->access_days,
                'recognition' => $course->recognition->label(),
                'updated_at' => $course->updated_at?->toIso8601String(),
                'is_published' => $course->isPublished(),
                'cohort_name' => $course->cohort_ulid ? $cohorts->cohortName($course->cohort_ulid) : null,
                'instructors' => $course->instructors->map(fn (User $u) => $this->presenter->instructor($u))->values(),
                'add_to_cart' => $course->isPurchasable($user),
            ],
            'curriculum' => $this->presenter->curriculum($course, null, false),
            'enrollment' => $enrollment ? ['progress' => $enrollment->progress_percent, 'learn_url' => route('apprenant.courses.learn', $course)] : null,
            'reviews' => $reviews->map(fn (CourseReview $r) => [
                'ulid' => $r->ulid, 'rating' => $r->rating, 'comment' => $r->comment,
                'author' => $r->user->name, 'initials' => $r->user->initials(), 'date' => $r->created_at?->toIso8601String(),
            ])->values(),
            'distribution' => collect([5, 4, 3, 2, 1])->map(fn ($n) => ['stars' => $n, 'count' => (int) ($distribution[$n] ?? 0)])->values(),
            'myReview' => $myReview ? ['rating' => $myReview->rating, 'comment' => $myReview->comment, 'status_label' => $myReview->status->label()] : null,
            'inWishlist' => $user !== null && DB::table('course_wishlists')->where('course_id', $course->id)->where('user_id', $user->id)->exists(),
        ]);
    }

    public function bundle(Request $request, CourseBundle $bundle): Response
    {
        abort_unless($bundle->isPublished() || $request->user()?->can('lms.course.view'), 404);

        $courses = CoursePresenter::withStats($bundle->courses()->published()->with('category')->getQuery())->get();
        $total = (int) $courses->sum('price');

        return Inertia::render('Public/Cours/Bundle', [
            'bundle' => [
                'ulid' => $bundle->ulid,
                'title' => $bundle->title,
                'description' => $bundle->description,
                'price' => $bundle->price,
                'total' => $total,
                'saving' => max(0, $total - $bundle->price),
                'purchasable' => $bundle->isPurchasable($request->user()),
            ],
            'courses' => $courses->map(fn (Course $c) => $this->presenter->card($c))->values(),
        ]);
    }
}
