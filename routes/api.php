<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExternalApiController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\ShipmentExceptionController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    // Public
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    // Authenticated (Bearer token or Sanctum session)
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('user', [AuthController::class, 'user'])->name('user');

        Route::apiResource('shipments', ShipmentController::class);
        Route::post('shipments/{shipment}/reopen', [ShipmentController::class, 'reopen'])->name('shipments.reopen');

        Route::get('shipments/{shipment}/tracking', [TrackingController::class, 'index'])->name('shipments.tracking.index');
        Route::post('shipments/{shipment}/tracking', [TrackingController::class, 'store'])->name('shipments.tracking.store');

        Route::get('shipments/{shipment}/exceptions', [ShipmentExceptionController::class, 'index'])->name('shipments.exceptions.index');
        Route::post('shipments/{shipment}/exceptions', [ShipmentExceptionController::class, 'store'])->name('shipments.exceptions.store');
        Route::patch('exceptions/{exception}', [ShipmentExceptionController::class, 'update'])->name('exceptions.update');

        Route::apiResource('carriers', CarrierController::class);
        Route::apiResource('locations', LocationController::class);

        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('shipments/{shipment}/weather', [ExternalApiController::class, 'weather'])->name('shipments.weather');
        Route::get('geocode', [ExternalApiController::class, 'geocode'])->name('geocode');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
