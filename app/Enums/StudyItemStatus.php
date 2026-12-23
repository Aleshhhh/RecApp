<?php

declare(strict_types=1);

namespace App\Enums;

enum StudyItemStatus: string
{
    case Locked = 'locked';
    case Unlocked = 'unlocked';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Locked => 'Bloccato',
            self::Unlocked => 'Sbloccato',
            self::Completed => 'Completato',
        };
    }
}
