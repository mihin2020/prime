<?php

use App\Core\Contracts\PublicFeeds;
use App\Core\Contracts\PurchasableResolver;
use App\Core\Events\OrderPaid;
use App\Core\Events\OrderRefunded;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Enums\EnrollmentStatus;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseBundle;
use App\Modules\Cours\Models\CourseCategory;
use App\Modules\Cours\Models\CourseEnrollment;

require_once __DIR__.'/helpers.php';

it('déclare les types vendables course et course_bundle', function () {
    $paid = courseFixture(['price' => 25000]);
    $resolver = app(PurchasableResolver::class);

    expect($resolver->find('course', $paid->ulid)?->purchasablePrice())->toBe(25000)
        ->and($resolver->has('course_bundle'))->toBeTrue()
        ->and(courseFixture()->isPurchasable())->toBeFalse(); // gratuit : bouton « Commencer »
});

it('inscrit à la commande payée de façon idempotente et retire l’accès au remboursement', function () {
    $course = courseFixture(['price' => 25000, 'access_days' => 365]);
    $student = userWithRole('student');
    $items = [
        ['type' => 'course', 'ulid' => $course->ulid, 'quantity' => 1, 'order_item_id' => 71],
        ['type' => 'cohort', 'ulid' => '01AAAAAAAAAAAAAAAAAAAAAAAA', 'quantity' => 1, 'order_item_id' => 72],
    ];

    event(new OrderPaid(7, '01ORDER0000000000000000000', $student->id, $items));
    event(new OrderPaid(7, '01ORDER0000000000000000000', $student->id, $items));

    $enrollments = CourseEnrollment::query()->where('user_id', $student->id)->get();
    expect($enrollments)->toHaveCount(1)
        ->and($enrollments->first()->source)->toBe(EnrollmentSource::Purchase)
        ->and($enrollments->first()->order_item_id)->toBe(71)
        ->and($enrollments->first()->expires_at)->not->toBeNull()
        ->and($course->fresh()->isPurchasable($student))->toBeFalse();

    event(new OrderRefunded(7, $student->id, $items));
    expect(CourseEnrollment::query()->where('user_id', $student->id)->first()->status)->toBe(EnrollmentStatus::Cancelled);
    $this->actingAs($student)->get(route('apprenant.courses.learn', $course))->assertForbidden();
});

it('inscrit à chaque cours d’un pack acheté', function () {
    $a = courseFixture(['price' => 25000]);
    $b = courseFixture(['price' => 30000]);
    $bundle = CourseBundle::query()->create(['title' => 'Pack accueil et protection sociale', 'slug' => 'pack-accueil', 'price' => 45000, 'status' => 'published']);
    $bundle->courses()->sync([$a->id, $b->id]);
    $student = userWithRole('student');

    expect($bundle->isPurchasable())->toBeTrue();
    event(new OrderPaid(8, '01ORDER0000000000000000001', $student->id, [['type' => 'course_bundle', 'ulid' => $bundle->ulid, 'quantity' => 1, 'order_item_id' => 80]]));
    expect(CourseEnrollment::query()->where('user_id', $student->id)->where('source', 'bundle')->count())->toBe(2);

    event(new OrderRefunded(8, $student->id, [['type' => 'course_bundle', 'ulid' => $bundle->ulid, 'quantity' => 1, 'order_item_id' => 80]]));
    expect(CourseEnrollment::query()->where('user_id', $student->id)->where('status', 'active')->count())->toBe(0);
    $this->get(route('cours.bundles.show', $bundle->slug))->assertOk()->assertInertia(fn ($page) => $page->where('bundle.saving', 10000));
});

it('filtre le catalogue par catégorie, niveau, prix et recherche', function () {
    $cat = CourseCategory::query()->create(['name' => 'Service client et accueil', 'slug' => 'service-client-et-accueil']);
    courseFixture(['title' => 'Accueil patient en officine', 'price' => 25000, 'category_id' => $cat->id, 'level' => 'intermediate']);
    courseFixture(['title' => 'Introduction à la protection sociale']);
    $draft = courseFixture(['title' => 'Brouillon invisible']);
    $draft->forceFill(['status' => 'draft'])->save();

    $this->get(route('cours.index'))->assertOk()->assertInertia(fn ($page) => $page->component('Public/Cours/Index')->where('courses.total', 2));
    $this->get(route('cours.index', ['categorie' => ['service-client-et-accueil']]))->assertInertia(fn ($page) => $page->where('courses.total', 1)->where('courses.data.0.title', 'Accueil patient en officine'));
    $this->get(route('cours.index', ['prix' => 'gratuit']))->assertInertia(fn ($page) => $page->where('courses.total', 1)->where('courses.data.0.is_free', true));
    $this->get(route('cours.index', ['niveau' => ['intermediate']]))->assertInertia(fn ($page) => $page->where('courses.total', 1));
    $this->get(route('cours.index', ['q' => 'officine']))->assertInertia(fn ($page) => $page->where('courses.total', 1));
    $this->get(route('catalogue.index', ['q' => 'officine']))->assertRedirect(route('cours.index', ['q' => 'officine']));
    $this->get(route('cours.show', $draft->slug))->assertNotFound();
});

