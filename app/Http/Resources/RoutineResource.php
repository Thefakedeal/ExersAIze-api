<?php

namespace App\Http\Resources;

use App\Models\Routine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Routine
 */
class RoutineResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'is_custom' => $this->isCustom(),
            'name' => $this->name,
            'description' => $this->description,
            'exercise_count' => $this->whenCounted('exercises'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'exercises' => ExerciseResource::collection($this->whenLoaded('exercises')),
        ];
    }
}
