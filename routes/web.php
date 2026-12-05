<?php

use App\Http\Controllers\CustomExerciseController;
use App\Http\Controllers\CustomRoutineController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RoutineController;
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

Route::middleware(['auth', 'permission_redirect:exercises.view'])->group(function () {
    Route::get('/exercises', [ExerciseController::class, 'index'])->name('exercises.index');
});

Route::middleware(['auth', 'permission_redirect:exercises.create'])->group(function () {
    Route::get('/exercises/create', [ExerciseController::class, 'create'])->name('exercises.create');
});

Route::middleware(['auth', 'permission_redirect:exercises.view'])->group(function () {
    Route::get('/exercises/{exercise}', [ExerciseController::class, 'show'])->name('exercises.show');
});

Route::middleware(['auth', 'permission_redirect:exercises.update'])->group(function () {
    Route::get('/exercises/{exercise}/edit', [ExerciseController::class, 'edit'])->name('exercises.edit');
});

Route::middleware('auth')->group(function () {
    Route::get('/custom-exercises', [CustomExerciseController::class, 'index'])->name('custom-exercises.index');
    Route::get('/custom-exercises/create', [CustomExerciseController::class, 'create'])->name('custom-exercises.create');
    Route::get('/custom-exercises/{exercise}', [CustomExerciseController::class, 'show'])->name('custom-exercises.show');
    Route::get('/custom-exercises/{exercise}/edit', [CustomExerciseController::class, 'edit'])->name('custom-exercises.edit');
});

Route::middleware('auth')->group(function () {
    Route::get('/custom-routines', [CustomRoutineController::class, 'index'])->name('custom-routines.index');
    Route::get('/custom-routines/create', [CustomRoutineController::class, 'create'])->name('custom-routines.create');
    Route::get('/custom-routines/{routine}', [CustomRoutineController::class, 'show'])->name('custom-routines.show');
    Route::get('/custom-routines/{routine}/edit', [CustomRoutineController::class, 'edit'])->name('custom-routines.edit');
});

Route::middleware(['auth', 'permission_redirect:routines.view'])->group(function () {
    Route::get('/routines', [RoutineController::class, 'index'])->name('routines.index');
});

Route::middleware(['auth', 'permission_redirect:routines.create'])->group(function () {
    Route::get('/routines/create', [RoutineController::class, 'create'])->name('routines.create');
});

Route::middleware(['auth', 'permission_redirect:routines.view'])->group(function () {
    Route::get('/routines/{routine}', [RoutineController::class, 'show'])->name('routines.show');
});

Route::middleware(['auth', 'permission_redirect:routines.update'])->group(function () {
    Route::get('/routines/{routine}/edit', [RoutineController::class, 'edit'])->name('routines.edit');
});
