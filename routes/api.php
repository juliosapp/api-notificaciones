<?php

use App\Http\Controllers\Api\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth.keycloak')->group(function () {
    Route::post('/notifications/send', [NotificationController::class, 'send']);
    Route::post('/notifications/{id}/retry', [NotificationController::class, 'retry']);
    Route::get('/notifications/{id}/status', [NotificationController::class, 'status']);
});
