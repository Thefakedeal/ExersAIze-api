<?php

namespace App\Http\Controllers;

use App\Http\Resources\ExerciseResource;
use App\Models\Exercise;
use Illuminate\Http\JsonResponse;

class ExerciseApiController extends Controller
{
    /**
     * Return the full list of exercises.
     */
    public function index(): JsonResponse
    {
        $exercises = Exercise::query()
            ->orderBy('name')
            ->get();

        return ExerciseResource::collection($exercises)->response();
    }

    /**
     * Return the details of a single exercise.
     */
    public function show(Exercise $exercise): ExerciseResource
    {
        return new ExerciseResource($exercise);
    }
}
