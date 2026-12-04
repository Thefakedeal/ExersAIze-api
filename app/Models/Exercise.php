<?php

namespace App\Models;

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property ExerciseType $exercise_type
 * @property list<ExerciseCategory> $categories
 * @property list<ExerciseTrackOption> $track_options
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description', 'exercise_type', 'categories', 'track_options'])]
class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exercise_type' => ExerciseType::class,
            'categories' => 'array',
            'track_options' => 'array',
        ];
    }

    /**
     * Get the routines that contain the exercise.
     *
     * @return BelongsToMany<Routine, $this>
     */
    public function routines(): BelongsToMany
    {
        return $this->belongsToMany(Routine::class);
    }
}
