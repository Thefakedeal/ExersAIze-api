<?php

namespace App\Http\Resources;

use App\Models\Exercise;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Exercise
 */
class ExerciseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'is_custom' => $this->isCustom(),
            'name' => $this->name,
            'description' => $this->description,
            'exercise_type' => $this->exercise_type->value,
            'categories' => $this->categories,
            'track_options' => $this->track_options,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
