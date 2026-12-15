<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Alerte (en file) envoyée à l'adresse configurée sur le formulaire. */
class FormSubmissionReceived extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array<int, array{label: string, value: string}>  $data */
    public function __construct(public readonly string $formName, public readonly array $data) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('Nouvelle réponse : '.$this->formName)->greeting('Nouvelle réponse au formulaire « '.$this->formName.' »');
        foreach ($this->data as $row) {
            $mail->line('**'.$row['label'].'** : '.$row['value']);
        }

        return $mail;
    }
}
