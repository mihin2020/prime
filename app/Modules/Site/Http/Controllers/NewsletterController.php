<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Site\Enums\NewsletterStatus;
use App\Modules\Site\Http\Requests\SubscribeNewsletterRequest;
use App\Modules\Site\Models\NewsletterSubscriber;
use App\Modules\Site\Notifications\ConfirmNewsletterSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;

/**
 * Lettre d'information avec double confirmation (SV-COM-09, PRIV-02).
 * La réponse est identique que l'adresse soit connue ou non (pas d'énumération).
 */
class NewsletterController extends Controller
{
    public function subscribe(SubscribeNewsletterRequest $request): RedirectResponse
    {
        $email = mb_strtolower(trim((string) $request->validated('email')));
        $subscriber = NewsletterSubscriber::query()->firstOrNew(['email' => $email]);

        if ($subscriber->exists === false || $subscriber->status !== NewsletterStatus::Confirmed) {
            $subscriber->consented_at = now();
            $subscriber->status = NewsletterStatus::Pending;
            $subscriber->save();
            Notification::route('mail', $email)->notify(new ConfirmNewsletterSubscription($subscriber));
        }

        return back()->with('success', 'Merci ! Un e-mail de confirmation vient de vous être envoyé : cliquez sur le lien qu’il contient pour valider votre inscription.');
    }

    /** Lien signé reçu par e-mail (route `newsletter.confirm`, middleware `signed`). */
    public function confirm(NewsletterSubscriber $subscriber): RedirectResponse
    {
        if ($subscriber->status !== NewsletterStatus::Confirmed) {
            $subscriber->forceFill(['status' => NewsletterStatus::Confirmed, 'confirmed_at' => now(), 'unsubscribed_at' => null])->save();
        }

        return redirect()->route('home')->with('success', 'Votre inscription à la lettre PRIME RISE ACADEMY est confirmée. À très bientôt !');
    }
}
