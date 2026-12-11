<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Enums;

/** Source d'inscription mesurée (COH-10). */
enum EnrollmentSource: string
{
    case Qr = 'qr';
    case Link = 'link';
    case Whatsapp = 'whatsapp';
    case Site = 'site';
    case Admin = 'admin';
    case Organization = 'organization';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR code',
            self::Link => 'Lien court',
            self::Whatsapp => 'WhatsApp',
            self::Site => 'Site',
            self::Admin => 'Administration',
            self::Organization => 'Organisation',
        };
    }
}
