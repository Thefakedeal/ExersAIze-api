<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoutineRequest;
use App\Http\Requests\UpdateRoutineRequest;
use App\Http\Resources\RoutineResource;
use App\Models\Routine;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CustomRoutineApiController extends Controller
{
    /**
     * Return the authenticated user's custom routines.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $routines = Routine::query()
            ->ownedBy($user)
            ->orderBy('name')
            ->paginate();

        return RoutineResource::collection($routines)->response();
    }

    /**
     * Create a custom routine for the authenticated user.
     */
    public function store(StoreRoutineRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $routine = $user->routines()->create($this->attributes($request));
        $routine->syncExercises($request->validated()['exercises'] ?? []);

        return (new RoutineResource($routine->load('exercises')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Return one of the authenticated user's custom routines.
     */
    public function show(Request $request, Routine $routine): RoutineResource
    {
        $this->ensureOwned($request, $routine);
        Gate::authorize('view', $routine);

        return new RoutineResource($routine->load('exercises'));
    }

    /**
     * Update one of the authenticated user's custom routines.
     */
    public function update(UpdateRoutineRequest $request, Routine $routine): RoutineResource
    {
        $this->ensureOwned($request, $routine);
        Gate::authorize('update', $routine);

        $routine->update($this->attributes($request));
        $routine->syncExercises($request->validated()['exercises'] ?? []);

        return new RoutineResource($routine->load('exercises'));
    }

    /**
     * Delete one of the authenticated user's custom routines.
     */
    public function destroy(Request $request, Routine $routine): Response
    {
        $this->ensureOwned($request, $routine);
        Gate::authorize('delete', $routine);

        $routine->delete();

        return response()->noContent();
    }

    /**
     * Return only the validated attributes that may be persisted.
     *
     * @return array<string, mixed>
     */
    private function attributes(StoreRoutineRequest $request): array
    {
        $validated = $request->validated();

        return [
            'name' => $validated['name'],
            'description' => ($validated['description'] ?? '') ?: null,
        ];
    }

    /**
     * Return a 404 unless the routine is custom and owned by the requester.
     */
    private function ensureOwned(Request $request, Routine $routine): void
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $routine->isCustom() && $routine->user_id === $user->id,
            Response::HTTP_NOT_FOUND,
        );
    }
}
