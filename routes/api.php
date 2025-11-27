<?php

use Illuminate\Support\Facades\Route;
use \App\Http\Controllers\AvailabilityController;
use \App\Http\Controllers\HoldController;

Route::prefix('slots')->group(function () {
    Route::get('availability', [AvailabilityController::class, 'index']);
    Route::post('{id}/hold', [HoldController::class, 'create']);
});

Route::prefix('holds')->group(function () {
    Route::post('{id}/confirm', [HoldController::class, 'confirm']);
    Route::delete('{id}', [HoldController::class, 'cancel']);
});
