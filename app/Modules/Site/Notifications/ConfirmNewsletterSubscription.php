<?php

declare(strict_types=1);

namespace App\Modules\Site\Notifications;

use App\Modules\Site\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** Double confirmation de l'inscription à la lettre d'information (SV-COM-09). */
class ConfirmNewsletterSubscription extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly NewsletterSubscriber $subscriber) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function confirmUrl(): string
    {
        return URL::temporarySignedRoute('newsletter.confirm', now()->addDays(7), ['subscriber' => $this->subscriber->ulid]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirmez votre inscription à la lettre PRIME RISE ACADEMY')
            ->greeting('Bonjour,')
            ->line('Vous avez demandé à recevoir la lettre d’information de PRIME RISE ACADEMY : dates des prochaines cohortes et conseils pratiques, une fois par mois.')
            ->action('Confirmer mon inscription', $this->confirmUrl())
            ->line('Ce lien est valable 7 jours. Si vous n’êtes pas à l’origine de cette demande, ignorez ce message : vous ne serez pas inscrit.');
    }
}
