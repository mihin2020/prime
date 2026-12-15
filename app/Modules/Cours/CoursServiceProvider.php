<?php

declare(strict_types=1);

namespace App\Modules\Cours;

use App\Core\Contracts\PublicFeeds;
use App\Core\Contracts\PurchasableResolver;
use App\Core\Events\OrderPaid;
use App\Core\Events\OrderRefunded;
use App\Core\Events\SeatAssigned;
use App\Core\Modules\BaseModuleServiceProvider;
use App\Core\Modules\ModuleRegistry;
use App\Modules\Cours\Listeners\CancelOnOrderRefunded;
use App\Modules\Cours\Listeners\EnrollOnOrderPaid;
use App\Modules\Cours\Listeners\EnrollOnSeatAssigned;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseBundle;
use App\Modules\Cours\Services\CoursePresenter;
use Illuminate\Support\Facades\Event;

/**
 * Module « Cours en ligne » (LMS cœur, CDC §8 et §9.1 à 9.3).
 */
class CoursServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'cours';

    protected function bootModule(): void
    {
        $resolver = app(PurchasableResolver::class);
        $resolver->register(Course::PURCHASABLE_TYPE, Course::class);
        $resolver->register(CourseBundle::PURCHASABLE_TYPE, CourseBundle::class);

        Event::listen(OrderPaid::class, EnrollOnOrderPaid::class);
        Event::listen(OrderRefunded::class, CancelOnOrderRefunded::class);
        Event::listen(SeatAssigned::class, EnrollOnSeatAssigned::class);

        // Flux du site public : cours mis en avant (un module désactivé ne fournit rien).
        app(PublicFeeds::class)->provide('courses.featured', function (int $limit): array {
            if (! app(ModuleRegistry::class)->enabled($this->slug)) {
                return [];
            }
            $presenter = app(CoursePresenter::class);

            return CoursePresenter::withStats(Course::query()->published()->whereNull('cohort_ulid')->with('category'))
                ->orderByDesc('is_featured')->orderByDesc('published_at')->limit($limit)->get()
                ->map(fn (Course $c): array => $presenter->card($c))->values()->all();
        });
    }
}
