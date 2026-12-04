<?php

namespace Database\Factories;

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exercise>
 */
class ExerciseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'exercise_type' => fake()->randomElement(ExerciseType::cases())->value,
            'categories' => collect(fake()->randomElements(
                array_map(fn (ExerciseCategory $category): string => $category->value, ExerciseCategory::cases()),
                fake()->numberBetween(1, 3),
            ))->values()->all(),
            'track_options' => collect(fake()->randomElements(
                array_map(fn (ExerciseTrackOption $option): string => $option->value, ExerciseTrackOption::cases()),
                fake()->numberBetween(1, 3),
            ))->values()->all(),
        ];
    }

    /**
     * Indicate that the exercise is custom and owned by the given user.
     */
    public function custom(User $user): static
    {
        return $this->state(fn (): array => [
            'user_id' => $user->id,
        ]);
    }
}
