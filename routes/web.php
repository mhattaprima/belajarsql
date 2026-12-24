<?php

use App\Http\Controllers\Api\ExerciseApiController;
use App\Http\Controllers\Api\PlaygroundApiController;
use App\Http\Controllers\Api\ProgressApiController;
use App\Http\Controllers\Api\SchemaApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExerciseCatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\PlaygroundController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/belajar/{module:slug}/{lesson:slug}', [LearnController::class, 'show'])->name('learn.show');
Route::get('/latihan', ExerciseCatalogController::class)->name('exercises.index');
Route::get('/playground', PlaygroundController::class)->name('playground.index');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::prefix('api/v1')->name('api.v1.')->group(function (): void {
    Route::get('/schema', SchemaApiController::class)->name('schema');

    Route::post('/playground/run', [PlaygroundApiController::class, 'run'])
        ->middleware('throttle:30,1')
        ->name('playground.run');

    Route::post('/exercises/{exercise}/run', [ExerciseApiController::class, 'run'])
        ->middleware('throttle:40,1')
        ->name('exercises.run');

    Route::post('/exercises/{exercise}/submit', [ExerciseApiController::class, 'submit'])
        ->middleware('throttle:40,1')
        ->name('exercises.submit');

    Route::post('/exercises/{exercise}/reveal', [ExerciseApiController::class, 'reveal'])
        ->middleware('throttle:20,1')
        ->name('exercises.reveal');

    Route::post('/progress/sync', [ProgressApiController::class, 'sync'])
        ->middleware('auth')
        ->name('progress.sync');
});
