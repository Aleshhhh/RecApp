<?php

declare(strict_types=1);

namespace App\Enums;

enum MaterialType: string
{
    case Notes = 'notes';
    case ConceptMaps = 'concept_maps';
    case Handouts = 'handouts';
    case SolvedExercises = 'solved_exercises';

    public function label(): string
    {
        return match ($this) {
            self::Notes => 'Appunti',
            self::ConceptMaps => 'Mappe concettuali',
            self::Handouts => 'Dispense',
            self::SolvedExercises => 'Esercizi svolti',
        };
    }
}
