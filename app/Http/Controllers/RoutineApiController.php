<?php

namespace App\Http\Controllers;

use App\Http\Resources\RoutineResource;
use App\Models\Routine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class RoutineApiController extends Controller
{
    /**
     * Return a paginated list of system routines ordered by name.
     */
    public function index(): JsonResponse
    {
        $routines = Routine::query()
            ->system()
            ->withCount('exercises')
            ->orderBy('name')
            ->paginate(15);

        return RoutineResource::collection($routines)->response();
    }

    /**
     * Return the details of a single system routine with its exercises.
     */
    public function show(Routine $routine): RoutineResource
    {
        abort_unless($routine->isSystem(), Response::HTTP_NOT_FOUND);

        return new RoutineResource($routine->load('exercises')->loadCount('exercises'));
    }
}
