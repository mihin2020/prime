<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Notifications;

use App\Modules\Organisation\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** Invitation envoyée (en file) à un collaborateur : lien signé valable 14 jours. */
class MemberInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Member $member, public readonly string $organizationName) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public static function url(Member $member): string
    {
        return URL::temporarySignedRoute('organisation.invitation.show', now()->addDays(14), ['member' => $member->ulid]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->organizationName.' vous invite sur PRIME RISE ACADEMY')
            ->greeting('Bonjour '.$this->member->name.',')
            ->line($this->organizationName.' vous invite à rejoindre son espace de formation. Créez votre compte apprenant en quelques secondes.')
            ->action('Créer mon compte', self::url($this->member))
            ->line('Ce lien est valable 14 jours.');
    }
}
