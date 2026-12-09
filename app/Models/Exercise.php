<?php

namespace App\Models;

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use Database\Factories\ExerciseFactory;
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
 * @property ExerciseType $exercise_type
 * @property list<ExerciseCategory> $categories
 * @property list<ExerciseTrackOption> $track_options
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description', 'exercise_type', 'categories', 'track_options', 'user_id'])]
class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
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
     * Determine whether this is a system exercise.
     */
    public function isSystem(): bool
    {
        return $this->user_id === null;
    }

    /**
     * Determine whether this is a user-owned custom exercise.
     */
    public function isCustom(): bool
    {
        return $this->user_id !== null;
    }

    /**
     * Limit a query to system exercises.
     *
     * @param  Builder<Exercise>  $query
     * @return Builder<Exercise>
     */
    public function scopeSystem(Builder $query): Builder
    {
        return $query->whereNull('user_id');
    }

    /**
     * Limit a query to custom exercises owned by the given user.
     *
     * @param  Builder<Exercise>  $query
     * @return Builder<Exercise>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    /**
     * Get the user who owns the custom exercise.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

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
     * Get the users who liked the exercise.
     *
     * @return BelongsToMany<User, $this>
     */
    public function likers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'exercise_likes');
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
