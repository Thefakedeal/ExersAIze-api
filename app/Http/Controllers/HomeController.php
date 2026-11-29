<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Render the home screen that matches the visitor's access level.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return view('welcome');
        }

        if ($user->canAccessDashboard()) {
            return redirect()->route('dashboard');
        }

        return view('home');
    }
}
