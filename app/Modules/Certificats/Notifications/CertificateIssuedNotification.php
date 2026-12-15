<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Notifications;

use App\Core\Settings\SettingsRepository;
use App\Modules\Certificats\Models\Certificate;
use App\Modules\Certificats\Services\CertificateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** certificate_issued (CDC §9.5, maquette Emails3) : e-mail en file avec lien de téléchargement. */
class CertificateIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Certificate $certificate)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $settings = app(SettingsRepository::class);
        $c = $this->certificate;
        $firstName = trim(explode(' ', trim($c->holder_name))[0] ?? '');
        $subject = $c->kind->value === 'attendance' ? 'Votre attestation de suivi est prête' : 'Félicitations, votre certificat est prêt';

        $sentence = $c->kind->value === 'attendance'
            ? 'Votre attestation de suivi pour « '.$c->title.' » est disponible.'
            : 'Vous avez terminé « '.$c->title.' »'.($c->score !== null ? ' avec une note de '.CertificateRenderer::score($c->score) : '').'.';

        return (new MailMessage)->subject($subject)->view('certificats::mail.issued', [
            'title' => $c->kind->value === 'attendance' ? 'Attestation disponible' : 'Bravo'.($firstName !== '' ? ', '.$firstName : '').' !',
            'sentence' => $sentence,
            'button' => $c->kind->value === 'attendance' ? 'Télécharger mon attestation' : 'Télécharger mon certificat',
            'url' => route('apprenant.certificates.download', $c),
            'number' => $c->number,
            'verifyUrl' => $c->verificationUrl(),
            'code' => $c->formattedCode(),
            'siteName' => (string) $settings->get('site_name', 'PRIME RISE ACADEMY'),
            'siteAddress' => (string) $settings->get('address', ''),
            'sitePhone' => (string) $settings->get('phone', ''),
            'motto' => (string) $settings->get('motto', ''),
        ]);
    }
}
