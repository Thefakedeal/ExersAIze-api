<?php

namespace App\Models;

use Database\Factories\RoutineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description'])]
class Routine extends Model
{
    /** @use HasFactory<RoutineFactory> */
    use HasFactory;

    /**
     * Get the exercises that belong to the routine in their saved order.
     *
     * @return BelongsToMany<Exercise, $this>
     */
    public function exercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class)
            ->withPivot('position')
            ->orderByPivot('position')
            ->orderByPivot('exercise_id');
    }

    /**
     * Sync the routine's exercises and store their order.
     *
     * @param  array<int|string>  $exerciseIds
     */
    public function syncExercises(array $exerciseIds): void
    {
        $pivot = [];

        foreach (array_values($exerciseIds) as $position => $exerciseId) {
            $pivot[(int) $exerciseId] = ['position' => $position];
        }

        $this->exercises()->sync($pivot);
    }
}
