<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services\Providers;

/** Erreur de l'IA dont le message est présentable tel quel à l'utilisateur (jamais de trace technique). */
class AiException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status = 502, public readonly string $reason = 'provider_error')
    {
        parent::__construct($message);
    }
}
