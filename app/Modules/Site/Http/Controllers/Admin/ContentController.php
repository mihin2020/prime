<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Site\Enums\ContactStatus;
use App\Modules\Site\Enums\HomeVariant;
use App\Modules\Site\Enums\QuoteStatus;
use App\Modules\Site\Http\Requests\Admin\UpdateHomeRequest;
use App\Modules\Site\Models\ContactMessage;
use App\Modules\Site\Models\Faq;
use App\Modules\Site\Models\KeyFigure;
use App\Modules\Site\Models\NewsletterSubscriber;
use App\Modules\Site\Models\Page;
use App\Modules\Site\Models\Post;
use App\Modules\Site\Models\QuoteRequest;
use App\Modules\Site\Models\Testimonial;
use App\Modules\Site\Support\SiteContent;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Tableau de bord des contenus du site et choix de l'accueil actif (HOME-02). */
class ContentController extends Controller
{
    public function index(SiteContent $content): Response
    {
        $active = $content->activeHome();

        return Inertia::render('Admin/Site/Index', [
            'active' => $active->value,
            'variants' => array_map(fn (HomeVariant $v) => [
                'value' => $v->value,
                'label' => $v->label(),
                'description' => $v->description(),
                'preview_url' => route('site.home.preview', $v->value),
            ], HomeVariant::cases()),
            'counts' => [
                'posts' => Post::query()->count(),
                'faqs' => Faq::query()->count(),
                'testimonials' => Testimonial::query()->count(),
                'figures' => KeyFigure::query()->count(),
                'pages' => Page::query()->count(),
                'messages_new' => ContactMessage::query()->where('status', ContactStatus::New)->count(),
                'quotes_new' => QuoteRequest::query()->where('status', QuoteStatus::New)->count(),
                'subscribers' => NewsletterSubscriber::query()->where('status', 'confirmed')->count(),
            ],
        ]);
    }

    public function updateHome(UpdateHomeRequest $request, SiteContent $content): RedirectResponse
    {
        $variant = HomeVariant::from($request->validated('variant'));
        $content->setActiveHome($variant);

        activity()->causedBy($request->user())->withProperties(['active_home' => $variant->value])->log('Accueil actif modifié');

        return back()->with('success', 'L’accueil « '.$variant->label().' » est désormais affiché sur le site.');
    }
}
