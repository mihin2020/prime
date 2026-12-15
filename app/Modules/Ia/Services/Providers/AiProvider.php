<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services\Providers;

interface AiProvider
{
    public function key(): string;

    public function label(): string;

    /**
     * Génère un texte. $system est la consigne constante, $user le contenu utilisateur (données).
     *
     * @throws AiException
     */
    public function generate(string $system, string $user, int $maxTokens, string $feature = ''): AiResult;
}
