<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExerciseApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user())->name('api.user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::get('/exercises', [ExerciseApiController::class, 'index'])->name('api.exercises.index');
    Route::get('/exercises/{exercise}', [ExerciseApiController::class, 'show'])->name('api.exercises.show');
});
