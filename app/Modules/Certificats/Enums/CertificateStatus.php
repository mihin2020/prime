<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Enums;

/** Statut d'un certificat dans le registre (CRT-05, CRT-06). */
enum CertificateStatus: string
{
    case Valid = 'valid';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valide',
            self::Revoked => 'Révoqué',
        };
    }

    /** Classe de pastille (chip) utilisée par le front. */
    public function tone(): string
    {
        return match ($this) {
            self::Valid => 'c-ok',
            self::Revoked => 'c-err',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
