<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CustomExerciseController extends Controller
{
    /**
     * Render the custom exercise index page.
     */
    public function index(): View
    {
        return view('custom-exercises.index');
    }

    /**
     * Render the custom exercise creation page.
     */
    public function create(): View
    {
        return view('custom-exercises.create');
    }

    /**
     * Render one of the authenticated user's custom exercises.
     */
    public function show(Request $request, Exercise $exercise): View
    {
        $this->ensureOwned($request, $exercise);

        return view('custom-exercises.show', ['exercise' => $exercise]);
    }

    /**
     * Render the custom exercise edit page.
     */
    public function edit(Request $request, Exercise $exercise): View
    {
        $this->ensureOwned($request, $exercise);

        return view('custom-exercises.edit', ['exercise' => $exercise]);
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
