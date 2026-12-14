<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExerciseRequest;
use App\Http\Requests\UpdateExerciseRequest;
use App\Http\Resources\ExerciseResource;
use App\Models\Exercise;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CustomExerciseApiController extends Controller
{
    /**
     * Return the authenticated user's custom exercises.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $exercises = Exercise::query()
            ->ownedBy($user)
            ->with('equipment')
            ->orderBy('name')
            ->paginate();

        return ExerciseResource::collection($exercises)->response();
    }

    /**
     * Create a custom exercise for the authenticated user.
     */
    public function store(StoreExerciseRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $exercise = $user->exercises()->create($this->attributes($request));

        $exercise->syncEquipment($request->validated('equipment', []));

        return (new ExerciseResource($exercise->load('equipment')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Return one of the authenticated user's custom exercises.
     */
    public function show(Request $request, Exercise $exercise): ExerciseResource
    {
        $this->ensureOwned($request, $exercise);

        return new ExerciseResource($exercise->load('equipment'));
    }

    /**
     * Update one of the authenticated user's custom exercises.
     */
    public function update(UpdateExerciseRequest $request, Exercise $exercise): ExerciseResource
    {
        $this->ensureOwned($request, $exercise);

        $exercise->update($this->attributes($request));

        $exercise->syncEquipment($request->validated('equipment', []));

        return new ExerciseResource($exercise->load('equipment'));
    }

    /**
     * Delete one of the authenticated user's custom exercises.
     */
    public function destroy(Request $request, Exercise $exercise): Response
    {
        $this->ensureOwned($request, $exercise);

        $exercise->delete();

        return response()->noContent();
    }

    /**
     * Return only the validated attributes that may be persisted.
     *
     * @return array<string, mixed>
     */
    private function attributes(StoreExerciseRequest $request): array
    {
        $validated = $request->validated();

        return [
            'name' => $validated['name'],
            'description' => ($validated['description'] ?? '') ?: null,
            'exercise_type' => $validated['exercise_type'],
            'category' => $validated['category'],
            'track_options' => array_values($validated['track_options']),
            'primary_muscle' => $validated['primary_muscle'],
            'secondary_muscles' => array_values($validated['secondary_muscles'] ?? []),
        ];
    }

    /**
     * Return a 404 unless the exercise is custom and owned by the requester.
     */
    private function ensureOwned(Request $request, Exercise $exercise): void
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $exercise->isCustom() && $exercise->user_id === $user->id,
            Response::HTTP_NOT_FOUND,
        );
    }
}
