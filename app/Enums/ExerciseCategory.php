<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum ExerciseCategory: string
{
    case Chest = 'chest';
    case UpperBack = 'upper_back';
    case Lats = 'lats';
    case Delts = 'delts';
    case Traps = 'traps';
    case LowerBack = 'lower_back';
    case SpinalErector = 'spinal_erector';
    case Biceps = 'biceps';
    case Forearms = 'forearms';
    case Triceps = 'triceps';
    case Glutes = 'glutes';
    case Quads = 'quads';
    case Hamstrings = 'hamstrings';
    case Calves = 'calves';
    case Adductors = 'adductors';
    case Abs = 'abs';
    case Cardio = 'cardio';

    /**
     * Get a human-readable label for the body-part category.
     */
    public function label(): string
    {
        return Str::headline($this->value);
    }
}
