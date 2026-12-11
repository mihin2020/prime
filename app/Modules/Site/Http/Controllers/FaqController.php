<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Site\Models\Faq;
use Inertia\Inertia;
use Inertia\Response;

/** Page FAQ (CNT-01) : questions groupées par thème, recherche instantanée côté client. */
class FaqController extends Controller
{
    public function index(): Response
    {
        $faqs = Faq::query()->where('is_published', true)->orderBy('position')->orderBy('id')->get();

        $groups = $faqs->groupBy('theme')->map(fn ($items, $theme) => [
            'theme' => $theme,
            'items' => $items->map(fn (Faq $f) => ['id' => $f->ulid, 'question' => $f->question, 'answer' => $f->answer])->values(),
        ])->values();

        return Inertia::render('Public/Faq', ['groups' => $groups]);
    }
}
