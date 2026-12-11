<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Notifications;

use App\Core\Settings\SettingsRepository;
use Illuminate\Notifications\Messages\MailMessage;

/** Construit un e-mail au gabarit de la marque (maquette Emails2). */
final class CommerceMail
{
    public static function make(string $subject, array $data): MailMessage
    {
        $s = app(SettingsRepository::class);

        return (new MailMessage)->subject($subject)->view('commerce::mail.message', [
            ...$data,
            'siteName' => (string) $s->get('site_name', 'PRIME RISE ACADEMY'),
            'siteAddress' => (string) $s->get('address', ''),
            'sitePhone' => (string) $s->get('phone', ''),
            'motto' => (string) $s->get('motto', ''),
        ]);
    }

    public static function fcfa(int $amount): string
    {
        return number_format($amount, 0, ',', ' ').' FCFA';
    }
}
