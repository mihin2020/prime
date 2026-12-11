<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Site\Http\Requests\Admin\TestimonialRequest;
use App\Modules\Site\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Témoignages affichés dans les carrousels des accueils. */
class TestimonialController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Site/Testimonials/Index', [
            'testimonials' => Testimonial::query()->orderBy('position')->orderBy('id')->get()->map(fn (Testimonial $t) => [
                'id' => $t->ulid, 'author_name' => $t->author_name, 'author_role' => $t->author_role,
                'organization' => $t->organization, 'location' => $t->location, 'quote' => $t->quote,
                'rating' => $t->rating, 'position' => $t->position, 'is_published' => $t->is_published, 'is_example' => $t->is_example,
            ]),
        ]);
    }

    public function store(TestimonialRequest $request): RedirectResponse
    {
        $data = $request->validated();
        Testimonial::query()->create([...$data, 'position' => $data['position'] ?? (int) Testimonial::query()->max('position') + 1]);

        return back()->with('success', 'Témoignage ajouté.');
    }

    public function update(TestimonialRequest $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $request->validated();
        $testimonial->update([...$data, 'position' => $data['position'] ?? $testimonial->position]);

        return back()->with('success', 'Témoignage mis à jour.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        return back()->with('success', 'Témoignage supprimé.');
    }
}
