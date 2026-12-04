<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use Illuminate\Contracts\View\View;

class ExerciseController extends Controller
{
    /**
     * Render the exercise index page.
     */
    public function index(): View
    {
        return view('exercises.index');
    }

    /**
     * Render the create exercise page.
     */
    public function create(): View
    {
        return view('exercises.create');
    }

    /**
     * Render the exercise detail page.
     */
    public function show(Exercise $exercise): View
    {
        abort_unless($exercise->isSystem(), 404);

        return view('exercises.show', ['exercise' => $exercise]);
    }

    /**
     * Render the edit exercise page.
     */
    public function edit(Exercise $exercise): View
    {
        abort_unless($exercise->isSystem(), 404);

        return view('exercises.edit', ['exercise' => $exercise]);
    }
}
