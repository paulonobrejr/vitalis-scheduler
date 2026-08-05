<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\PractitionerController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::apiResource('patients', PatientController::class)->only(['index', 'store', 'show']);
    Route::apiResource('practitioners', PractitionerController::class)->only(['index', 'store', 'show']);

    Route::apiResource('appointments', AppointmentController::class)->only(['index', 'store', 'show']);

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('appointments/{appointment}/confirm', [AppointmentController::class, 'confirm']);
        Route::post('appointments/{appointment}/start', [AppointmentController::class, 'start']);
        Route::post('appointments/{appointment}/complete', [AppointmentController::class, 'complete']);
        Route::post('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel']);
        Route::post('appointments/{appointment}/no-show', [AppointmentController::class, 'noShow']);
        Route::post('appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule']);
    });
});
