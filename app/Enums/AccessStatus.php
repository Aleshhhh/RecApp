<?php

declare(strict_types=1);

namespace App\Enums;

enum AccessStatus: string
{
    case Allowed = 'allowed';
    case Denied = 'denied';

    public function label(): string
    {
        return match ($this) {
            self::Allowed => 'Consentito',
            self::Denied => 'Negato',
        };
    }
}
