<?php

declare(strict_types=1);

namespace App\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case OpenEnded = 'open_ended';

    public function label(): string
    {
        return match ($this) {
            self::MultipleChoice => 'Risposta multipla',
            self::OpenEnded => 'Risposta aperta',
        };
    }
}
