<?php

use App\Core\Modules\ModuleRegistry;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\Submission;
use App\Modules\Cours\Services\EnrollmentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

require_once __DIR__.'/helpers.php';

it('refuse une leçon à un non-inscrit mais ouvre la leçon d’aperçu', function () {
    $course = courseFixture();
    $student = userWithRole('student');

    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, lessonOf($course, LessonType::Text)]))->assertForbidden();
    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, lessonOf($course, LessonType::Video)]))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Apprenant/Cours/Learn')->where('enrolled', false));
    $this->get(route('cours.preview', [$course->slug, lessonOf($course, LessonType::Video)]))->assertOk();
    $this->get(route('cours.preview', [$course->slug, lessonOf($course, LessonType::Text)]))->assertNotFound();
});

it('ne sert un fichier privé qu’avec une URL signée et un droit d’accès', function () {
    Storage::fake('local');
    $course = courseFixture(['price' => 25000]);
    $lesson = lessonOf($course, LessonType::Text);
    Storage::disk('local')->put('cours/lecons/support.pdf', '%PDF-1.4 support');
    $lesson->forceFill(['type' => LessonType::Document, 'file_path' => 'cours/lecons/support.pdf', 'file_name' => 'Support.pdf', 'file_mime' => 'application/pdf', 'file_size' => 16])->save();

    $url = URL::temporarySignedRoute('apprenant.courses.lessons.file', now()->addMinutes(5), [$course, $lesson]);
    $outsider = userWithRole('student');
    $this->actingAs($outsider)->get($url)->assertForbidden();
    $this->actingAs($outsider)->get(route('apprenant.courses.lessons.file', [$course, $lesson]))->assertForbidden(); // non signée

    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Manual);
    $this->actingAs($student)->get($url)->assertOk();
    $this->actingAs($student)->get(route('apprenant.courses.lessons.file', [$course, $lesson]))->assertForbidden();
});

it('applique la diffusion progressive (drip)', function () {
    $course = courseFixture();
    $lesson = lessonOf($course, LessonType::Text);
    $lesson->update(['drip_days' => 7]);
    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);

    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $lesson]))->assertForbidden();
    $this->travel(8)->days();
    $this->actingAs($student)->get(route('apprenant.courses.learn', [$course, $lesson]))->assertOk();
});

it('inscrit directement à un cours gratuit avec « Commencer » et refuse un cours payant', function () {
    $free = courseFixture();
    $paid = courseFixture(['price' => 25000]);
    $student = userWithRole('student');

    $this->actingAs($student)->post(route('cours.start', $free))->assertRedirect(route('apprenant.courses.learn', $free));
    $this->actingAs($student)->post(route('cours.start', $free));
    expect(CourseEnrollment::query()->where('course_id', $free->id)->count())->toBe(1);

    $this->actingAs($student)->post(route('cours.start', $paid))->assertRedirect();
    expect(CourseEnrollment::query()->where('course_id', $paid->id)->exists())->toBeFalse();
});

