<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Notifications\Services\MailService;
use Illuminate\Auth\Events\Verified;

class SendWelcomeMail
{
    public function __construct(private readonly MailService $mail) {}

    public function handle(Verified $event): void
    {
        $this->mail->send($event->user, 'welcome');
    }
}
