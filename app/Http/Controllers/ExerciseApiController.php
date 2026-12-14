<?php

namespace App\Http\Controllers;

use App\Http\Resources\ExerciseResource;
use App\Models\Exercise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ExerciseApiController extends Controller
{
    /**
     * Return the full list of system exercises.
     */
    public function index(): JsonResponse
    {
        $exercises = Exercise::query()
            ->system()
            ->with('equipment')
            ->orderBy('name')
            ->get();

        return ExerciseResource::collection($exercises)->response();
    }

    /**
     * Return the details of a single system exercise.
     */
    public function show(Exercise $exercise): ExerciseResource
    {
        abort_unless($exercise->isSystem(), Response::HTTP_NOT_FOUND);

        return new ExerciseResource($exercise->load('equipment'));
    }
}
