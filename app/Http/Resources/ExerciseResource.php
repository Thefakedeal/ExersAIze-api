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
            'category' => $this->category->value,
            'track_options' => $this->track_options,
            'primary_muscle' => $this->primary_muscle?->value,
            'secondary_muscles' => $this->secondary_muscles ?? [],
            'equipment' => EquipmentResource::collection($this->whenLoaded('equipment')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
