<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoutineRequest;
use App\Http\Requests\UpdateRoutineRequest;
use App\Http\Resources\RoutineResource;
use App\Models\Routine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoutineApiController extends Controller
{
    /**
     * Return a paginated list of routines ordered by name.
     */
    public function index(): JsonResponse
    {
        $routines = Routine::query()
            ->orderBy('name')
            ->paginate();

        return RoutineResource::collection($routines)->response();
    }

    /**
     * Return the details of a single routine with its exercises.
     */
    public function show(Routine $routine): RoutineResource
    {
        return new RoutineResource($routine->load('exercises'));
    }

}