it('donne accès au cours d’une cohorte aux seuls inscrits actifs de la cohorte', function () {
    if (! Schema::hasTable('cohorts')) {
        Schema::create('cohorts', function (Blueprint $t) {
            $t->id();
            $t->ulid('ulid');
            $t->string('name')->nullable();
            $t->softDeletes();
        });
    }
    if (! Schema::hasTable('cohort_enrollments')) {
        Schema::create('cohort_enrollments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cohort_id');
            $t->unsignedBigInteger('user_id');
            $t->string('status');
        });
    }
    // Insertion directe (sans le module Programmes) : seules les colonnes du contrat sont nécessaires.
    $cohortUlid = (string) Str::ulid();
    $cohortId = DB::table('cohorts')->insertGetId(array_filter([
        'ulid' => $cohortUlid,
        'name' => 'Cohorte PCMS mars 2027',
        'programme_id' => Schema::hasColumn('cohorts', 'programme_id') ? DB::table('programmes')->insertGetId(['ulid' => (string) Str::ulid(), 'title' => 'PCMS', 'slug' => 'pcms-test', 'created_at' => now(), 'updated_at' => now()]) : null,
        'starts_on' => Schema::hasColumn('cohorts', 'starts_on') ? '2027-03-22' : null,
        'ends_on' => Schema::hasColumn('cohorts', 'ends_on') ? '2027-06-09' : null,
        'short_code' => Schema::hasColumn('cohorts', 'short_code') ? 'pcms-test' : null,
    ], fn ($v) => $v !== null));
    $course = courseFixture(['cohort_ulid' => $cohortUlid]);
    $member = userWithRole('student');
    $outsider = userWithRole('student');
    DB::table('cohort_enrollments')->insert(array_filter([
        'cohort_id' => $cohortId, 'user_id' => $member->id, 'status' => 'active',
        'ulid' => Schema::hasColumn('cohort_enrollments', 'ulid') ? (string) Str::ulid() : null,
    ]));
    $text = lessonOf($course, LessonType::Text);

    $this->actingAs($outsider)->get(route('apprenant.courses.learn', [$course, $text]))->assertForbidden();
    $this->actingAs($member)->get(route('apprenant.courses.learn', [$course, $text]))->assertOk();
    expect(CourseEnrollment::query()->where('user_id', $member->id)->first()->source)->toBe(EnrollmentSource::Cohort);

    DB::table('cohort_enrollments')->where('user_id', $member->id)->update(['status' => 'cancelled']);
    $this->actingAs($member)->get(route('apprenant.courses.learn', [$course, $text]))->assertForbidden();
});

it('refuse au formateur la correction d’un devoir d’un autre cours', function () {
    $course = courseFixture();
    $owner = userWithRole('instructor');
    $other = userWithRole('instructor');
    $course->instructors()->attach($owner->id, ['is_primary' => true]);
    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);
    $lesson = lessonOf($course, LessonType::Assignment);
    $this->actingAs($student)->post(route('apprenant.courses.assignments.submit', [$course, $lesson]), ['content' => 'Ma carte de la protection sociale.'])->assertSessionHasNoErrors();
    $submission = Submission::query()->firstOrFail();

    $this->actingAs($other)->put(route('formateur.assignments.grade', $submission), ['action' => 'grade', 'score' => 15])->assertForbidden();
    $this->actingAs($other)->get(route('formateur.courses.curriculum', $course))->assertForbidden();
    $this->actingAs($owner)->put(route('formateur.assignments.grade', $submission), ['action' => 'grade', 'score' => 15, 'feedback' => 'Très bon travail.'])->assertSessionHasNoErrors();
    expect($submission->fresh()->passed)->toBeTrue();
});

it('vérifie le type réel des fichiers de devoir', function () {
    Storage::fake('local');
    $course = courseFixture();
    $student = userWithRole('student');
    app(EnrollmentService::class)->enroll($course, $student, EnrollmentSource::Free);
    $lesson = lessonOf($course, LessonType::Assignment);

    // Un fichier texte renommé en .pdf est refusé (analyse du contenu).
    $path = tempnam(sys_get_temp_dir(), 'dev');
    file_put_contents($path, 'Ceci n’est pas un PDF.');
    $fake = new UploadedFile($path, 'devoir.pdf', 'application/pdf', null, true);
    $this->actingAs($student)->post(route('apprenant.courses.assignments.submit', [$course, $lesson]), ['files' => [$fake]])->assertSessionHasErrors('files.0');
    $this->actingAs($student)->post(route('apprenant.courses.assignments.submit', [$course, $lesson]), ['files' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')]])->assertSessionHasErrors('files.0');

    $this->actingAs($student)->post(route('apprenant.courses.assignments.submit', [$course, $lesson]), ['files' => [UploadedFile::fake()->create('carte.pdf', 200, 'application/pdf')]])->assertSessionHasNoErrors();
    $stored = Submission::query()->firstOrFail()->files[0];
    expect($stored['name'])->toBe('carte.pdf')->and($stored['path'])->not->toContain('carte');
    Storage::disk('local')->assertExists($stored['path']);
});

it('répond 404 quand le module est désactivé', function () {
    $course = courseFixture();
    app(ModuleRegistry::class)->disable('cours');
    $this->get(route('cours.index'))->assertNotFound();
    $this->get(route('cours.show', $course->slug))->assertNotFound();
});
