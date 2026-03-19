<?php

use App\Http\Controllers\Api\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth.keycloak')->group(function () {
    Route::post('/notifications/send', [NotificationController::class, 'send']);
    Route::post('/notifications/{id}/retry', [NotificationController::class, 'retry']);
    Route::get('/notifications/{id}/status', [NotificationController::class, 'status']);

    Route::get('/templates', [NotificationController::class, 'templates']);
    Route::post('/templates', [NotificationController::class, 'storeTemplate']);
    Route::put('/templates/{id}', [NotificationController::class, 'updateTemplate']);
    Route::delete('/templates/{id}', [NotificationController::class, 'destroyTemplate']);
    Route::get('/stats', [NotificationController::class, 'stats']);
    Route::get('/logs', [NotificationController::class, 'logs']);

    Route::post('/fcm/register', [\App\Http\Controllers\Api\FcmTokenController::class, 'register']);
});
