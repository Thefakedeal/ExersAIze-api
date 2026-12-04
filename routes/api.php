<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExerciseApiController;
use App\Http\Controllers\RoutineApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::get('/exercises', [ExerciseApiController::class, 'index'])->name('api.exercises.index');
Route::get('/exercises/{exercise}', [ExerciseApiController::class, 'show'])->name('api.exercises.show');
Route::get('/routines', [RoutineApiController::class, 'index'])
        ->name('api.routines.index');

Route::get('/routines/{routine}', [RoutineApiController::class, 'show'])
    ->name('api.routines.show');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user())->name('api.user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
});
