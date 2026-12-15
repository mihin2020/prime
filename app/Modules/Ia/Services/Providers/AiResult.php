<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services\Providers;

final class AiResult
{
    public function __construct(public readonly string $text, public readonly int $inputTokens, public readonly int $outputTokens) {}
}