it('affiche les pages publiques et le flux courses.featured', function () {
    $course = courseFixture(['is_featured' => true]);
    $student = userWithRole('student');

    $this->get(route('cours.index'))->assertOk();
    $this->get(route('cours.show', $course->slug))->assertOk()->assertInertia(fn ($page) => $page->component('Public/Cours/Show')->has('curriculum', 2));
    $this->actingAs($student)->post(route('cours.wishlist.toggle', $course))->assertRedirect();
    $this->actingAs($student)->get(route('apprenant.courses.index', ['onglet' => 'souhaits']))->assertOk()->assertInertia(fn ($page) => $page->has('wishlist', 1));
    $this->actingAs($student)->get(route('apprenant.quiz'))->assertOk();

    $feed = app(PublicFeeds::class)->get('courses.featured', 3);
    expect($feed[0])->toHaveKeys(['ulid', 'title', 'slug', 'subtitle', 'level', 'category', 'price', 'price_label', 'rating', 'lessons_count', 'url'])
        ->and($feed[0]['price_label'])->toBe('Gratuit');
});

it('ouvre les écrans formateur et admin aux bons rôles', function () {
    $course = courseFixture();
    $trainer = userWithRole('instructor');
    $course->instructors()->attach($trainer->id, ['is_primary' => true]);
    $admin = userWithRole('super-admin');
    $quiz = lessonOf($course, LessonType::Quiz);

    $this->actingAs($trainer)->get(route('formateur.courses.index'))->assertOk()->assertInertia(fn ($page) => $page->has('courses', 1));
    $this->actingAs($trainer)->get(route('formateur.courses.create'))->assertOk();
    $this->actingAs($trainer)->get(route('formateur.courses.edit', $course))->assertOk();
    $this->actingAs($trainer)->get(route('formateur.courses.curriculum', $course))->assertOk();
    $this->actingAs($trainer)->get(route('formateur.courses.quiz.edit', [$course, $quiz]))->assertOk();
    $this->actingAs($trainer)->get(route('admin.courses.index'))->assertForbidden();
    $this->actingAs(userWithRole('student'))->get(route('formateur.courses.index'))->assertForbidden();

    foreach (['tous', 'validation', 'packs', 'referentiels', 'avis', 'corbeille'] as $tab) {
        $this->actingAs($admin)->get(route('admin.courses.index', ['onglet' => $tab]))->assertOk();
    }
    $this->actingAs($admin)->get(route('admin.courses.enrollments', $course))->assertOk();

    // Création par le formateur puis soumission et approbation.
    $this->actingAs($trainer)->post(route('formateur.courses.store'), [
        'title' => 'Leadership du pharmacien titulaire', 'level' => 'advanced', 'language' => 'fr', 'price' => 75000, 'recognition' => 'certificate',
        'objectives' => ['Déléguer sans perdre le contrôle'],
    ])->assertSessionHasNoErrors();
    $new = Course::query()->where('slug', 'leadership-du-pharmacien-titulaire')->firstOrFail();
    expect($new->isTaughtBy($trainer))->toBeTrue();
    $this->actingAs($trainer)->post(route('formateur.courses.chapters.store', $new), ['title' => 'Manager son équipe']);
    $this->actingAs($trainer)->post(route('formateur.courses.lessons.store', $new->chapters()->first()), [
        'type' => 'text', 'title' => 'Déléguer', 'content' => '<p>Texte</p>', 'is_required' => true,
    ])->assertSessionHasNoErrors();
    $this->actingAs($trainer)->post(route('formateur.courses.submit', $new));
    expect($new->fresh()->status->value)->toBe('review');
    $this->actingAs($admin)->post(route('admin.courses.approve', $new));
    expect($new->fresh()->status->value)->toBe('published');

    $this->actingAs($trainer)->post(route('formateur.courses.duplicate', $course))->assertRedirect();
    expect(Course::query()->where('title', 'like', '%(copie)')->first()?->lessons()->count())->toBe(4);
});
