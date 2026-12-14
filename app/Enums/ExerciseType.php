<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum ExerciseType: string
{
    case Bodyweight = 'bodyweight';
    case Weighted = 'weighted';
    case Assisted = 'assisted';

    /**
     * Get a human-readable label for the exercise type.
     */
    public function label(): string
    {
        return Str::headline($this->value);
    }
}
