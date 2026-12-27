<?php

declare(strict_types=1);

namespace App\Services\Identity;

use Carbon\CarbonImmutable;

final readonly class EmailTokenPayload
{
    public function __construct(
        public string $purpose,
        public string $email,
        public ?string $passwordFingerprint,
        public CarbonImmutable $issuedAt,
        public CarbonImmutable $expiresAt,
        public string $tokenId,
    ) {}
}
