<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** E-mail construit à partir d'un modèle éditable (corps en texte brut, échappé à l'affichage). */
class TemplatedMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $mailSubject, public string $bodyText, public string $templateKey) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.notifications.generic', with: ['body' => $this->bodyText]);
    }
}
