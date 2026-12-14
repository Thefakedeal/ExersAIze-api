<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum ExerciseCategory: string
{
    case Cardio = 'cardio';
    case Stretching = 'stretching';
    case Strength = 'strength';

    /**
     * Get a human-readable label for the exercise category.
     */
    public function label(): string
    {
        return Str::headline($this->value);
    }
}
