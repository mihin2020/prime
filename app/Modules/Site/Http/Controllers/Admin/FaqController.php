<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Site\Http\Requests\Admin\FaqRequest;
use App\Modules\Site\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Questions fréquentes (CNT-01). */
class FaqController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Site/Faqs/Index', [
            'faqs' => Faq::query()->orderBy('position')->orderBy('id')->get()->map(fn (Faq $f) => [
                'id' => $f->ulid, 'theme' => $f->theme, 'question' => $f->question, 'answer' => $f->answer,
                'position' => $f->position, 'is_published' => $f->is_published, 'show_on_home' => $f->show_on_home,
            ]),
            'themes' => Faq::query()->distinct()->orderBy('theme')->pluck('theme'),
        ]);
    }

    public function store(FaqRequest $request): RedirectResponse
    {
        $data = $request->validated();
        Faq::query()->create([...$data, 'position' => $data['position'] ?? (int) Faq::query()->max('position') + 1]);

        return back()->with('success', 'Question ajoutée.');
    }

    public function update(FaqRequest $request, Faq $faq): RedirectResponse
    {
        $data = $request->validated();
        $faq->update([...$data, 'position' => $data['position'] ?? $faq->position]);

        return back()->with('success', 'Question mise à jour.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('success', 'Question supprimée.');
    }
}
