<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [WebAuthController::class, 'register'])
        ->middleware('throttle:login')
        ->name('register.store');
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'permission_redirect:dashboard'])
    ->name('dashboard');
