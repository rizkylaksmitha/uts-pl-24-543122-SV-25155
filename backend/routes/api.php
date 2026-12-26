<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;

Route::post('/login', [AuthController::class, 'login']);

// Untuk peserta, tanpa login. Dibatasi per menit untuk mencegah spam.
Route::get('/public/events', [RegistrationController::class, 'index'])->middleware('throttle:60,1');
Route::post('/events/{event}/registrations', [RegistrationController::class, 'store'])
    ->whereNumber('event')->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('events', EventController::class);
});