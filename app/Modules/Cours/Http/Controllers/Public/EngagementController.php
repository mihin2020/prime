<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Public;

use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Enums\ReviewStatus;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseReview;
use App\Modules\Cours\Services\CourseAccess;
use App\Modules\Cours\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Actions d'un visiteur connecté sur la fiche : commencer un cours gratuit, avis, liste de souhaits (§8.8, §8.9). */
class EngagementController
{
    public function start(Request $request, Course $course, EnrollmentService $enrollments, CourseAccess $access): RedirectResponse
    {
        abort_unless($course->isPublished(), 404);
        $user = $request->user();

        if ($access->enrollmentFor($user, $course) === null) {
            if ($course->isCohortOnly()) {
                return back()->with('error', 'Ce cours est réservé aux inscrits de la cohorte associée.');
            }
            if (! $course->isFree()) {
                return back()->with('error', 'Ce cours est payant : ajoutez-le au panier pour vous inscrire.');
            }
            $enrollments->enroll($course, $user, EnrollmentSource::Free);
        }

        return redirect()->route('apprenant.courses.learn', $course)->with('success', 'Bienvenue dans le cours. Bonne formation !');
    }

    public function review(Request $request, Course $course, CourseAccess $access): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);
        abort_if($access->enrollmentFor($request->user(), $course) === null, 403, 'Seuls les inscrits peuvent donner un avis.');

        $review = CourseReview::query()->firstOrNew(['course_id' => $course->id, 'user_id' => $request->user()->id]);
        $review->fill(['rating' => $data['rating'], 'comment' => $data['comment'] ?? null]);
        // Tout avis nouveau ou modifié repasse en modération (LMS-REV-02).
        $review->status = ReviewStatus::Pending;
        $review->save();

        return back()->with('success', 'Merci ! Votre avis sera publié après validation.');
    }

    public function wishlist(Request $request, Course $course): RedirectResponse
    {
        $where = ['course_id' => $course->id, 'user_id' => $request->user()->id];
        if (DB::table('course_wishlists')->where($where)->delete() === 0) {
            abort_unless($course->isPublished(), 404);
            DB::table('course_wishlists')->insert([...$where, 'created_at' => now(), 'updated_at' => now()]);

            return back()->with('success', 'Cours ajouté à votre liste de souhaits.');
        }

        return back()->with('success', 'Cours retiré de votre liste de souhaits.');
    }
}
