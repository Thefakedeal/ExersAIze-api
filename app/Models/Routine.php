<?php

namespace App\Models;

use Database\Factories\RoutineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $uuid
 * @property int|null $user_id
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description', 'user_id'])]
class Routine extends Model
{
    /** @use HasFactory<RoutineFactory> */
    use HasFactory, HasUuids;

    /**
     * Get the columns that should receive a unique identifier.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Get the route key name for implicit model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Determine whether this is a system routine.
     */
    public function isSystem(): bool
    {
        return $this->user_id === null;
    }

    /**
     * Determine whether this is a user-owned custom routine.
     */
    public function isCustom(): bool
    {
        return $this->user_id !== null;
    }

    /**
     * Limit a query to system routines.
     *
     * @param  Builder<Routine>  $query
     * @return Builder<Routine>
     */
    public function scopeSystem(Builder $query): Builder
    {
        return $query->whereNull('user_id');
    }

    /**
     * Limit a query to custom routines owned by the given user.
     *
     * @param  Builder<Routine>  $query
     * @return Builder<Routine>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    /**
     * Get the user who owns the custom routine.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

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
