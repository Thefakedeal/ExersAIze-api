<?php

namespace App\Http\Controllers;

use App\Models\Routine;
use Illuminate\Contracts\View\View;

class RoutineController extends Controller
{
    /**
     * Render the routine index page.
     */
    public function index(): View
    {
        return view('routines.index');
    }

    /**
     * Render the create routine page.
     */
    public function create(): View
    {
        return view('routines.create');
    }

    /**
     * Render the routine detail page.
     */
    public function show(Routine $routine): View
    {
        abort_unless($routine->isSystem(), 404);

        return view('routines.show', ['routine' => $routine->load('exercises')]);
    }

    /**
     * Render the edit routine page.
     */
    public function edit(Routine $routine): View
    {
        abort_unless($routine->isSystem(), 404);

        return view('routines.edit', ['routine' => $routine]);
    }
}
