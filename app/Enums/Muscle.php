<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum Muscle: string
{
    case Chest = 'chest';
    case Back = 'back';
    case Traps = 'traps';
    case Shoulders = 'shoulders';
    case Biceps = 'biceps';
    case Triceps = 'triceps';
    case Forearms = 'forearms';
    case Abs = 'abs';
    case Obliques = 'obliques';
    case LowerBack = 'lower_back';
    case Glutes = 'glutes';
    case Quads = 'quads';
    case Hamstrings = 'hamstrings';
    case Calves = 'calves';
    case Adductors = 'adductors';
    case Abductors = 'abductors';

    /**
     * Get a human-readable label for the muscle.
     */
    public function label(): string
    {
        return Str::headline($this->value);
    }
}
