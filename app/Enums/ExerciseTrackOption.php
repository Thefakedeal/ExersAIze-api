<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum ExerciseTrackOption: string
{
    case Reps = 'reps';
    case Time = 'time';
    case Distance = 'distance';

    /**
     * Get a human-readable label for the tracking option.
     */
    public function label(): string
    {
        return Str::headline($this->value);
    }
}
