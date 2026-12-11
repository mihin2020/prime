<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Gateways;

final class VerificationResult
{
    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    public const PENDING = 'pending';

    public function __construct(
        public readonly string $status,
        public readonly ?string $reason = null,
        public readonly ?string $providerReference = null,
    ) {}
}
