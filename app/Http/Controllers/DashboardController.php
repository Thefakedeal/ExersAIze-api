<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Render the dashboard for authorized users.
     */
    public function __invoke(): View
    {
        return view('dashboard');
    }
}
