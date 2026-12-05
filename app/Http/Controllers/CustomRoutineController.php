<?php

namespace App\Http\Controllers;

use App\Models\Routine;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CustomRoutineController extends Controller
{
    /**
     * Render the custom routine index page.
     */
    public function index(): View
    {
        return view('custom-routines.index');
    }

    /**
     * Render the custom routine creation page.
     */
    public function create(): View
    {
        return view('custom-routines.create');
    }

    /**
     * Render one of the authenticated user's custom routines.
     */
    public function show(Request $request, Routine $routine): View
    {
        $this->ensureOwned($request, $routine);
        Gate::authorize('view', $routine);

        return view('custom-routines.show', ['routine' => $routine->load('exercises')]);
    }

    /**
     * Render the custom routine edit page.
     */
    public function edit(Request $request, Routine $routine): View
    {
        $this->ensureOwned($request, $routine);
        Gate::authorize('update', $routine);

        return view('custom-routines.edit', ['routine' => $routine]);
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
